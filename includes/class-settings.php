<?php
/**
 * Settings under WooCommerce > Settings > Products > Product articles.
 *
 * @package Megventure\Woo\ProductArticles
 */

namespace Megventure\Woo\ProductArticles;

defined( 'ABSPATH' ) || exit;

/**
 * Options and their screen.
 */
class Settings {

	const SECTION = 'megv_art';

	const DEFAULTS = array(
		'product_place'  => 'tab',
		'product_count'  => '3',
		'category'       => 'yes',
		'category_count' => '3',
		'mentioned'      => 'yes',
		'mentioned_max'  => '8',
		'schema'         => 'yes',
		'delete_data'    => 'no',
	);

	const NUMBERS = array(
		'product_count'  => array( 1, 12 ),
		'category_count' => array( 1, 12 ),
		'mentioned_max'  => array( 1, 24 ),
	);

	/**
	 * Read an option.
	 *
	 * @param string $key Key without prefix.
	 * @return string
	 */
	public static function get( $key ) {
		$value = get_option( 'megv_art_' . $key, self::DEFAULTS[ $key ] );
		if ( isset( self::NUMBERS[ $key ] ) ) {
			$number = Rules::number( $value, self::NUMBERS[ $key ][0], self::NUMBERS[ $key ][1] );
			return null === $number ? self::DEFAULTS[ $key ] : (string) $number;
		}

		return (string) $value;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_get_sections_products', array( $this, 'section' ) );
		add_filter( 'woocommerce_get_settings_products', array( $this, 'fields' ), 10, 2 );
		foreach ( array_keys( self::NUMBERS ) as $key ) {
			add_filter( 'woocommerce_admin_settings_sanitize_option_megv_art_' . $key, array( $this, 'sanitize_number' ), 10, 3 );
		}
		add_filter( 'plugin_action_links_' . plugin_basename( MEGV_ART_FILE ), array( $this, 'action_link' ) );
	}

	/**
	 * Settings link in the plugin list.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public function action_link( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=wc-settings&tab=products&section=' . self::SECTION ) ),
				esc_html__( 'Settings', 'meg-product-articles' )
			)
		);

		return $links;
	}

	/**
	 * Add the section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public function section( $sections ) {
		$sections[ self::SECTION ] = __( 'Product articles', 'meg-product-articles' );

		return $sections;
	}

	/**
	 * Refuse anything that is not a whole number within the limits; the stored value stays.
	 *
	 * @param mixed $value     Cleaned value.
	 * @param array $option    Field.
	 * @param mixed $raw_value Submitted value.
	 * @return string
	 */
	public function sanitize_number( $value, $option, $raw_value ) {
		$key    = substr( $option['id'], strlen( 'megv_art_' ) );
		$limits = self::NUMBERS[ $key ];
		$number = Rules::number( is_string( $raw_value ) ? wp_unslash( $raw_value ) : $raw_value, $limits[0], $limits[1] );
		if ( null !== $number ) {
			return (string) $number;
		}
		\WC_Admin_Settings::add_error(
			sprintf(
				/* translators: 1: field name, 2: smallest number, 3: largest number. */
				__( '%1$s was not changed. Enter a whole number from %2$d to %3$d.', 'meg-product-articles' ),
				$option['title'],
				$limits[0],
				$limits[1]
			)
		);

		return self::get( $key );
	}

	/**
	 * Fields of the section.
	 *
	 * @param array  $settings Fields.
	 * @param string $section  Current section.
	 * @return array
	 */
	public function fields( $settings, $section ) {
		if ( self::SECTION !== $section ) {
			return $settings;
		}

		return array(
			array(
				'type'  => 'title',
				'id'    => 'megv_art_title',
				'title' => __( 'Product articles', 'meg-product-articles' ),
				'desc'  => __( 'Link posts to products in the post editor or on the product edit screen. Products shown in a post with WooCommerce blocks or shortcodes are linked when the post is saved.', 'meg-product-articles' ),
			),
			array(
				'id'      => 'megv_art_product_place',
				'title'   => __( 'Related articles on product pages', 'meg-product-articles' ),
				'type'    => 'select',
				'default' => self::DEFAULTS['product_place'],
				'options' => array(
					'tab'     => __( 'In a product tab', 'meg-product-articles' ),
					'section' => __( 'In a section below the product', 'meg-product-articles' ),
					'off'     => __( 'Only where I add the block or shortcode', 'meg-product-articles' ),
				),
			),
			$this->number( 'product_count', __( 'Articles on a product page', 'meg-product-articles' ) ),
			array(
				'id'      => 'megv_art_category',
				'title'   => __( 'Product category pages', 'meg-product-articles' ),
				'type'    => 'checkbox',
				'default' => self::DEFAULTS['category'],
				'desc'    => __( 'Show related articles below the products', 'meg-product-articles' ),
			),
			$this->number( 'category_count', __( 'Articles on a category page', 'meg-product-articles' ) ),
			array(
				'id'      => 'megv_art_mentioned',
				'title'   => __( 'Products mentioned', 'meg-product-articles' ),
				'type'    => 'checkbox',
				'default' => self::DEFAULTS['mentioned'],
				'desc'    => __( 'Show the linked products at the end of each post', 'meg-product-articles' ),
			),
			$this->number( 'mentioned_max', __( 'Products at the end of a post', 'meg-product-articles' ) ),
			array(
				'id'       => 'megv_art_schema',
				'title'    => __( 'Structured data', 'meg-product-articles' ),
				'type'     => 'checkbox',
				'default'  => self::DEFAULTS['schema'],
				'desc'     => __( 'Tell search engines which products a post mentions', 'meg-product-articles' ),
				'desc_tip' => __( 'Nothing is added while a known SEO plugin is active.', 'meg-product-articles' ),
			),
			array(
				'id'      => 'megv_art_delete_data',
				'title'   => __( 'Uninstall', 'meg-product-articles' ),
				'type'    => 'checkbox',
				'default' => self::DEFAULTS['delete_data'],
				'desc'    => __( 'Delete the settings and all product links when the plugin is deleted', 'meg-product-articles' ),
			),
			array(
				'type'  => 'megv_art_scan',
				'title' => __( 'Existing posts', 'meg-product-articles' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'megv_art_title',
			),
		);
	}

	/**
	 * A number field.
	 *
	 * @param string $key   Key without prefix.
	 * @param string $title Label.
	 * @return array
	 */
	private function number( $key, $title ) {
		return array(
			'id'                => 'megv_art_' . $key,
			'title'             => $title,
			'type'              => 'number',
			'default'           => self::DEFAULTS[ $key ],
			'css'               => 'width:80px',
			'custom_attributes' => array(
				'min'       => self::NUMBERS[ $key ][0],
				'max'       => self::NUMBERS[ $key ][1],
				'step'      => 1,
				'inputmode' => 'numeric',
			),
		);
	}
}
