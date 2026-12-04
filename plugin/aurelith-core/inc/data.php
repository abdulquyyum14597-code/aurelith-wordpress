<?php
/**
 * Content model: the `surface` type, its taxonomies and meta, and one read helper.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'aurelith_register_types' );

function aurelith_register_types() {
	register_post_type( 'surface', [
		'label'        => __( 'Surfaces', 'aurelith' ),
		'labels'       => [ 'singular_name' => __( 'Surface', 'aurelith' ), 'add_new_item' => __( 'Add surface', 'aurelith' ) ],
		'public'       => true,
		'has_archive'  => 'surfaces',
		'rewrite'      => [ 'slug' => 'surfaces' ],
		'menu_icon'    => 'dashicons-grid-view',
		'show_in_rest' => true,
		'supports'     => [ 'title', 'editor', 'excerpt', 'custom-fields' ],
	] );

	$tax = [
		'collection' => [ __( 'Collections', 'aurelith' ), 'collections' ],
		'colour'     => [ __( 'Colour families', 'aurelith' ), 'colour' ],
		'pattern'    => [ __( 'Patterns', 'aurelith' ), 'pattern' ],
	];
	foreach ( $tax as $slug => [ $label, $rewrite ] ) {
		register_taxonomy( $slug, 'surface', [
			'label'             => $label,
			'public'            => true,
			'hierarchical'      => false,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => [ 'slug' => $rewrite ],
		] );
	}
	register_term_meta( 'collection', 'image', [ 'type' => 'string', 'single' => true, 'show_in_rest' => true ] );

	$meta = [
		'code'      => 'string',  // A-104
		'material'  => 'string',  // Quartz | Porcelain
		'finishes'  => 'string',  // comma list
		'thickness' => 'string',  // comma list
		'slab'      => 'string',  // 3200 x 1600 mm
		'tier'      => 'integer', // 1-4 price band, shown openly
		'texture'   => 'string',  // image file in the theme
		'room'      => 'string',  // lifestyle image file in the theme
	];
	foreach ( $meta as $key => $type ) {
		register_post_meta( 'surface', $key, [
			'type'              => $type,
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'integer' === $type ? 'absint' : 'sanitize_text_field',
			'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
		] );
	}

	// Leads from the sample, contact and newsletter forms. Private, visible in wp-admin only.
	register_post_type( 'lead', [
		'label'           => __( 'Leads', 'aurelith' ),
		'public'          => false,
		'show_ui'         => true,
		'menu_icon'       => 'dashicons-email-alt',
		'supports'        => [ 'title', 'editor', 'custom-fields' ],
		'capability_type' => 'post',
		'capabilities'    => [ 'create_posts' => 'do_not_allow' ],
		'map_meta_cap'    => true,
	] );
}

/** URL of an image shipped in the theme. */
function aurelith_img( $file ) {
	return $file ? get_theme_file_uri( 'assets/img/' . $file ) : '';
}

/** srcset for a theme photo that has an 800w "-md" sibling (see tools/optimize.mjs). */
function aurelith_srcset( $file ) {
	return esc_attr( aurelith_img( str_replace( '.webp', '-md.webp', $file ) ) . ' 800w, ' . aurelith_img( $file ) . ' 1600w' );
}

/**
 * Every surface as a plain array, keyed by post ID. Feeds the server render and the client store.
 * shortcut: loads all surfaces in one query, fine to a few hundred; paginate the catalog past that.
 */
function aurelith_surfaces() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$cache = [];
	$posts = get_posts( [ 'post_type' => 'surface', 'numberposts' => -1, 'orderby' => 'meta_value', 'meta_key' => 'code', 'order' => 'ASC' ] );
	foreach ( $posts as $p ) {
		$terms = fn( $t ) => wp_list_pluck( get_the_terms( $p, $t ) ?: [], 'name', 'slug' );
		$m     = fn( $k ) => get_post_meta( $p->ID, $k, true );
		$cache[ $p->ID ] = [
			'id'         => $p->ID,
			'name'       => get_the_title( $p ),
			'url'        => get_permalink( $p ),
			'code'       => $m( 'code' ),
			'material'   => $m( 'material' ),
			'finishes'   => array_values( array_filter( array_map( 'trim', explode( ',', $m( 'finishes' ) ) ) ) ),
			'thickness'  => array_values( array_filter( array_map( 'trim', explode( ',', $m( 'thickness' ) ) ) ) ),
			'slab'       => $m( 'slab' ),
			'tier'       => (int) $m( 'tier' ),
			'img'        => aurelith_img( $m( 'texture' ) ),
			'thumb'      => aurelith_img( str_replace( '.webp', '-sm.webp', $m( 'texture' ) ) ),
			'room'       => aurelith_img( $m( 'room' ) ),
			'excerpt'    => get_the_excerpt( $p ),
			'collection' => $terms( 'collection' ),
			'colour'     => $terms( 'colour' ),
			'pattern'    => $terms( 'pattern' ),
		];
	}
	return $cache;
}

/** One surface by ID, or null. */
function aurelith_surface( $id ) {
	return aurelith_surfaces()[ $id ] ?? null;
}
