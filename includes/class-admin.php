<?php
/**
 * Editor boxes on posts and products, and the post categories of a product category.
 *
 * @package Megventure\Woo\ProductArticles
 */

namespace Megventure\Woo\ProductArticles;

defined( 'ABSPATH' ) || exit;

/**
 * Administration.
 */
class Admin {

	const NONCE = 'megv_art_save';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'add_meta_boxes_post', array( $this, 'post_box' ) );
		add_action( 'add_meta_boxes_product', array( $this, 'product_box' ) );
		add_action( 'save_post_post', array( $this, 'save_post' ), 10, 1 );
		add_action( 'save_post_product', array( $this, 'save_product' ), 10, 1 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_ajax_megv_art_search', array( $this, 'search' ) );
		add_action( 'product_cat_add_form_fields', array( $this, 'term_add' ), 20 );
		add_action( 'product_cat_edit_form_fields', array( $this, 'term_edit' ), 20 );
		add_action( 'created_product_cat', array( $this, 'term_save' ) );
		add_action( 'edited_product_cat', array( $this, 'term_save' ) );
	}

	/**
	 * Scripts of the two editor screens.
	 *
	 * @return void
	 */
	public function assets() {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base || ! in_array( $screen->post_type, array( 'post', 'product' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'woocommerce_admin_styles' );
		wp_enqueue_script( 'megv-art-admin', MEGV_ART_URL . 'assets/js/admin.js', array( 'jquery', 'selectWoo' ), asset_version( 'assets/js/admin.js' ), true );
		wp_localize_script(
			'megv-art-admin',
			'megvArt',
			array(
				'url'   => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'megv_art_search' ),
			)
		);
	}

	/**
	 * Search products or posts by title. Open to people who can write posts.
	 *
	 * @return void
	 */
	public function search() {
		check_ajax_referer( 'megv_art_search', 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_products' ) ) {
			wp_send_json_error( null, 403 );
		}
		$type = isset( $_GET['type'] ) && 'post' === $_GET['type'] ? 'post' : 'product';
		$term = isset( $_GET['term'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_GET['term'] ) ), 0, 100 ) : '';
		if ( '' === $term ) {
			wp_send_json_success( array() );
		}
		$args = array(
			'post_type'           => $type,
			'post_status'         => 'post' === $type ? array( 'publish', 'future', 'draft', 'pending' ) : 'publish',
			'posts_per_page'      => 20,
			's'                   => $term,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);
		if ( 'post' === $type && ! current_user_can( 'edit_others_posts' ) ) {
			$args['author'] = get_current_user_id();
		}
		$posts = get_posts( $args );
		if ( 'product' === $type ) {
			$by_sku = wc_get_product_id_by_sku( $term );
			if ( $by_sku ) {
				$id    = 'product_variation' === get_post_type( $by_sku ) ? (int) wp_get_post_parent_id( $by_sku ) : (int) $by_sku;
				$match = get_post( $id );
				if ( $match && 'publish' === $match->post_status && ! in_array( $id, wp_list_pluck( $posts, 'ID' ), true ) ) {
					array_unshift( $posts, $match );
				}
			}
		}
		$results = array();
		foreach ( $posts as $post ) {
			$results[] = array(
				'id'   => $post->ID,
				'text' => self::label( $post->ID ),
			);
		}
		wp_send_json_success( $results );
	}

	/**
	 * Whether the title of a post or product may be shown to the current user.
	 *
	 * @param int $id Post or product.
	 * @return bool
	 */
	private static function may_read( $id ) {
		return 'publish' === get_post_status( $id ) || current_user_can( 'read_post', $id );
	}

	/**
	 * Plain title with the id.
	 *
	 * @param int $id Post or product.
	 * @return string
	 */
	private static function label( $id ) {
		$title = self::may_read( $id ) ? html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' ) : __( 'Not visible to you', 'meg-product-articles' );

		return $title . ' (#' . (int) $id . ')';
	}

	/**
	 * Box in the post editor.
	 *
	 * @return void
	 */
	public function post_box() {
		add_meta_box( 'megv-art-products', __( 'Linked products', 'meg-product-articles' ), array( $this, 'render_post_box' ), 'post', 'side' );
	}

	/**
	 * Product picker.
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public function render_post_box( $post ) {
		wp_nonce_field( self::NONCE, 'megv_art_nonce' );
		$picked = Links::picked( $post->ID );
		echo '<p><label for="megv-art-picked">' . esc_html__( 'Products this post is about', 'meg-product-articles' ) . '</label></p>';
		echo '<input type="hidden" name="megv_art_picked_present" value="1">';
		echo '<select id="megv-art-picked" class="megv-art-search" name="megv_art_picked[]" multiple data-type="product" data-placeholder="' . esc_attr__( 'Search by name or SKU', 'meg-product-articles' ) . '" style="width:100%">';
		foreach ( $picked as $id ) {
			if ( 'product' === get_post_type( $id ) ) {
				echo '<option value="' . (int) $id . '" selected>' . esc_html( self::label( $id ) ) . '</option>';
			}
		}
		echo '</select>';

		$found = array_diff( Links::products( $post->ID ), $picked );
		if ( $found ) {
			echo '<p>' . esc_html__( 'Also linked because the content shows them:', 'meg-product-articles' ) . '</p><ul style="list-style:disc;margin-left:1.5em">';
			foreach ( $found as $id ) {
				echo '<li>' . esc_html( self::label( $id ) ) . '</li>';
			}
			echo '</ul>';
		}
	}

	/**
	 * Whether the box of a given editor was submitted by someone allowed to.
	 *
	 * @param int $post_id Post or product.
	 * @return bool
	 */
	private function may_save( $post_id ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return false;
		}
		$nonce = isset( $_POST['megv_art_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['megv_art_nonce'] ) ) : '';
		$own   = isset( $_POST['post_ID'] ) && (int) $_POST['post_ID'] === (int) $post_id;

		return $own && wp_verify_nonce( $nonce, self::NONCE ) && current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Submitted identifiers.
	 *
	 * @param string $field Field.
	 * @return int[]
	 */
	private function posted_ids( $field ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Checked in may_save() / term_save(); Rules::ids() keeps digits only.
		return Rules::ids( isset( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : array() );
	}

	/**
	 * Store the products chosen in the post editor.
	 *
	 * @param int $post_id Post.
	 * @return void
	 */
	public function save_post( $post_id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- may_save() verifies it.
		if ( isset( $_POST['megv_art_picked_present'] ) && $this->may_save( $post_id ) ) {
			// The index is rebuilt by Links on the same hook, one step later.
			$ids = $this->posted_ids( 'megv_art_picked' );
			if ( $ids ) {
				update_post_meta( $post_id, Links::PICKED, $ids );
			} else {
				delete_post_meta( $post_id, Links::PICKED );
			}
		}
	}

	/**
	 * Box on the product edit screen.
	 *
	 * @return void
	 */
	public function product_box() {
		add_meta_box( 'megv-art-articles', __( 'Related articles', 'meg-product-articles' ), array( $this, 'render_product_box' ), 'product', 'side' );
	}

	/**
	 * Linked posts and a field to add more.
	 *
	 * @param \WP_Post $product Product.
	 * @return void
	 */
	public function render_product_box( $product ) {
		wp_nonce_field( self::NONCE, 'megv_art_nonce' );
		$posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'posts_per_page' => 50,
				'meta_key'       => Links::PRODUCT, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $product->ID, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		echo '<input type="hidden" name="megv_art_articles_present" value="1">';
		if ( $posts ) {
			echo '<ul>';
			foreach ( $posts as $post ) {
				if ( ! self::may_read( $post->ID ) ) {
					continue;
				}
				$picked = in_array( (int) $product->ID, Links::picked( $post->ID ), true );
				$title  = wp_strip_all_tags( get_the_title( $post ) );
				$title  = '' === $title ? __( '(no title)', 'meg-product-articles' ) : $title;
				if ( 'publish' !== $post->post_status ) {
					$title .= ' — ' . get_post_status_object( $post->post_status )->label;
				}
				echo '<li><label>';
				if ( $picked && current_user_can( 'edit_post', $post->ID ) ) {
					echo '<input type="hidden" name="megv_art_listed[]" value="' . (int) $post->ID . '">';
					echo '<input type="checkbox" name="megv_art_keep[]" value="' . (int) $post->ID . '" checked> ' . esc_html( $title );
				} else {
					echo '<input type="checkbox" checked disabled> ' . esc_html( $title );
					if ( ! $picked ) {
						echo ' <em>' . esc_html__( '(shown in the content)', 'meg-product-articles' ) . '</em>';
					}
				}
				echo '</label></li>';
			}
			echo '</ul><p class="description">' . esc_html__( 'Untick to remove a link, then update the product.', 'meg-product-articles' ) . '</p>';
		}
		echo '<p><label for="megv-art-add">' . esc_html__( 'Add articles', 'meg-product-articles' ) . '</label></p>';
		echo '<select id="megv-art-add" class="megv-art-search" name="megv_art_add[]" multiple data-type="post" data-placeholder="' . esc_attr__( 'Search by title', 'meg-product-articles' ) . '" style="width:100%"></select>';
	}

	/**
	 * Apply the changes made on the product edit screen to the posts.
	 *
	 * @param int $product_id Product.
	 * @return void
	 */
	public function save_product( $product_id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- may_save() verifies it.
		if ( ! isset( $_POST['megv_art_articles_present'] ) || ! $this->may_save( $product_id ) ) {
			return;
		}
		$remove = array_diff( $this->posted_ids( 'megv_art_listed' ), $this->posted_ids( 'megv_art_keep' ) );
		foreach ( $remove as $post_id ) {
			if ( 'post' === get_post_type( $post_id ) && current_user_can( 'edit_post', $post_id ) ) {
				Links::set_picked( $post_id, array_diff( Links::picked( $post_id ), array( (int) $product_id ) ) );
			}
		}
		foreach ( $this->posted_ids( 'megv_art_add' ) as $post_id ) {
			if ( 'post' === get_post_type( $post_id ) && current_user_can( 'edit_post', $post_id ) ) {
				Links::set_picked( $post_id, array_merge( Links::picked( $post_id ), array( (int) $product_id ) ) );
			}
		}
	}

	/**
	 * Checkboxes of the post categories.
	 *
	 * @param int[] $selected Ticked.
	 * @return void
	 */
	private function term_boxes( array $selected ) {
		wp_nonce_field( self::NONCE, 'megv_art_term_nonce' );
		echo '<div style="max-height:12em;overflow:auto">';
		foreach ( get_categories( array( 'hide_empty' => false ) ) as $category ) {
			echo '<label style="display:block"><input type="checkbox" name="megv_art_post_cats[]" value="' . (int) $category->term_id . '"' . checked( in_array( (int) $category->term_id, $selected, true ), true, false ) . '> ' . esc_html( wp_specialchars_decode( $category->name ) ) . '</label>';
		}
		echo '</div><p class="description">' . esc_html__( 'Posts in these categories are listed on this product category page, together with posts linked to its products.', 'meg-product-articles' ) . '</p>';
	}

	/**
	 * Field on the "add category" form.
	 *
	 * @return void
	 */
	public function term_add() {
		echo '<div class="form-field"><label>' . esc_html__( 'Post categories', 'meg-product-articles' ) . '</label>';
		$this->term_boxes( array() );
		echo '</div>';
	}

	/**
	 * Field on the "edit category" form.
	 *
	 * @param \WP_Term $term Product category.
	 * @return void
	 */
	public function term_edit( $term ) {
		echo '<tr class="form-field"><th scope="row">' . esc_html__( 'Post categories', 'meg-product-articles' ) . '</th><td>';
		$this->term_boxes( Rules::ids( get_term_meta( $term->term_id, Links::TERM_CATS, true ) ) );
		echo '</td></tr>';
	}

	/**
	 * Store the mapping.
	 *
	 * @param int $term_id Product category.
	 * @return void
	 */
	public function term_save( $term_id ) {
		$nonce = isset( $_POST['megv_art_term_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['megv_art_term_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) || ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		$ids = $this->posted_ids( 'megv_art_post_cats' );
		if ( $ids ) {
			update_term_meta( $term_id, Links::TERM_CATS, $ids );
		} else {
			delete_term_meta( $term_id, Links::TERM_CATS );
		}
	}
}
