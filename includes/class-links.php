<?php
/**
 * The relation between posts and products.
 *
 * `_megv_art_picked` holds what was chosen in the editor. `_megv_art_product` has one row per linked
 * product (chosen or found in the content) and is what the storefront reads.
 *
 * @package Megventure\Woo\ProductArticles
 */

namespace Megventure\Woo\ProductArticles;

defined( 'ABSPATH' ) || exit;

/**
 * Stores and reads links.
 */
class Links {

	const PICKED    = '_megv_art_picked';
	const PRODUCT   = '_megv_art_product';
	const TERM_CATS = '_megv_art_post_cats';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function register() {
		// After the editor box has stored the chosen products (priority 10).
		add_action( 'save_post_post', array( $this, 'on_save' ), 20, 2 );
		add_action( 'transition_post_status', array( $this, 'on_status' ), 10, 3 );
		add_action( 'deleted_post', array( __CLASS__, 'flush' ) );
		add_action( 'set_object_terms', array( $this, 'on_terms' ), 10, 4 );
		add_action( 'delete_term', array( __CLASS__, 'flush' ) );
		foreach ( array( 'added', 'updated', 'deleted' ) as $verb ) {
			add_action( $verb . '_term_meta', array( $this, 'on_meta' ), 10, 3 );
		}
	}

	/**
	 * Rebuild the index of a saved post.
	 *
	 * @param int      $post_id Post.
	 * @param \WP_Post $post    Post object.
	 * @return void
	 */
	public function on_save( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		self::sync( $post );
		self::flush();
	}

	/**
	 * Forget cached lists when a post or product appears or disappears.
	 *
	 * @param string   $new_status New status.
	 * @param string   $old_status Old status.
	 * @param \WP_Post $post       Post.
	 * @return void
	 */
	public function on_status( $new_status, $old_status, $post ) {
		if ( $new_status !== $old_status && in_array( $post->post_type, array( 'post', 'product' ), true ) ) {
			self::flush();
		}
	}

	/**
	 * Forget cached lists when categories change.
	 *
	 * @param int    $object_id Object.
	 * @param array  $terms     Terms.
	 * @param array  $tt_ids    Term taxonomy ids.
	 * @param string $taxonomy  Taxonomy.
	 * @return void
	 */
	public function on_terms( $object_id, $terms, $tt_ids, $taxonomy ) {
		if ( 'product_cat' === $taxonomy || 'category' === $taxonomy ) {
			self::flush();
		}
	}

	/**
	 * Forget cached lists when the category mapping changes.
	 *
	 * @param mixed  $meta_id   Meta row.
	 * @param int    $object_id Term.
	 * @param string $key       Meta key.
	 * @return void
	 */
	public function on_meta( $meta_id, $object_id, $key ) {
		if ( self::TERM_CATS === $key ) {
			self::flush();
		}
	}

	/**
	 * Start a new cache generation.
	 *
	 * @return void
	 */
	public static function flush() {
		update_option( 'megv_art_generation', (int) get_option( 'megv_art_generation', 1 ) + 1, true );
	}

	/**
	 * Products chosen in the editor of a post.
	 *
	 * @param int $post_id Post.
	 * @return int[]
	 */
	public static function picked( $post_id ) {
		return Rules::ids( get_post_meta( $post_id, self::PICKED, true ) );
	}

	/**
	 * All products linked to a post, chosen ones first.
	 *
	 * @param int $post_id Post.
	 * @return int[]
	 */
	public static function products( $post_id ) {
		return Rules::ids( get_post_meta( $post_id, self::PRODUCT, false ) );
	}

	/**
	 * Store the chosen products of a post and rebuild its index.
	 *
	 * @param int   $post_id Post.
	 * @param int[] $ids     Product ids.
	 * @return void
	 */
	public static function set_picked( $post_id, array $ids ) {
		$ids = Rules::ids( $ids );
		if ( $ids ) {
			update_post_meta( $post_id, self::PICKED, $ids );
		} else {
			delete_post_meta( $post_id, self::PICKED );
		}
		$post = get_post( $post_id );
		if ( $post ) {
			self::sync( $post );
			self::flush();
		}
	}

	/**
	 * Write one index row per linked product.
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public static function sync( $post ) {
		$shortcodes = Rules::from_shortcodes( $post->post_content );
		$found      = array_merge( Rules::ids_from_blocks( parse_blocks( $post->post_content ) ), $shortcodes['ids'] );
		foreach ( $shortcodes['skus'] as $sku ) {
			$found[] = wc_get_product_id_by_sku( $sku );
		}
		$wanted = array_merge( self::picked( $post->ID ), Rules::ids( $found ) );
		$clean  = array();
		if ( $wanted ) {
			_prime_post_caches( Rules::ids( $wanted ), false, false );
		}
		foreach ( Rules::ids( $wanted ) as $id ) {
			$type = get_post_type( $id );
			if ( 'product_variation' === $type ) {
				$id = (int) wp_get_post_parent_id( $id );
			} elseif ( 'product' !== $type ) {
				continue;
			}
			$clean[] = $id;
		}
		$clean = Rules::ids( $clean );
		if ( self::products( $post->ID ) === $clean ) {
			return;
		}
		delete_post_meta( $post->ID, self::PRODUCT );
		foreach ( $clean as $id ) {
			add_post_meta( $post->ID, self::PRODUCT, $id );
		}
	}

	/**
	 * Published, unprotected posts linked to a product, newest first.
	 *
	 * @param int $product_id Product.
	 * @param int $limit      How many.
	 * @return int[]
	 */
	public static function posts_for_product( $product_id, $limit ) {
		$key = self::key( 'p_' . (int) $product_id . '_' . (int) $limit );
		$ids = get_transient( $key );
		if ( is_array( $ids ) ) {
			return $ids;
		}
		$query = new \WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'has_password'        => false,
				'posts_per_page'      => (int) $limit,
				'fields'              => 'ids',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'meta_key'            => self::PRODUCT, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'          => (int) $product_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		$ids   = array_map( 'intval', $query->posts );
		set_transient( $key, $ids, DAY_IN_SECONDS );

		return $ids;
	}

	/**
	 * Posts for a product category: those linked to a published product in it or its subcategories,
	 * and those in the post categories mapped to it. Newest first.
	 *
	 * @param int $term_id Product category.
	 * @param int $limit   How many.
	 * @return int[]
	 */
	public static function posts_for_category( $term_id, $limit ) {
		$key = self::key( 'c_' . (int) $term_id . '_' . (int) $limit );
		$ids = get_transient( $key );
		if ( is_array( $ids ) ) {
			return $ids;
		}
		$term = get_term( (int) $term_id, 'product_cat' );
		if ( ! $term instanceof \WP_Term ) {
			return array();
		}
		$ids    = array();
		$mapped = Rules::ids( get_term_meta( $term->term_id, self::TERM_CATS, true ) );
		if ( $mapped ) {
			$query = new \WP_Query(
				array(
					'post_type'           => 'post',
					'post_status'         => 'publish',
					'has_password'        => false,
					'category__in'        => $mapped,
					'posts_per_page'      => (int) $limit,
					'fields'              => 'ids',
					'no_found_rows'       => true,
					'ignore_sticky_posts' => true,
				)
			);
			$ids   = array_map( 'intval', $query->posts );
		}

		$terms = array_merge( array( $term->term_id ), (array) get_term_children( $term->term_id, 'product_cat' ) );
		$tt    = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'include'    => $terms,
				'hide_empty' => false,
				'fields'     => 'tt_ids',
			)
		);
		if ( is_array( $tt ) && $tt ) {
			global $wpdb;
			$marks = implode( ',', array_fill( 0, count( $tt ), '%d' ) );
			$args  = array_merge( array( self::PRODUCT ), array_map( 'intval', $tt ), array( (int) $limit ) );
			// One join instead of loading every product of the category; the result is cached below.
			// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders
			$linked = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT p.ID FROM {$wpdb->posts} p
					INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s
					INNER JOIN {$wpdb->posts} pr ON pr.ID = m.meta_value AND pr.post_type = 'product' AND pr.post_status = 'publish'
					INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = pr.ID AND tr.term_taxonomy_id IN ($marks)
					WHERE p.post_type = 'post' AND p.post_status = 'publish' AND p.post_password = ''
					GROUP BY p.ID ORDER BY p.post_date DESC, p.ID DESC LIMIT %d",
					$args
				)
			);
			// phpcs:enable
			$ids = array_values( array_unique( array_merge( $ids, array_map( 'intval', $linked ) ) ) );
		}

		if ( count( $ids ) > 1 ) {
			_prime_post_caches( $ids, false, false );
			usort(
				$ids,
				static function ( $a, $b ) {
					return strcmp( get_post( $b )->post_date, get_post( $a )->post_date );
				}
			);
		}
		$ids = array_slice( $ids, 0, (int) $limit );
		set_transient( $key, $ids, DAY_IN_SECONDS );

		return $ids;
	}

	/**
	 * Cache key of the current generation and language.
	 *
	 * @param string $part Rest of the key.
	 * @return string
	 */
	private static function key( $part ) {
		return 'megv_art_' . (int) get_option( 'megv_art_generation', 1 ) . '_' . determine_locale() . '_' . $part;
	}
}
