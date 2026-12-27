<?php
/**
 * Run: php tests/test-rules.php
 *
 * @package Megventure\Woo\ProductArticles
 */

// phpcs:disable

if ( ! defined( 'ABSPATH' ) ) {
	// Outside WordPress only the command line test may load this file.
	if ( 'cli' !== PHP_SAPI ) {
		exit;
	}
	define( 'ABSPATH', __DIR__ );
}

require dirname( __DIR__ ) . '/includes/class-rules.php';

use Megventure\Woo\ProductArticles\Rules;

$fail  = 0;
$total = 0;
$check = function ( $name, $got, $want ) use ( &$fail, &$total ) {
	$total++;
	if ( $got !== $want ) {
		$fail++;
		echo "FAIL $name: " . var_export( $got, true ) . "\n";
	}
};

$check( 'ids string', Rules::ids( '3, 5,3,0,-2,1e3,abc,7' ), array( 3, 5, 7 ) );
$check( 'ids array', Rules::ids( array( 9, '9', 4.5, null, array( 1 ), '12' ) ), array( 9, 12 ) );
$check( 'ids max', Rules::ids( array( 1, 2, 3 ), 2 ), array( 1, 2 ) );
$check( 'ids junk', Rules::ids( false ), array() );
$check( 'number ok', Rules::number( '3', 1, 12 ), 3 );
foreach ( array( '0', '13', '-1', '1.5', '1e1', 'Infinity', 'NaN', '', str_repeat( '9', 40 ), null, array() ) as $i => $bad ) {
	$check( "number bad $i", Rules::number( $bad, 1, 12 ), null );
}
$check( 'cursor ok', Rules::cursor( '120' ), 120 );
$check( 'cursor zero', Rules::cursor( 0 ), 0 );
foreach ( array( '-1', '+1', '1.5', '1e5', 'INF', 'NaN', 'abc', '12abc', ' 12', "12\n", '', str_repeat( '9', 30 ), 1.5, INF, NAN, null, true, array( '1' ) ) as $i => $bad ) {
	$check( "cursor bad $i", Rules::cursor( $bad ), null );
}
foreach ( array( 'INF', 'NAN', '1e2', '+3', 2.5, INF, true ) as $i => $bad ) {
	$check( "number bad extra $i", Rules::number( $bad, 1, 12 ), null );
}
$check( 'ids refuse floats', Rules::ids( array( INF, NAN, -3, 2.0, '1e3', 'INF' ) ), array() );
$block = function ( $name, $attrs, $inner = array() ) {
	return array( 'blockName' => $name, 'attrs' => $attrs, 'innerBlocks' => $inner );
};
$check(
	'blocks nested',
	Rules::ids_from_blocks(
		array(
			$block( 'core/group', array(), array( $block( 'woocommerce/single-product', array( 'productId' => 11 ) ) ) ),
			$block( 'woocommerce/handpicked-products', array( 'products' => array( 12, 11 ) ) ),
			$block( 'woocommerce/product-collection', array( 'query' => array( 'woocommerceHandPickedProducts' => array( '13' ) ) ) ),
			$block( 'woocommerce/featured-product', array( 'productId' => 14 ) ),
			$block( 'core/paragraph', array( 'productId' => 99 ) ),
		)
	),
	array( 11, 12, 13, 14 )
);
$got = Rules::from_shortcodes( 'a [add_to_cart id="5"] [product_page sku=\'AB-1\'] [products ids="6,7" columns="2"] [product id=8] [[add_to_cart id="50"]] [other id="51"] [products category="9"] [add_to_cart data-id="52"]' );
$check( 'shortcode ids', $got['ids'], array( 5, 6, 7, 8 ) );
$check( 'shortcode skus', $got['skus'], array( 'AB-1' ) );

echo $fail ? "$fail of $total failed\n" : "OK, $total checks\n";
exit( $fail ? 1 : 0 );
