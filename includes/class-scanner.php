<?php
/**
 * "Scan existing posts": links the products that older posts already show, in small requests.
 *
 * @package Megventure\Woo\ProductArticles
 */

namespace Megventure\Woo\ProductArticles;

defined( 'ABSPATH' ) || exit;

/**
 * Batched scan with progress.
 */
class Scanner {

	const BATCH   = 25;
	const SECONDS = 8;

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'woocommerce_admin_field_megv_art_scan', array( $this, 'field' ) );
		add_action( 'wp_ajax_megv_art_scan', array( $this, 'ajax' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * Script of the settings section.
	 *
	 * @return void
	 */
	public function assets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides whether to load a script.
		$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
		if ( Settings::SECTION !== $section || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		wp_enqueue_script( 'megv-art-scan', MEGV_ART_URL . 'assets/js/scan.js', array( 'jquery' ), asset_version( 'assets/js/scan.js' ), true );
		wp_localize_script(
			'megv-art-scan',
			'megvArtScan',
			array(
				'url'     => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'megv_art_scan' ),
				/* translators: 1: posts checked, 2: all posts. */
				'running' => __( 'Checking posts: %1$s of %2$s', 'meg-product-articles' ),
				/* translators: 1: posts checked, 2: posts with linked products. */
				'done'    => __( 'Finished. Posts checked: %1$s. Posts with linked products: %2$s.', 'meg-product-articles' ),
				'failed'  => __( 'The scan stopped. Press the button to continue.', 'meg-product-articles' ),
			)
		);
	}

	/**
	 * The button and its progress bar.
	 *
	 * @return void
	 */
	public function field() {
		echo '<tr><th scope="row">' . esc_html__( 'Existing posts', 'meg-product-articles' ) . '</th><td>';
		echo '<button type="button" class="button" id="megv-art-scan">' . esc_html__( 'Scan existing posts', 'meg-product-articles' ) . '</button> ';
		echo '<progress id="megv-art-scan-bar" max="100" value="0" hidden></progress>';
		echo '<p id="megv-art-scan-status" role="status"></p>';
		echo '<p class="description">' . esc_html__( 'Links the products that posts written earlier already show with WooCommerce blocks or shortcodes. Products you picked by hand are kept. You can run it again at any time.', 'meg-product-articles' ) . '</p>';
		echo '</td></tr>';
	}

	/**
	 * Check the next batch of posts.
	 *
	 * @return void
	 */
	public function ajax() {
		check_ajax_referer( 'megv_art_scan', 'nonce' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( null, 403 );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Rules::cursor() accepts digits only.
		$after = Rules::cursor( isset( $_POST['after'] ) ? wp_unslash( $_POST['after'] ) : 0 );
		if ( null === $after ) {
			wp_send_json_error( null, 400 );
		}
		wp_send_json_success( self::batch( $after ) );
	}

	/**
	 * Check posts with an id above the given one.
	 *
	 * @param int $after Last checked id.
	 * @return array{after: int, checked: int, linked: int, total: int, done: bool}
	 */
	public static function batch( $after ) {
		global $wpdb;
		// A cursor keeps each request short however many posts there are.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status IN ('publish','future','draft','pending','private')" );
		$ids   = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status IN ('publish','future','draft','pending','private') AND ID > %d ORDER BY ID LIMIT %d", $after, self::BATCH ) ) );
		// phpcs:enable
		$checked = 0;
		$linked  = 0;
		$start   = microtime( true );
		if ( $ids ) {
			_prime_post_caches( $ids, false, true );
		}
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( $post ) {
				Links::sync( $post );
				$linked += Links::products( $id ) ? 1 : 0;
			}
			++$checked;
			$after = $id;
			if ( microtime( true ) - $start > self::SECONDS ) {
				break;
			}
		}
		if ( $checked ) {
			Links::flush();
		}

		return array(
			'after'   => (int) $after,
			'checked' => $checked,
			'linked'  => $linked,
			'total'   => $total,
			'done'    => count( $ids ) < self::BATCH && count( $ids ) === $checked,
		);
	}
}
