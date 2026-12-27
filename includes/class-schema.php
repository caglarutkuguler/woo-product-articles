<?php
/**
 * Article structured data with the mentioned products. Printed only when no known SEO plugin is active.
 *
 * @package Megventure\Woo\ProductArticles
 */

namespace Megventure\Woo\ProductArticles;

defined( 'ABSPATH' ) || exit;

/**
 * JSON-LD.
 */
class Schema {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_footer', array( $this, 'output' ) );
	}

	/**
	 * Whether another plugin already describes articles.
	 *
	 * @return bool
	 */
	public static function has_seo_plugin() {
		$found = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' )
			|| defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) || defined( 'SLIM_SEO_VER' );

		return (bool) apply_filters( 'megv_art_has_seo_plugin', $found );
	}

	/**
	 * Plain text for the data: titles arrive with HTML entities, which JSON-LD would keep as they are.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function plain( $text ) {
		return html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * Print the data on a single post.
	 *
	 * @return void
	 */
	public function output() {
		if ( 'yes' !== Settings::get( 'schema' ) || ! is_singular( 'post' ) || self::has_seo_plugin() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof \WP_Post || post_password_required( $post ) ) {
			return;
		}
		$products = Storefront::visible_products( $post->ID, 24 );
		if ( ! $products ) {
			return;
		}
		$mentions = array();
		foreach ( $products as $product ) {
			// Name and address only: prices stay with the product page.
			$mentions[] = array(
				'@type' => 'Product',
				'name'  => self::plain( $product->get_name() ),
				'url'   => $product->get_permalink(),
			);
		}
		$data  = array(
			'@context'         => 'https://schema.org',
			'@type'            => 'Article',
			'headline'         => self::plain( get_the_title( $post ) ),
			'mainEntityOfPage' => get_permalink( $post ),
			'datePublished'    => get_the_date( 'c', $post ),
			'dateModified'     => get_the_modified_date( 'c', $post ),
			'author'           => array(
				'@type' => 'Person',
				'name'  => self::plain( get_the_author_meta( 'display_name', (int) $post->post_author ) ),
			),
			'mentions'         => $mentions,
		);
		$image = get_the_post_thumbnail_url( $post, 'full' );
		if ( $image ) {
			$data['image'] = $image;
		}
		$data = apply_filters( 'megv_art_article_schema', $data, $post );
		if ( $data ) {
			echo '<script type="application/ld+json" class="megv-art-schema">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n";
		}
	}
}
