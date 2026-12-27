<?php
/**
 * Removes stored data, only when the shop asked for it.
 *
 * @package Megventure\Woo\ProductArticles
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( 'yes' !== get_option( 'megv_art_delete_data' ) ) {
	return;
}

delete_post_meta_by_key( '_megv_art_picked' );
delete_post_meta_by_key( '_megv_art_product' );
delete_metadata( 'term', 0, '_megv_art_post_cats', '', true );

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Cached lists; they would expire within a day anyway.
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_megv_art_' ) . '%', $wpdb->esc_like( '_transient_timeout_megv_art_' ) . '%' ) );

foreach ( array( 'generation', 'product_place', 'product_count', 'category', 'category_count', 'mentioned', 'mentioned_max', 'schema', 'delete_data' ) as $megv_art_key ) {
	delete_option( 'megv_art_' . $megv_art_key );
}
