<?php
/**
 * Editor script dependencies.
 *
 * @package Megventure\Woo\ProductArticles
 */

// phpcs:disable WordPress.Files.FileName -- register_block_type() needs this name.

defined( 'ABSPATH' ) || exit;

return array(
	'dependencies' => array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components' ),
	'version'      => MEGV_ART_VERSION . '.' . filemtime( __DIR__ . '/editor.js' ),
);
