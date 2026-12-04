<?php
/**
 * POST /wp-json/aurelith/v1/lead — sample requests, contact messages, newsletter sign-ups.
 * Public endpoint: everything is validated here, stored as a private `lead` post, never echoed back.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', function () {
	register_rest_route( 'aurelith/v1', '/lead', [
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'aurelith_save_lead',
		'args'                => [
			'kind'    => [ 'required' => true, 'enum' => [ 'samples', 'contact', 'newsletter' ] ],
			'name'    => [ 'type' => 'string', 'default' => '', 'maxLength' => 120 ],
			'email'   => [ 'required' => true, 'type' => 'string', 'format' => 'email', 'maxLength' => 190 ],
			'zip'     => [ 'type' => 'string', 'default' => '', 'maxLength' => 12 ],
			'role'    => [ 'type' => 'string', 'default' => '', 'maxLength' => 40 ],
			'message' => [ 'type' => 'string', 'default' => '', 'maxLength' => 4000 ],
			'samples' => [ 'type' => 'array', 'default' => [], 'items' => [ 'type' => 'integer' ], 'maxItems' => 4 ],
			'website' => [ 'type' => 'string', 'default' => '' ], // honeypot
		],
	] );
} );

function aurelith_save_lead( WP_REST_Request $r ) {
	// Bots fill the hidden field; pretend success so they move on.
	if ( '' !== $r['website'] ) {
		return [ 'ok' => true ];
	}

	// Simple per-IP throttle: 10 submissions per 10 minutes.
	$ip_key = 'aurelith_rl_' . md5( $_SERVER['REMOTE_ADDR'] ?? '' );
	$hits   = (int) get_transient( $ip_key );
	if ( $hits >= 10 ) {
		return new WP_Error( 'rate_limited', __( 'Too many requests. Try again in a few minutes.', 'aurelith' ), [ 'status' => 429 ] );
	}
	set_transient( $ip_key, $hits + 1, 10 * MINUTE_IN_SECONDS );

	$kind    = $r['kind'];
	$samples = array_values( array_filter( array_unique( array_map( 'absint', $r['samples'] ) ), 'aurelith_surface' ) );

	if ( 'samples' === $kind && ( ! $samples || ! trim( $r['name'] ) ) ) {
		return new WP_Error( 'invalid', __( 'Add at least one sample and your name.', 'aurelith' ), [ 'status' => 400 ] );
	}
	if ( 'contact' === $kind && ! trim( $r['message'] ) ) {
		return new WP_Error( 'invalid', __( 'Write a message so we know how to help.', 'aurelith' ), [ 'status' => 400 ] );
	}

	$names = array_map( fn( $id ) => aurelith_surface( $id )['code'] . ' ' . aurelith_surface( $id )['name'], $samples );
	$id    = wp_insert_post( [
		'post_type'    => 'lead',
		'post_status'  => 'private',
		'post_title'   => sprintf( '%s: %s', ucfirst( $kind ), sanitize_email( $r['email'] ) ),
		'post_content' => sanitize_textarea_field( $r['message'] ) . ( $names ? "\n\nSamples: " . implode( ', ', $names ) : '' ),
		'meta_input'   => [
			'kind'  => $kind,
			'name'  => sanitize_text_field( $r['name'] ),
			'email' => sanitize_email( $r['email'] ),
			'zip'   => sanitize_text_field( $r['zip'] ),
			'role'  => sanitize_text_field( $r['role'] ),
		],
	], true );

	if ( is_wp_error( $id ) ) {
		return new WP_Error( 'save_failed', __( 'We could not save that. Please try again.', 'aurelith' ), [ 'status' => 500 ] );
	}
	return [ 'ok' => true ];
}
