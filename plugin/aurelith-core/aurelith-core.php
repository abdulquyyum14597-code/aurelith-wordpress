<?php
/**
 * Plugin Name: Aurelith Core
 * Description: Surfaces catalog, sample basket, compare, room preview and style finder for the Aurelith theme.
 * Version: 1.0.0
 * Requires at least: 6.6
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 * Text Domain: aurelith
 */

defined( 'ABSPATH' ) || exit;

define( 'AURELITH_DIR', __DIR__ );
define( 'AURELITH_URL', plugin_dir_url( __FILE__ ) );

require AURELITH_DIR . '/inc/data.php';
require AURELITH_DIR . '/inc/rest.php';
require AURELITH_DIR . '/inc/icons.php';
require AURELITH_DIR . '/inc/blocks.php';
require AURELITH_DIR . '/inc/seed.php';

register_activation_hook( __FILE__, function () {
	aurelith_register_types();
	flush_rewrite_rules();
} );

// Real 404s: never bounce an unknown path to the home page (Playground's SQLite resolves unknown slugs to the front page).
add_filter( 'do_redirect_guess_404_permalink', '__return_false' );
add_filter( 'redirect_canonical', function ( $to, $from ) {
	$path = trim( (string) wp_parse_url( $from, PHP_URL_PATH ), '/' );
	$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
	if ( $to && untrailingslashit( $to ) === untrailingslashit( home_url() ) && $path !== $home ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		return false;
	}
	return $to;
}, 10, 2 );
