<?php
/**
 * Aurelith theme setup. Data and interactive blocks live in the aurelith-core plugin.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'style.css' );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'aurelith', get_stylesheet_uri(), [], wp_get_theme()->get( 'Version' ) );
} );

// Apply the saved light/dark choice before first paint, so there is no flash.
add_action( 'wp_head', function () {
	echo "<script>try{var t=localStorage.getItem('aurelith:theme');if(t)document.documentElement.dataset.theme=t}catch(e){}</script>\n";
}, 1 );

add_action( 'wp_head', function () {
	echo '<link rel="preload" href="' . esc_url( get_theme_file_uri( 'assets/fonts/schibsted-grotesk-latin-wght-normal.woff2' ) ) . "\" as=\"font\" type=\"font/woff2\" crossorigin>\n";
	echo '<meta name="theme-color" content="#eeeeeb">' . "\n";
	$desc = is_singular() && has_excerpt() ? get_the_excerpt() : ( is_tax() ? term_description() : '' );
	echo '<meta name="description" content="' . esc_attr( wp_strip_all_tags( $desc ?: get_bloginfo( 'description' ) ) ) . '">' . "\n";
}, 2 );

// Templates use root-relative links ("/surfaces/"); make them work when WP lives in a sub-path (e.g. Playground).
add_filter( 'render_block', function ( $html ) {
	static $base = null;
	$base ??= untrailingslashit( home_url() );
	return str_contains( $html, '="/' ) ? preg_replace( '#(href|src)="/(?!/)#', '$1="' . $base . '/', $html ) : $html;
} );

add_action( 'init', function () {
	register_block_pattern_category( 'aurelith', [ 'label' => __( 'Aurelith', 'aurelith' ) ] );
} );

// Without the companion plugin the templates would print raw block comments; say so in admin.
add_action( 'admin_notices', function () {
	if ( ! function_exists( 'aurelith_surfaces' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Aurelith works best with the Aurelith Core plugin active.', 'aurelith' ) . '</p></div>';
	}
} );
