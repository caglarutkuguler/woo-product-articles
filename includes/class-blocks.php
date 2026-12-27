<?php
/**
 * The two blocks, rendered on the server.
 *
 * @package Megventure\Woo\ProductArticles
 */

namespace Megventure\Woo\ProductArticles;

defined( 'ABSPATH' ) || exit;

/**
 * Block registration.
 */
class Blocks {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'init', array( $this, 'blocks' ) );
	}

	/**
	 * Register both blocks.
	 *
	 * @return void
	 */
	public function blocks() {
		foreach ( array( 'related-articles', 'mentioned-products' ) as $name ) {
			$type = register_block_type(
				MEGV_ART_PATH . 'blocks/' . $name,
				array( 'render_callback' => array( $this, 'related-articles' === $name ? 'articles' : 'products' ) )
			);
			foreach ( $type ? $type->editor_script_handles : array() as $handle ) {
				wp_set_script_translations( $handle, 'meg-product-articles', MEGV_ART_PATH . 'languages' );
			}
		}
	}

	/**
	 * Render "Related articles".
	 *
	 * @param array $attributes Attributes.
	 * @return string
	 */
	public function articles( $attributes ) {
		return $this->wrap(
			Storefront::context_articles(
				(int) current( Rules::ids( $attributes['productId'], 1 ) ),
				(int) current( Rules::ids( $attributes['categoryId'], 1 ) ),
				sanitize_text_field( $attributes['heading'] ),
				(int) Rules::number( $attributes['count'], 1, 12 )
			)
		);
	}

	/**
	 * Render "Products mentioned".
	 *
	 * @param array     $attributes Attributes.
	 * @param string    $content    Content.
	 * @param \WP_Block $block      Block.
	 * @return string
	 */
	public function products( $attributes, $content = '', $block = null ) {
		$post_id = (int) current( Rules::ids( $attributes['postId'], 1 ) );
		if ( ! $post_id && $block && isset( $block->context['postId'] ) ) {
			$post_id = (int) $block->context['postId'];
		}

		return $this->wrap(
			Storefront::products_html( $post_id ? $post_id : (int) get_the_ID(), sanitize_text_field( $attributes['heading'] ) )
		);
	}

	/**
	 * Add the block wrapper, so that alignment and spacing apply.
	 *
	 * @param string $html Inner HTML.
	 * @return string
	 */
	private function wrap( $html ) {
		return '' === $html ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}
}
