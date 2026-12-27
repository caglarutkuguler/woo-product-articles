<?php
/**
 * What visitors see: article lists on product and category pages, product grids under posts.
 * Prices and buttons come from WooCommerce's own product card, so plugins that change them apply.
 *
 * @package Megventure\Woo\ProductArticles
 */

namespace Megventure\Woo\ProductArticles;

defined( 'ABSPATH' ) || exit;

/**
 * Storefront output.
 */
class Storefront {

	/**
	 * Set while a product grid is printed, so that a grid cannot contain itself.
	 *
	 * @var bool
	 */
	private static $rendering = false;

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'the_content', array( $this, 'append_products' ), 20 );
		add_filter( 'woocommerce_product_tabs', array( $this, 'tab' ), 25 );
		add_action( 'woocommerce_after_single_product_summary', array( $this, 'product_section' ), 15 );
		add_action( 'woocommerce_after_shop_loop', array( $this, 'category_section' ), 30 );
		// A category without visible products can still have articles from its post categories.
		add_action( 'woocommerce_no_products_found', array( $this, 'category_section' ), 30 );
		// Block themes: WooCommerce's "no results" block does not run the hook above.
		add_filter( 'render_block_woocommerce/product-collection-no-results', array( $this, 'after_no_results' ) );
		add_shortcode( 'megv_product_articles', array( $this, 'articles_shortcode' ) );
		add_shortcode( 'megv_article_products', array( $this, 'products_shortcode' ) );
	}

	/**
	 * Register the stylesheet; load it in the head where output is expected.
	 *
	 * @return void
	 */
	public function assets() {
		wp_register_style( 'megv-art', MEGV_ART_URL . 'assets/css/articles.css', array(), asset_version( 'assets/css/articles.css' ) );
		if ( is_singular( array( 'post', 'product' ) ) || is_product_category() ) {
			wp_enqueue_style( 'megv-art' );
		}
	}

	/**
	 * Load attachment posts and their meta in one go.
	 *
	 * @param int[] $ids Attachment ids.
	 * @return void
	 */
	private static function prime_images( array $ids ) {
		$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
		if ( $ids ) {
			_prime_post_caches( $ids, false, true );
		}
	}

	/**
	 * Fill WooCommerce's own product meta cache with one query. It is separate from the WordPress
	 * meta cache, so without this every plugin that reads product meta on a card costs a query.
	 *
	 * @param int[] $ids Product ids.
	 * @return void
	 */
	private static function prime_product_meta( array $ids ) {
		if ( ! method_exists( 'WC_Data', 'prime_raw_meta_data_cache' ) ) {
			return;
		}
		global $wpdb;
		$marks = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// WooCommerce needs the meta row ids, which the WordPress cache does not keep.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id IN ($marks) ORDER BY meta_id", $ids ) );
		// phpcs:enable
		$meta = array_fill_keys( $ids, array() );
		foreach ( $rows as $row ) {
			$id = (int) $row->post_id;
			unset( $row->post_id );
			$meta[ $id ][] = $row;
		}
		\WC_Data::prime_raw_meta_data_cache( $meta, 'products' );
	}

	/**
	 * Products of a post that visitors may see, within the limit.
	 *
	 * @param int $post_id Post.
	 * @param int $limit   How many.
	 * @return \WC_Product[]
	 */
	public static function visible_products( $post_id, $limit ) {
		$ids = Links::products( $post_id );
		if ( ! $ids ) {
			return array();
		}
		_prime_post_caches( $ids );
		self::prime_product_meta( $ids );
		$products = array();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( $product && 'publish' === $product->get_status() && $product->is_visible() ) {
				$products[] = $product;
				if ( count( $products ) >= $limit ) {
					break;
				}
			}
		}

		return $products;
	}

	/**
	 * Whether a post may show its products to this visitor.
	 *
	 * @param int $post_id Post.
	 * @return bool
	 */
	private static function readable( $post_id ) {
		$post = get_post( $post_id );

		return $post && 'post' === $post->post_type && ! post_password_required( $post )
			&& ( 'publish' === $post->post_status || current_user_can( 'edit_post', $post->ID ) );
	}

	/**
	 * The product grid of a post.
	 *
	 * @param int    $post_id Post.
	 * @param string $heading Heading; empty for the default.
	 * @param int    $limit   How many; 0 for the setting.
	 * @return string
	 */
	public static function products_html( $post_id, $heading = '', $limit = 0 ) {
		if ( self::$rendering || ! self::readable( $post_id ) ) {
			return '';
		}
		$limit    = $limit > 0 ? min( 24, $limit ) : (int) Settings::get( 'mentioned_max' );
		$products = self::visible_products( $post_id, $limit );
		if ( ! $products ) {
			return '';
		}
		if ( '' === $heading ) {
			$heading = __( 'Products mentioned', 'meg-product-articles' );
		}
		wp_enqueue_style( 'megv-art' );
		$images = array();
		foreach ( $products as $product ) {
			$images[] = $product->get_image_id();
		}
		self::prime_images( $images );

		self::$rendering  = true;
		$previous_post    = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
		$previous_product = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;

		ob_start();
		wc_setup_loop(
			array(
				'name'    => 'megv_art',
				'columns' => 3,
				'total'   => count( $products ),
			)
		);
		echo '<section class="megv-art megv-art-products woocommerce"><h2 class="megv-art__heading">' . esc_html( $heading ) . '</h2>';
		woocommerce_product_loop_start();
		foreach ( $products as $product ) {
			$GLOBALS['post'] = get_post( $product->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.
			setup_postdata( $GLOBALS['post'] );
			wc_get_template_part( 'content', 'product' );
		}
		woocommerce_product_loop_end();
		echo '</section>';
		wc_reset_loop();
		$html = ob_get_clean();

		$GLOBALS['post'] = $previous_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		if ( $previous_post ) {
			setup_postdata( $previous_post );
		}
		$GLOBALS['product'] = $previous_product; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce's own global, restored.
		self::$rendering    = false;

		return $html;
	}

	/**
	 * A list of article cards.
	 *
	 * @param int[]  $ids     Posts.
	 * @param string $heading Heading.
	 * @return string
	 */
	public static function articles_html( array $ids, $heading ) {
		if ( ! $ids ) {
			return '';
		}
		$posts = get_posts(
			array(
				'post_type'           => 'post',
				'post__in'            => $ids,
				'orderby'             => 'post__in',
				'posts_per_page'      => count( $ids ),
				'ignore_sticky_posts' => true,
				'suppress_filters'    => false,
			)
		);
		if ( ! $posts ) {
			return '';
		}
		self::prime_images( array_map( 'get_post_thumbnail_id', $posts ) );
		wp_enqueue_style( 'megv-art' );

		$html = '<section class="megv-art megv-art-articles"><h2 class="megv-art__heading">' . esc_html( $heading ) . '</h2><ul class="megv-art-articles__list">';
		foreach ( $posts as $post ) {
			$url     = get_permalink( $post );
			$image   = get_the_post_thumbnail( $post, 'medium', array( 'alt' => '' ) );
			$excerpt = $post->post_excerpt ? $post->post_excerpt : excerpt_remove_blocks( strip_shortcodes( $post->post_content ) );
			$excerpt = wp_trim_words( wp_strip_all_tags( $excerpt ), 20 );
			$title   = get_the_title( $post );
			if ( '' === $title ) {
				$title = __( '(no title)', 'meg-product-articles' );
			}
			$html .= '<li class="megv-art-card">';
			if ( $image ) {
				$html .= '<a class="megv-art-card__image" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $image . '</a>';
			}
			$html .= '<h3 class="megv-art-card__title"><a href="' . esc_url( $url ) . '">' . wp_kses_post( $title ) . '</a></h3>';
			$html .= '<p class="megv-art-card__date"><time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( '', $post ) ) . '</time></p>';
			if ( $excerpt ) {
				$html .= '<p class="megv-art-card__excerpt">' . esc_html( $excerpt ) . '</p>';
			}
			$html .= '</li>';
		}

		return $html . '</ul></section>';
	}

	/**
	 * Articles of a product.
	 *
	 * @param int    $product_id Product.
	 * @param string $heading    Heading; empty for the default.
	 * @param int    $count      How many; 0 for the setting.
	 * @return string
	 */
	public static function product_articles( $product_id, $heading = '', $count = 0 ) {
		if ( 'publish' !== get_post_status( $product_id ) || 'product' !== get_post_type( $product_id ) || post_password_required( $product_id ) ) {
			return '';
		}
		$count = $count > 0 ? min( 12, $count ) : (int) Settings::get( 'product_count' );

		return self::articles_html(
			Links::posts_for_product( $product_id, $count ),
			'' === $heading ? __( 'Related articles', 'meg-product-articles' ) : $heading
		);
	}

	/**
	 * Articles of a product category.
	 *
	 * @param int    $term_id Product category.
	 * @param string $heading Heading; empty for the default.
	 * @param int    $count   How many; 0 for the setting.
	 * @return string
	 */
	public static function category_articles( $term_id, $heading = '', $count = 0 ) {
		$term = get_term( $term_id, 'product_cat' );
		if ( ! $term instanceof \WP_Term ) {
			return '';
		}
		$count = $count > 0 ? min( 12, $count ) : (int) Settings::get( 'category_count' );
		if ( '' === $heading ) {
			/* translators: %s: product category name. */
			$heading = sprintf( __( 'Articles about %s', 'meg-product-articles' ), wp_specialchars_decode( $term->name ) );
		}

		return self::articles_html( Links::posts_for_category( $term->term_id, $count ), $heading );
	}

	/**
	 * Add the product grid at the end of a post.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public function append_products( $content ) {
		if ( 'yes' !== Settings::get( 'mentioned' ) || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query()
			|| get_the_ID() !== get_queried_object_id() || doing_filter( 'get_the_excerpt' ) ) {
			return $content;
		}
		$raw = (string) get_post_field( 'post_content', get_the_ID() );
		if ( has_block( 'meg-product-articles/mentioned-products', $raw ) || has_shortcode( $raw, 'megv_article_products' ) ) {
			return $content;
		}

		return $content . self::products_html( get_the_ID() );
	}

	/**
	 * Product tab, only when there is something to show.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function tab( $tabs ) {
		$product_id = get_queried_object_id();
		// A draft preview would otherwise get a tab with nothing in it.
		if ( 'tab' !== Settings::get( 'product_place' ) || ! is_singular( 'product' ) || 'publish' !== get_post_status( $product_id )
			|| ! Links::posts_for_product( $product_id, (int) Settings::get( 'product_count' ) ) ) {
			return $tabs;
		}
		$tabs['megv_art'] = array(
			'title'    => __( 'Related articles', 'meg-product-articles' ),
			'priority' => 25,
			'callback' => static function () use ( $product_id ) {
				echo self::product_articles( $product_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in articles_html().
			},
		);

		return $tabs;
	}

	/**
	 * Section below the product.
	 *
	 * @return void
	 */
	public function product_section() {
		if ( 'section' === Settings::get( 'product_place' ) && is_singular( 'product' ) ) {
			echo self::product_articles( get_queried_object_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in articles_html().
		}
	}

	/**
	 * Section on the first page of a product category.
	 *
	 * @return void
	 */
	public function category_section() {
		if ( 'yes' === Settings::get( 'category' ) && is_product_category() && ! is_paged() ) {
			echo self::category_articles( get_queried_object_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in articles_html().
		}
	}

	/**
	 * Add the section after the "no results" block of an empty product category, once.
	 *
	 * @param string $html Block output; empty when the collection has products.
	 * @return string
	 */
	public function after_no_results( $html ) {
		static $done = false;
		global $wp_query;
		// Another, empty collection on a category that has products must not bring the section.
		if ( $done || '' === trim( $html ) || ! is_product_category() || ! $wp_query || $wp_query->post_count ) {
			return $html;
		}
		$done = true;
		ob_start();
		$this->category_section();

		return $html . ob_get_clean();
	}

	/**
	 * Articles for a product or a category; without either, for the page being viewed.
	 *
	 * @param int    $product_id Product or 0.
	 * @param int    $term_id    Product category or 0.
	 * @param string $heading    Heading.
	 * @param int    $count      How many.
	 * @return string
	 */
	public static function context_articles( $product_id, $term_id, $heading, $count ) {
		if ( ! $product_id && ! $term_id ) {
			if ( is_singular( 'product' ) ) {
				$product_id = get_queried_object_id();
			} elseif ( is_product_category() ) {
				$term_id = get_queried_object_id();
			}
		}
		if ( $product_id ) {
			return self::product_articles( $product_id, $heading, $count );
		}

		return $term_id ? self::category_articles( $term_id, $heading, $count ) : '';
	}

	/**
	 * [megv_product_articles product="" category="" heading="" count=""].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public function articles_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'product'  => '',
				'category' => '',
				'heading'  => '',
				'count'    => '',
			),
			$atts,
			'megv_product_articles'
		);

		return self::context_articles(
			(int) current( Rules::ids( $atts['product'], 1 ) ),
			(int) current( Rules::ids( $atts['category'], 1 ) ),
			sanitize_text_field( $atts['heading'] ),
			(int) Rules::number( $atts['count'], 1, 12 )
		);
	}

	/**
	 * [megv_article_products post="" heading="" limit=""].
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public function products_shortcode( $atts ) {
		$atts    = shortcode_atts(
			array(
				'post'    => '',
				'heading' => '',
				'limit'   => '',
			),
			$atts,
			'megv_article_products'
		);
		$post_id = (int) current( Rules::ids( $atts['post'], 1 ) );

		return self::products_html(
			$post_id ? $post_id : (int) get_the_ID(),
			sanitize_text_field( $atts['heading'] ),
			(int) Rules::number( $atts['limit'], 1, 24 )
		);
	}
}
