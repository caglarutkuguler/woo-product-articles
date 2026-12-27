<?php
/**
 * Decisions that need no WordPress: identifiers, numbers and the products found in post content.
 *
 * @package Megventure\Woo\ProductArticles
 */

namespace Megventure\Woo\ProductArticles;

defined( 'ABSPATH' ) || exit;

/**
 * Pure rules.
 */
class Rules {

	const MAX_PRODUCTS = 48;

	/**
	 * A list of positive whole numbers without repeats, in the given order.
	 *
	 * @param mixed $value Array, or a comma separated string.
	 * @param int   $max   Longest list returned.
	 * @return int[]
	 */
	public static function ids( $value, $max = self::MAX_PRODUCTS ) {
		if ( is_string( $value ) || is_int( $value ) ) {
			$value = explode( ',', (string) $value );
		}
		if ( ! is_array( $value ) ) {
			return array();
		}
		$ids = array();
		foreach ( $value as $item ) {
			if ( ! is_int( $item ) && ! is_string( $item ) ) {
				continue;
			}
			$item = trim( (string) $item );
			if ( ! preg_match( '/^[1-9][0-9]{0,11}$/', $item ) ) {
				continue;
			}
			$ids[ (int) $item ] = (int) $item;
			if ( count( $ids ) >= $max ) {
				break;
			}
		}

		return array_values( $ids );
	}

	/**
	 * A whole number within limits, or null when the input is not one. Signs, decimals,
	 * exponents, "Infinity" and "NaN" are all refused.
	 *
	 * @param mixed $value Input.
	 * @param int   $min   Smallest accepted.
	 * @param int   $max   Largest accepted.
	 * @return int|null
	 */
	public static function number( $value, $min, $max ) {
		if ( ! is_int( $value ) && ! is_string( $value ) ) {
			return null;
		}
		$value = trim( (string) $value );
		if ( ! preg_match( '/^[0-9]{1,4}$/', $value ) ) {
			return null;
		}
		$number = (int) $value;

		return ( $number >= $min && $number <= $max ) ? $number : null;
	}

	/**
	 * The last post id a scan has checked, or null when the input is not one. Nothing is cast:
	 * a sign, decimal point, exponent, "INF", "NaN" or letters refuse the whole value.
	 *
	 * @param mixed $value Input.
	 * @return int|null
	 */
	public static function cursor( $value ) {
		if ( ! is_int( $value ) && ! is_string( $value ) ) {
			return null;
		}
		$value = (string) $value;

		return preg_match( '/^[0-9]{1,12}$/D', $value ) ? (int) $value : null;
	}

	/**
	 * Products shown by WooCommerce blocks, from the result of parse_blocks().
	 *
	 * @param array $blocks Parsed blocks.
	 * @return int[]
	 */
	public static function ids_from_blocks( array $blocks ) {
		$found = array();
		foreach ( $blocks as $block ) {
			$name  = isset( $block['blockName'] ) ? $block['blockName'] : '';
			$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
			if ( ( 'woocommerce/single-product' === $name || 'woocommerce/featured-product' === $name ) && isset( $attrs['productId'] ) ) {
				$found[] = $attrs['productId'];
			} elseif ( 'woocommerce/handpicked-products' === $name && isset( $attrs['products'] ) && is_array( $attrs['products'] ) ) {
				$found = array_merge( $found, $attrs['products'] );
			} elseif ( 'woocommerce/product-collection' === $name && isset( $attrs['query']['woocommerceHandPickedProducts'] ) && is_array( $attrs['query']['woocommerceHandPickedProducts'] ) ) {
				$found = array_merge( $found, $attrs['query']['woocommerceHandPickedProducts'] );
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$found = array_merge( $found, self::ids_from_blocks( $block['innerBlocks'] ) );
			}
		}

		return self::ids( $found );
	}

	/**
	 * Products and SKUs named by WooCommerce shortcodes in a text. Escaped shortcodes ([[...]]) are ignored.
	 *
	 * @param string $content Post content.
	 * @return array{ids: int[], skus: string[]}
	 */
	public static function from_shortcodes( $content ) {
		$ids  = array();
		$skus = array();
		if ( preg_match_all( '/(?<!\[)\[(add_to_cart|add_to_cart_url|product_page|product|products)(\s[^\]]*)\]/', (string) $content, $codes, PREG_SET_ORDER ) ) {
			foreach ( $codes as $code ) {
				if ( ! preg_match_all( '/(?<![\w-])(id|ids|sku|skus)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'\]]+))/', $code[2], $atts, PREG_SET_ORDER ) ) {
					continue;
				}
				foreach ( $atts as $att ) {
					$value = implode( '', array_slice( $att, 2 ) );
					if ( 'id' === $att[1] || 'ids' === $att[1] ) {
						$ids = array_merge( $ids, explode( ',', $value ) );
					} else {
						$skus = array_merge( $skus, array_filter( array_map( 'trim', explode( ',', $value ) ), 'strlen' ) );
					}
				}
			}
		}

		return array(
			'ids'  => self::ids( $ids ),
			'skus' => array_slice( array_values( array_unique( $skus ) ), 0, self::MAX_PRODUCTS ),
		);
	}
}
