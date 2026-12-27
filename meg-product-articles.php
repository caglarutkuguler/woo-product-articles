<?php
/**
 * Plugin Name:          MEG Product Articles for WooCommerce
 * Description:          Shows your posts on the related product and category pages, and the products a post mentions under the post.
 * Version:              1.0.0
 * Requires at least:    7.1
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               MEG Venture
 * Author URI:           https://megventure.com
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          meg-product-articles
 * Domain Path:          /languages
 * WC requires at least: 10.0
 * WC tested up to:      11.4
 *
 * @package Megventure\Woo\ProductArticles
 */

namespace Megventure\Woo\ProductArticles;

defined( 'ABSPATH' ) || exit;

define( 'MEGV_ART_VERSION', '1.0.0' );
define( 'MEGV_ART_FILE', __FILE__ );
define( 'MEGV_ART_PATH', plugin_dir_path( __FILE__ ) );
define( 'MEGV_ART_URL', plugin_dir_url( __FILE__ ) );

require_once MEGV_ART_PATH . 'includes/class-rules.php';
require_once MEGV_ART_PATH . 'includes/class-links.php';
require_once MEGV_ART_PATH . 'includes/class-settings.php';
require_once MEGV_ART_PATH . 'includes/class-storefront.php';
require_once MEGV_ART_PATH . 'includes/class-blocks.php';
require_once MEGV_ART_PATH . 'includes/class-schema.php';
require_once MEGV_ART_PATH . 'includes/class-admin.php';
require_once MEGV_ART_PATH . 'includes/class-scanner.php';

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', MEGV_ART_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', MEGV_ART_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', __NAMESPACE__ . '\\missing_woocommerce_notice' );
			return;
		}

		( new Links() )->register();
		( new Settings() )->register();
		( new Storefront() )->register();
		( new Blocks() )->register();
		( new Schema() )->register();

		if ( is_admin() ) {
			( new Admin() )->register();
			( new Scanner() )->register();
		}
	}
);

register_activation_hook(
	__FILE__,
	static function () {
		// Stored from the start and autoloaded, so that reading them costs no query.
		add_option( 'megv_art_generation', 1, '', true );
		foreach ( Settings::DEFAULTS as $key => $value ) {
			add_option( 'megv_art_' . $key, $value, '', true );
		}
	}
);

/**
 * Version of a style or script: the plugin version and the time the file last changed, so that a
 * reinstalled file is not served from a browser or CDN cache.
 *
 * @param string $path File, relative to the plugin folder.
 * @return string
 */
function asset_version( $path ) {
	$file = MEGV_ART_PATH . $path;

	return file_exists( $file ) ? MEGV_ART_VERSION . '.' . filemtime( $file ) : MEGV_ART_VERSION;
}

/**
 * Tell administrators that WooCommerce is needed.
 *
 * @return void
 */
function missing_woocommerce_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html__( 'MEG Product Articles for WooCommerce needs WooCommerce to be installed and active.', 'meg-product-articles' )
	);
}
