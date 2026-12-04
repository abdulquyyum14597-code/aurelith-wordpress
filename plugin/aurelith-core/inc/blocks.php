<?php
/**
 * Dynamic blocks. Server-rendered HTML + Interactivity API directives, one shared client store ("aurelith").
 * No build step: blocks register in PHP, the editor previews them with ServerSideRender (assets/editor.js).
 */

defined( 'ABSPATH' ) || exit;

const AURELITH_BLOCKS = [
	'header-tools' => [ 'title' => 'Header tools', 'attrs' => [] ],
	'global-ui'    => [ 'title' => 'Sample drawer & compare', 'attrs' => [] ],
	'hero'         => [ 'title' => 'Home hero', 'attrs' => [] ],
	'chips'        => [ 'title' => 'Surface chips', 'attrs' => [ 'collection' => '', 'colour' => '', 'limit' => 8, 'layout' => 'row', 'similar' => false ] ],
	'catalog'      => [ 'title' => 'Surface catalog', 'attrs' => [] ],
	'surface'      => [ 'title' => 'Surface detail', 'attrs' => [] ],
	'room'         => [ 'title' => 'Room preview', 'attrs' => [] ],
	'quiz'         => [ 'title' => 'Style finder', 'attrs' => [] ],
	'dealers'      => [ 'title' => 'Where to buy', 'attrs' => [] ],
	'form'         => [ 'title' => 'Form', 'attrs' => [ 'kind' => 'contact' ] ],
	'collections'  => [ 'title' => 'Collections grid', 'attrs' => [] ],
];

add_action( 'init', function () {
	wp_register_script_module( 'aurelith-view', AURELITH_URL . 'assets/view.js', [ '@wordpress/interactivity' ], '1.0.0' );
	wp_register_script( 'aurelith-editor', AURELITH_URL . 'assets/editor.js', [ 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor' ], '1.0.0', true );

	$defs = [];
	foreach ( AURELITH_BLOCKS as $slug => $b ) {
		$attributes = [];
		foreach ( $b['attrs'] as $k => $default ) {
			$attributes[ $k ] = [ 'type' => is_bool( $default ) ? 'boolean' : ( is_int( $default ) ? 'number' : 'string' ), 'default' => $default ];
		}
		$defs[ "aurelith/$slug" ] = [ 'title' => $b['title'], 'attributes' => $attributes ];
		register_block_type( "aurelith/$slug", [
			'api_version'           => 3,
			'title'                 => $b['title'],
			'category'              => 'widgets',
			'attributes'            => $attributes,
			'supports'              => [ 'interactivity' => true, 'align' => [ 'wide', 'full' ] ],
			'editor_script_handles' => [ 'aurelith-editor' ],
			'render_callback'       => function ( $attrs ) use ( $slug ) {
				aurelith_boot_store();
				return call_user_func( 'aurelith_render_' . str_replace( '-', '_', $slug ), $attrs );
			},
		] );
	}
	wp_add_inline_script( 'aurelith-editor', 'window.aurelithBlocks=' . wp_json_encode( $defs ) . ';', 'before' );
} );

/** Initial client state, sent once per page. */
function aurelith_boot_store() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	wp_enqueue_script_module( 'aurelith-view' );

	$slim = array_map( fn( $s ) => array_intersect_key( $s, array_flip( [ 'id', 'name', 'url', 'code', 'material', 'finishes', 'thickness', 'slab', 'tier', 'img', 'thumb', 'room', 'collection', 'colour', 'pattern' ] ) ), aurelith_surfaces() );
	$get  = fn( $k ) => sanitize_key( $_GET[ $k ] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only filter preset
	wp_interactivity_state( 'aurelith', [
		'surfaces' => (object) $slim,
		'samples'  => [],
		'compare'  => [],
		'filter'   => [ 'collection' => $get( 'collection' ), 'colour' => $get( 'colour' ), 'pattern' => $get( 'pattern' ), 'material' => $get( 'material' ) ],
		'drawer'   => false,
		'cmpOpen'  => false,
		'room'     => '',
		'quiz'     => [ 'step' => 0, 'tone' => '', 'pattern' => '', 'budget' => 0 ],
		'endpoint' => esc_url_raw( rest_url( 'aurelith/v1/lead' ) ),
		'maxSamples' => 4,
		'maxCompare' => 3,
	] );
}

function aurelith_ctx( $data ) {
	return wp_interactivity_data_wp_context( $data );
}

function aurelith_tier( $n ) {
	$n = max( 1, min( 4, (int) $n ) );
	/* translators: %d: price band 1-4 */
	return '<span class="tier" title="' . esc_attr( sprintf( __( 'Price band %d of 4', 'aurelith' ), $n ) ) . '"><span class="screen-reader-text">' . esc_html( sprintf( __( 'Price band %d of 4', 'aurelith' ), $n ) ) . '</span><span aria-hidden="true">' . str_repeat( '$', $n ) . '<i>' . str_repeat( '$', 4 - $n ) . '</i></span></span>';
}

/** The sample chip: every surface everywhere is shown as one of these. */
function aurelith_chip( $s, $lazy = true ) {
	$coll = implode( ', ', $s['collection'] );
	ob_start(); ?>
	<article class="chip" <?php echo aurelith_ctx( [ 'id' => $s['id'] ] ); ?> data-wp-bind--hidden="state.isHidden" data-wp-class--is-picked="state.inSamples">
		<div class="chip__face">
			<img src="<?php echo esc_url( $s['thumb'] ); ?>" alt="" width="480" height="640" <?php echo $lazy ? 'loading="lazy" decoding="async"' : 'fetchpriority="high"'; ?>>
			<span class="chip__hole" aria-hidden="true"></span>
			<span class="chip__stamp" aria-hidden="true"><?php echo esc_html( $s['code'] ); ?></span>
		</div>
		<h3 class="chip__name"><a href="<?php echo esc_url( $s['url'] ); ?>"><?php echo esc_html( $s['name'] ); ?></a></h3>
		<div class="chip__meta"><span><?php echo esc_html( $s['code'] . ', ' . $s['material'] . ( $coll ? ', ' . $coll : '' ) ); ?></span><?php echo aurelith_tier( $s['tier'] ); ?></div>
		<div class="chip__actions">
			<button type="button" aria-pressed="false" data-wp-on--click="actions.toggleSample" data-wp-bind--aria-pressed="state.inSamples"><?php esc_html_e( 'Sample', 'aurelith' ); ?><span class="screen-reader-text"> <?php echo esc_html( $s['name'] ); ?></span></button>
			<button type="button" aria-pressed="false" data-wp-on--click="actions.toggleCompare" data-wp-bind--aria-pressed="state.inCompare"><?php esc_html_e( 'Compare', 'aurelith' ); ?><span class="screen-reader-text"> <?php echo esc_html( $s['name'] ); ?></span></button>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

function aurelith_render_header_tools() {
	ob_start(); ?>
	<div class="tools" data-wp-interactive="aurelith" data-wp-init="callbacks.restore">
		<a class="icon-btn" href="<?php echo esc_url( home_url( '/?s=' ) ); ?>"><?php echo aurelith_icon( 'search' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Search', 'aurelith' ); ?></span></a>
		<button class="icon-btn" type="button" data-wp-on--click="actions.toggleTheme"><?php echo aurelith_icon( 'moon' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Switch light or dark', 'aurelith' ); ?></span></button>
		<button class="icon-btn" type="button" aria-controls="sample-drawer" data-wp-on--click="actions.openDrawer" data-wp-bind--aria-expanded="state.drawer"><?php echo aurelith_icon( 'layers' ); ?><span class="label"><?php esc_html_e( 'Samples', 'aurelith' ); ?></span><span class="count" data-wp-text="state.sampleCount">0</span></button>
	</div>
	<?php
	return ob_get_clean();
}

function aurelith_render_global_ui() {
	ob_start(); ?>
	<div data-wp-interactive="aurelith">
		<div class="scrim" hidden data-wp-bind--hidden="state.noOverlay" data-wp-on--click="actions.closeAll"></div>

		<aside id="sample-drawer" class="drawer" role="dialog" aria-modal="true" aria-labelledby="drawer-title" data-wp-class--is-open="state.drawer" data-wp-on-document--keydown="actions.onKey">
			<div class="drawer__head">
				<h2 id="drawer-title"><?php esc_html_e( 'Your samples', 'aurelith' ); ?></h2>
				<button class="icon-btn" type="button" data-wp-on--click="actions.closeAll"><?php echo aurelith_icon( 'x' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Close', 'aurelith' ); ?></span></button>
			</div>
			<div class="drawer__body">
				<div class="slots" aria-hidden="true">
					<?php for ( $i = 0; $i < 4; $i++ ) : ?><span <?php echo aurelith_ctx( [ 'slot' => $i ] ); ?> data-wp-class--on="state.slotOn"></span><?php endfor; ?>
				</div>
				<p class="muted" data-wp-text="state.slotText"><?php esc_html_e( 'Pick up to four. They ship free, cut at 10 x 10 cm.', 'aurelith' ); ?></p>
				<template data-wp-each="state.sampleItems" data-wp-each-key="context.item.id">
					<div class="mini">
						<img data-wp-bind--src="context.item.thumb" alt="">
						<div><b data-wp-text="context.item.name"></b><span class="muted num" data-wp-text="context.item.code"></span></div>
						<button class="icon-btn" type="button" data-wp-on--click="actions.removeSample"><?php echo aurelith_icon( 'x' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'aurelith' ); ?></span></button>
					</div>
				</template>
			</div>
			<div class="drawer__foot">
				<a class="btn" style="width:100%" href="<?php echo esc_url( home_url( '/samples/' ) ); ?>" data-wp-bind--hidden="state.noSamples"><?php esc_html_e( 'Request these samples', 'aurelith' ); ?></a>
				<a class="btn btn--ghost" style="width:100%" href="<?php echo esc_url( home_url( '/surfaces/' ) ); ?>" data-wp-bind--hidden="state.hasSamples"><?php esc_html_e( 'Browse surfaces', 'aurelith' ); ?></a>
			</div>
		</aside>

		<div class="compare-bar" hidden data-wp-bind--hidden="state.noCompare" role="region" aria-label="<?php esc_attr_e( 'Compare', 'aurelith' ); ?>">
			<span data-wp-text="state.compareText"></span>
			<button class="btn" type="button" data-wp-on--click="actions.openCompare"><?php esc_html_e( 'Compare now', 'aurelith' ); ?></button>
			<button class="icon-btn" style="color:inherit" type="button" data-wp-on--click="actions.clearCompare"><?php echo aurelith_icon( 'x' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Clear compare', 'aurelith' ); ?></span></button>
		</div>

		<div class="cmp-modal" hidden data-wp-bind--hidden="state.cmpClosed" role="dialog" aria-modal="true" aria-labelledby="cmp-title">
			<div class="cmp-modal__box">
				<div class="drawer__head" style="padding:0 0 1rem">
					<h2 id="cmp-title"><?php esc_html_e( 'Side by side', 'aurelith' ); ?></h2>
					<button class="icon-btn" type="button" data-wp-on--click="actions.closeAll"><?php echo aurelith_icon( 'x' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Close', 'aurelith' ); ?></span></button>
				</div>
				<div class="cmp-cols">
					<template data-wp-each="state.compareItems" data-wp-each-key="context.item.id">
						<div>
							<img data-wp-bind--src="context.item.thumb" alt="" style="width:100%;aspect-ratio:3/4;object-fit:cover;border-radius:2px">
							<h3 style="margin:.75rem 0 .25rem;font-size:1.1rem"><a data-wp-bind--href="context.item.url" data-wp-text="context.item.name"></a></h3>
							<table class="spec">
								<tr><th><?php esc_html_e( 'Code', 'aurelith' ); ?></th><td data-wp-text="context.item.code"></td></tr>
								<tr><th><?php esc_html_e( 'Material', 'aurelith' ); ?></th><td data-wp-text="context.item.material"></td></tr>
								<tr><th><?php esc_html_e( 'Finishes', 'aurelith' ); ?></th><td data-wp-text="context.item.finishText"></td></tr>
								<tr><th><?php esc_html_e( 'Thickness', 'aurelith' ); ?></th><td data-wp-text="context.item.thickText"></td></tr>
								<tr><th><?php esc_html_e( 'Slab', 'aurelith' ); ?></th><td data-wp-text="context.item.slab"></td></tr>
								<tr><th><?php esc_html_e( 'Price band', 'aurelith' ); ?></th><td data-wp-text="context.item.tierText"></td></tr>
							</table>
						</div>
					</template>
				</div>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

function aurelith_featured() {
	foreach ( aurelith_surfaces() as $s ) {
		if ( 'A-104' === $s['code'] ) {
			return $s;
		}
	}
	$all = aurelith_surfaces();
	return reset( $all ) ?: null;
}

function aurelith_render_hero() {
	$s = aurelith_featured();
	ob_start(); ?>
	<section class="hero alignfull" data-wp-interactive="aurelith">
		<img src="<?php echo esc_url( aurelith_img( 'kitchen-1.webp' ) ); ?>" srcset="<?php echo aurelith_srcset( 'kitchen-1.webp' ); ?>" sizes="100vw" alt="<?php esc_attr_e( 'Open kitchen with a waterfall island in white veined quartz', 'aurelith' ); ?>" fetchpriority="high" width="1800" height="1200">
		<div class="hero__inner">
			<div>
				<h1><?php esc_html_e( 'Stone you can live on.', 'aurelith' ); ?></h1>
				<p><?php esc_html_e( 'Quartz and porcelain surfaces for kitchens that get used. Hold four samples in your hand before you choose.', 'aurelith' ); ?></p>
				<div class="ctas">
					<a class="btn" href="<?php echo esc_url( home_url( '/surfaces/' ) ); ?>"><?php esc_html_e( 'Browse surfaces', 'aurelith' ); ?></a>
					<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/style-finder/' ) ); ?>"><?php esc_html_e( 'Take the style finder', 'aurelith' ); ?></a>
				</div>
			</div>
			<?php echo $s ? aurelith_chip( $s, false ) : ''; ?>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

function aurelith_render_chips( $a ) {
	$list = aurelith_surfaces();
	if ( ! $a['collection'] && is_tax( 'collection' ) ) {
		$a['collection'] = get_queried_object()->slug;
	}
	if ( $a['similar'] && is_singular( 'surface' ) ) {
		$me   = aurelith_surface( get_the_ID() );
		$list = array_filter( $list, fn( $s ) => $s['id'] !== $me['id'] && array_intersect_key( $s['colour'], $me['colour'] ) );
	}
	foreach ( [ 'collection', 'colour' ] as $tax ) {
		if ( $a[ $tax ] ) {
			$list = array_filter( $list, fn( $s ) => isset( $s[ $tax ][ $a[ $tax ] ] ) );
		}
	}
	$list = array_slice( $list, 0, max( 1, (int) $a['limit'] ) );
	if ( ! $list ) {
		return '';
	}
	$html = '<div class="chips ' . ( 'row' === $a['layout'] ? 'chips--row' : '' ) . '" data-wp-interactive="aurelith">';
	foreach ( $list as $s ) {
		$html .= aurelith_chip( $s );
	}
	return $html . '</div>';
}

function aurelith_render_catalog() {
	$all    = aurelith_surfaces();
	$facets = [
		'colour'     => __( 'Colour', 'aurelith' ),
		'pattern'    => __( 'Pattern', 'aurelith' ),
		'collection' => __( 'Collection', 'aurelith' ),
	];
	ob_start(); ?>
	<div class="catalog alignwide" data-wp-interactive="aurelith">
		<div class="filters" role="group" aria-label="<?php esc_attr_e( 'Filter surfaces', 'aurelith' ); ?>">
			<?php foreach ( $facets as $tax => $label ) : ?>
				<fieldset>
					<legend><?php echo esc_html( $label ); ?></legend>
					<div class="pills">
						<button class="pill" type="button" aria-pressed="true" <?php echo aurelith_ctx( [ 'facet' => $tax, 'value' => '' ] ); ?> data-wp-on--click="actions.setFilter" data-wp-bind--aria-pressed="state.pillOn"><?php esc_html_e( 'All', 'aurelith' ); ?></button>
						<?php foreach ( get_terms( [ 'taxonomy' => $tax, 'hide_empty' => true ] ) as $t ) : ?>
							<button class="pill" type="button" aria-pressed="false" <?php echo aurelith_ctx( [ 'facet' => $tax, 'value' => $t->slug ] ); ?> data-wp-on--click="actions.setFilter" data-wp-bind--aria-pressed="state.pillOn"><?php echo esc_html( $t->name ); ?></button>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endforeach; ?>
			<fieldset>
				<legend><?php esc_html_e( 'Material', 'aurelith' ); ?></legend>
				<div class="pills">
					<?php foreach ( [ '' => __( 'All', 'aurelith' ), 'quartz' => 'Quartz', 'porcelain' => 'Porcelain' ] as $v => $l ) : ?>
						<button class="pill" type="button" aria-pressed="<?php echo $v ? 'false' : 'true'; ?>" <?php echo aurelith_ctx( [ 'facet' => 'material', 'value' => $v ] ); ?> data-wp-on--click="actions.setFilter" data-wp-bind--aria-pressed="state.pillOn"><?php echo esc_html( $l ); ?></button>
					<?php endforeach; ?>
				</div>
			</fieldset>
		</div>
		<div>
			<div class="catalog__bar">
				<span aria-live="polite"><span class="num" data-wp-text="state.visibleCount"><?php echo count( $all ); ?></span> <?php esc_html_e( 'surfaces', 'aurelith' ); ?></span>
				<button class="pill" type="button" data-wp-on--click="actions.clearFilters"><?php esc_html_e( 'Clear filters', 'aurelith' ); ?></button>
			</div>
			<div class="chips">
				<?php foreach ( $all as $s ) { echo aurelith_chip( $s ); } ?>
			</div>
			<p class="empty muted" hidden data-wp-bind--hidden="state.hasVisible"><?php esc_html_e( 'Nothing matches all of those. Clear a filter to see more.', 'aurelith' ); ?></p>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

function aurelith_edges_svg() {
	$edges = [
		__( 'Eased', 'aurelith' )       => 'M10 20h140v40H10z',
		__( 'Pencil round', 'aurelith' ) => 'M10 20h132a8 8 0 0 1 8 8v24a8 8 0 0 1-8 8H10z',
		__( 'Half bullnose', 'aurelith' ) => 'M10 20h120a20 20 0 0 1 20 20v20H10z',
		__( 'Full bullnose', 'aurelith' ) => 'M10 20h120a20 20 0 0 1 0 40H10z',
		__( 'Bevel', 'aurelith' )        => 'M10 20h128l12 12v28H10z',
		__( 'Mitred apron', 'aurelith' ) => 'M10 20h140v56h-12V32H10z',
	];
	$out = '<div class="edges">';
	foreach ( $edges as $name => $d ) {
		$out .= '<figure><svg viewBox="0 0 160 80" aria-hidden="true"><path d="' . $d . '" fill="none" stroke="currentColor" stroke-width="1.5"/></svg><figcaption>' . esc_html( $name ) . '</figcaption></figure>';
	}
	return $out . '</div>';
}

function aurelith_render_surface() {
	$s = aurelith_surface( get_the_ID() );
	if ( ! $s ) {
		return '';
	}
	$coll  = get_the_terms( $s['id'], 'collection' );
	$coll  = $coll ? $coll[0] : null;
	$gal   = array_filter( [ $s['img'], $s['room'], aurelith_img( 'kitchen-' . ( ( $s['id'] % 7 ) + 2 ) . '.webp' ) ] );
	$tabs  = [
		'specs' => __( 'Specifications', 'aurelith' ),
		'edges' => __( 'Edge profiles', 'aurelith' ),
		'care'  => __( 'Care', 'aurelith' ),
		'room'  => __( 'See it in a kitchen', 'aurelith' ),
	];
	ob_start(); ?>
	<div class="alignwide" data-wp-interactive="aurelith" <?php echo aurelith_ctx( [ 'id' => $s['id'], 'tab' => 'specs', 'finish' => $s['finishes'][0] ?? '', 'thick' => $s['thickness'][0] ?? '' ] ); ?>>
		<div class="pdp">
			<div class="pdp__gallery">
				<?php foreach ( array_values( $gal ) as $i => $src ) : ?>
					<figure><img src="<?php echo esc_url( $src ); ?>" alt="<?php echo esc_attr( 0 === $i ? sprintf( __( '%s slab close-up', 'aurelith' ), $s['name'] ) : sprintf( __( '%s in a finished room', 'aurelith' ), $s['name'] ) ); ?>" <?php echo 0 === $i ? 'fetchpriority="high"' : 'loading="lazy"'; ?> width="900" height="1200"></figure>
				<?php endforeach; ?>
			</div>
			<div class="pdp__info">
				<div>
					<div class="pdp__code"><?php echo esc_html( $s['code'] . ', ' . $s['material'] ); ?><?php if ( $coll ) : ?>, <a href="<?php echo esc_url( get_term_link( $coll ) ); ?>"><?php echo esc_html( $coll->name ); ?></a><?php endif; ?></div>
					<h1><?php echo esc_html( $s['name'] ); ?></h1>
				</div>
				<div class="lede" style="font-size:var(--wp--preset--font-size--md)"><?php echo wp_kses_post( wpautop( get_post_field( 'post_content', $s['id'] ) ) ); ?></div>
				<p style="margin:0"><?php echo aurelith_tier( $s['tier'] ); ?> <span class="muted"><?php esc_html_e( 'Installed price band, compared with the whole range.', 'aurelith' ); ?></span></p>
				<div class="opts">
					<fieldset><legend><?php esc_html_e( 'Finish', 'aurelith' ); ?></legend><div class="pills">
						<?php foreach ( $s['finishes'] as $f ) : ?>
							<button class="pill" type="button" aria-pressed="false" data-wp-context='<?php echo esc_attr( wp_json_encode( [ 'opt' => $f ] ) ); ?>' data-wp-on--click="actions.pickFinish" data-wp-bind--aria-pressed="state.finishOn"><?php echo esc_html( $f ); ?></button>
						<?php endforeach; ?>
					</div></fieldset>
					<fieldset><legend><?php esc_html_e( 'Thickness', 'aurelith' ); ?></legend><div class="pills">
						<?php foreach ( $s['thickness'] as $t ) : ?>
							<button class="pill" type="button" aria-pressed="false" data-wp-context='<?php echo esc_attr( wp_json_encode( [ 'opt' => $t ] ) ); ?>' data-wp-on--click="actions.pickThick" data-wp-bind--aria-pressed="state.thickOn"><?php echo esc_html( $t ); ?></button>
						<?php endforeach; ?>
					</div></fieldset>
				</div>
				<div class="ctas">
					<button class="btn" type="button" data-wp-on--click="actions.toggleSample" data-wp-text="state.sampleLabel"><?php esc_html_e( 'Add a free sample', 'aurelith' ); ?></button>
					<button class="btn btn--ghost" type="button" data-wp-on--click="actions.toggleCompare" data-wp-bind--aria-pressed="state.inCompare"><?php esc_html_e( 'Compare', 'aurelith' ); ?></button>
					<a class="btn btn--ghost" href="<?php echo esc_url( home_url( '/where-to-buy/' ) ); ?>"><?php esc_html_e( 'Where to buy', 'aurelith' ); ?></a>
				</div>
				<ul class="badges">
					<li><?php echo aurelith_icon( 'shield' ); ?><?php esc_html_e( '25-year warranty', 'aurelith' ); ?></li>
					<li><?php echo aurelith_icon( 'droplet' ); ?><?php esc_html_e( 'Non-porous, no sealing', 'aurelith' ); ?></li>
					<li><?php echo aurelith_icon( 'leaf' ); ?><?php esc_html_e( 'Low-silica formula', 'aurelith' ); ?></li>
				</ul>
			</div>
		</div>

		<div class="tabs" style="margin-top:var(--wp--preset--spacing--60)">
			<div role="tablist" aria-label="<?php esc_attr_e( 'Surface details', 'aurelith' ); ?>">
				<?php foreach ( $tabs as $k => $l ) : ?>
					<button role="tab" type="button" id="tab-<?php echo esc_attr( $k ); ?>" aria-controls="panel-<?php echo esc_attr( $k ); ?>" aria-selected="<?php echo 'specs' === $k ? 'true' : 'false'; ?>" data-wp-context='<?php echo esc_attr( wp_json_encode( [ 'key' => $k ] ) ); ?>' data-wp-on--click="actions.pickTab" data-wp-bind--aria-selected="state.tabOn"><?php echo esc_html( $l ); ?></button>
				<?php endforeach; ?>
			</div>
			<div role="tabpanel" id="panel-specs" aria-labelledby="tab-specs" data-wp-context='{"key":"specs"}' data-wp-bind--hidden="state.tabOff">
				<table class="spec" style="max-width:720px">
					<tr><th><?php esc_html_e( 'Code', 'aurelith' ); ?></th><td class="num"><?php echo esc_html( $s['code'] ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Material', 'aurelith' ); ?></th><td><?php echo esc_html( $s['material'] ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Finishes', 'aurelith' ); ?></th><td><?php echo esc_html( implode( ', ', $s['finishes'] ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Thickness', 'aurelith' ); ?></th><td><?php echo esc_html( implode( ', ', $s['thickness'] ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Slab size', 'aurelith' ); ?></th><td class="num"><?php echo esc_html( $s['slab'] ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Colour family', 'aurelith' ); ?></th><td><?php echo esc_html( implode( ', ', $s['colour'] ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Pattern', 'aurelith' ); ?></th><td><?php echo esc_html( implode( ', ', $s['pattern'] ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Uses', 'aurelith' ); ?></th><td><?php echo esc_html( 'Porcelain' === $s['material'] ? __( 'Countertops, walls, floors, outdoor kitchens', 'aurelith' ) : __( 'Countertops, vanities, splashbacks, indoor walls', 'aurelith' ) ); ?></td></tr>
				</table>
			</div>
			<div role="tabpanel" id="panel-edges" aria-labelledby="tab-edges" hidden data-wp-context='{"key":"edges"}' data-wp-bind--hidden="state.tabOff">
				<p class="muted" style="max-width:60ch"><?php esc_html_e( 'Your fabricator cuts the edge on site. These six profiles suit this surface; thicker slabs take the fuller rounds better.', 'aurelith' ); ?></p>
				<?php echo aurelith_edges_svg(); ?>
			</div>
			<div role="tabpanel" id="panel-care" aria-labelledby="tab-care" hidden data-wp-context='{"key":"care"}' data-wp-bind--hidden="state.tabOff">
				<ul style="max-width:64ch">
					<li><?php esc_html_e( 'Wipe daily with warm water and a drop of dish soap. No sealing, ever.', 'aurelith' ); ?></li>
					<li><?php esc_html_e( 'Use a trivet for pans straight off the heat. Sudden heat can mark resin-bound quartz.', 'aurelith' ); ?></li>
					<li><?php esc_html_e( 'Skip bleach, oven cleaner and scouring pads; they dull polished finishes.', 'aurelith' ); ?></li>
					<li><?php esc_html_e( 'Dried-on paint or glue lifts with a plastic scraper.', 'aurelith' ); ?></li>
				</ul>
				<p><a href="<?php echo esc_url( home_url( '/care-and-warranty/' ) ); ?>"><?php esc_html_e( 'Full care guide and warranty', 'aurelith' ); ?></a></p>
			</div>
			<div role="tabpanel" id="panel-room" aria-labelledby="tab-room" hidden data-wp-context='{"key":"room"}' data-wp-bind--hidden="state.tabOff">
				<?php echo aurelith_room_stage( $s['img'], true ); ?>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/** Kitchen photo with the island re-surfaced (clip-path in style.css traces the island in kitchen-4.webp). */
function aurelith_room_stage( $initial, $own_context = false ) {
	$ctx = $own_context ? aurelith_ctx( [ 'bg' => 'url(' . esc_url_raw( $initial ) . ')' ] ) : '';
	return '<div class="room__stage" ' . $ctx . '><img src="' . esc_url( aurelith_img( 'kitchen-4.webp' ) ) . '" srcset="' . aurelith_srcset( 'kitchen-4.webp' ) . '" sizes="(min-width: 1000px) 70vw, 100vw" alt="' . esc_attr__( 'Kitchen island used for the preview', 'aurelith' ) . '" loading="lazy" width="1800" height="1200">'
		. '<div class="room__top" style="background-image:url(' . esc_url( $initial ) . ')" data-wp-style--background-image="context.bg"></div></div>';
}

function aurelith_render_room() {
	$all   = aurelith_surfaces();
	$first = reset( $all );
	ob_start(); ?>
	<div class="room alignwide" data-wp-interactive="aurelith" <?php echo aurelith_ctx( [ 'bg' => 'url(' . esc_url_raw( $first['img'] ?? '' ) . ')', 'room' => $first['id'] ?? 0, 'name' => ( $first['code'] ?? '' ) . ' ' . ( $first['name'] ?? '' ) ] ); ?>>
		<?php echo aurelith_room_stage( $first['img'] ?? '' ); ?>
		<div>
			<h2 style="font-size:var(--wp--preset--font-size--lg);margin-top:0"><?php esc_html_e( 'Pick a surface', 'aurelith' ); ?></h2>
			<p class="muted" data-wp-text="context.name"><?php echo esc_html( $first['name'] ?? '' ); ?></p>
			<div class="room__picker">
				<?php foreach ( $all as $s ) : ?>
					<button type="button" <?php echo aurelith_ctx( [ 'id' => $s['id'] ] ); ?> aria-pressed="<?php echo $s['id'] === ( $first['id'] ?? 0 ) ? 'true' : 'false'; ?>" data-wp-on--click="actions.pickRoom" data-wp-bind--aria-pressed="state.roomOn"><img src="<?php echo esc_url( $s['thumb'] ); ?>" alt="<?php echo esc_attr( $s['name'] ); ?>" loading="lazy" width="480" height="640"></button>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

function aurelith_render_quiz() {
	$steps = [
		[ 'key' => 'tone', 'q' => __( 'What light does the room get?', 'aurelith' ), 'opts' => [
			[ 'white', __( 'Bright all day', 'aurelith' ), __( 'Go deeper or bolder, it can take it.', 'aurelith' ) ],
			[ 'grey', __( 'Soft, north-facing', 'aurelith' ), __( 'Cool greys stay calm in flat light.', 'aurelith' ) ],
			[ 'black', __( 'Mostly lamps', 'aurelith' ), __( 'Dark stone glows under warm light.', 'aurelith' ) ],
			[ 'green', __( 'Garden views', 'aurelith' ), __( 'Bring the outside in.', 'aurelith' ) ],
		] ],
		[ 'key' => 'pattern', 'q' => __( 'How much movement do you want?', 'aurelith' ), 'opts' => [
			[ 'soft', __( 'Barely there', 'aurelith' ), __( 'A quiet backdrop for everything else.', 'aurelith' ) ],
			[ 'veined', __( 'A few long veins', 'aurelith' ), __( 'Classic, reads like marble.', 'aurelith' ) ],
			[ 'bold', __( 'The star of the room', 'aurelith' ), __( 'Big, dramatic, one per home.', 'aurelith' ) ],
			[ 'concrete', __( 'Matte and even', 'aurelith' ), __( 'Industrial, honest, hides crumbs.', 'aurelith' ) ],
		] ],
		[ 'key' => 'budget', 'q' => __( 'Where is the budget?', 'aurelith' ), 'opts' => [
			[ '2', __( 'Keep it sensible', 'aurelith' ), __( 'Price bands $ and $$.', 'aurelith' ) ],
			[ '3', __( 'Room to stretch', 'aurelith' ), __( 'Up to $$$.', 'aurelith' ) ],
			[ '4', __( 'This is the one', 'aurelith' ), __( 'Everything, including $$$$.', 'aurelith' ) ],
		] ],
	];
	ob_start(); ?>
	<div class="quiz" data-wp-interactive="aurelith">
		<div class="progress" aria-hidden="true"><span data-wp-style--width="state.quizProgress" style="width:0%"></span></div>
		<?php foreach ( $steps as $i => $st ) : ?>
			<section class="quiz__step" <?php echo aurelith_ctx( [ 'step' => $i ] ); ?> <?php echo $i ? 'hidden' : ''; ?> data-wp-bind--hidden="state.stepOff">
				<p class="muted num" style="margin-top:1.5rem"><?php echo esc_html( sprintf( __( 'Question %1$d of %2$d', 'aurelith' ), $i + 1, count( $steps ) ) ); ?></p>
				<h2><?php echo esc_html( $st['q'] ); ?></h2>
				<div class="quiz__opts">
					<?php foreach ( $st['opts'] as [ $v, $t, $d ] ) : ?>
						<button class="quiz__opt" type="button" <?php echo aurelith_ctx( [ 'key' => $st['key'], 'value' => $v ] ); ?> data-wp-on--click="actions.answer"><b><?php echo esc_html( $t ); ?></b><span class="muted"><?php echo esc_html( $d ); ?></span></button>
					<?php endforeach; ?>
				</div>
				<?php if ( $i ) : ?><button class="pill" type="button" data-wp-on--click="actions.quizBack"><?php esc_html_e( 'Back', 'aurelith' ); ?></button><?php endif; ?>
			</section>
		<?php endforeach; ?>
		<section class="quiz__step" <?php echo aurelith_ctx( [ 'step' => count( $steps ) ] ); ?> hidden data-wp-bind--hidden="state.stepOff" aria-live="polite">
			<h2 style="margin-top:2rem"><?php esc_html_e( 'Start with these', 'aurelith' ); ?></h2>
			<p class="muted"><?php esc_html_e( 'Ranked by how well they match. Add any of them to your sample basket.', 'aurelith' ); ?></p>
			<div class="chips" style="margin:1.5rem 0">
				<template data-wp-each="state.quizResults" data-wp-each-key="context.item.id">
					<article class="chip">
						<div class="chip__face"><img data-wp-bind--src="context.item.thumb" alt=""><span class="chip__hole" aria-hidden="true"></span><span class="chip__stamp" data-wp-text="context.item.code"></span></div>
						<h3 class="chip__name"><a data-wp-bind--href="context.item.url" data-wp-text="context.item.name"></a></h3>
						<div class="chip__meta"><span data-wp-text="context.item.material"></span><span data-wp-text="context.item.tierText"></span></div>
						<div class="chip__actions"><button type="button" data-wp-on--click="actions.toggleSample" data-wp-bind--aria-pressed="state.inSamples"><?php esc_html_e( 'Sample', 'aurelith' ); ?></button></div>
					</article>
				</template>
			</div>
			<button class="btn btn--ghost" type="button" data-wp-on--click="actions.quizReset"><?php esc_html_e( 'Start again', 'aurelith' ); ?></button>
		</section>
	</div>
	<?php
	return ob_get_clean();
}

function aurelith_dealers() {
	// Fictional dealers for the demo.
	return [
		[ 'Harbor Line Kitchens', 'Showroom', 'CA', '1400 Mission Bay Blvd, San Francisco', '(415) 555-0142' ],
		[ 'Westgrain Surfaces', 'Fabricator', 'CA', '88 Alameda St, Los Angeles', '(213) 555-0177' ],
		[ 'Copperleaf Home', 'Showroom', 'NY', '210 Kent Ave, Brooklyn', '(718) 555-0109' ],
		[ 'Hudson Stoneworks', 'Fabricator', 'NY', '45 River Rd, Yonkers', '(914) 555-0163' ],
		[ 'Lone Mesa Design', 'Showroom', 'TX', '2300 E 6th St, Austin', '(512) 555-0188' ],
		[ 'Gulfside Fabrication', 'Fabricator', 'TX', '900 Navigation Blvd, Houston', '(713) 555-0121' ],
		[ 'Lakefront Interiors', 'Showroom', 'IL', '600 W Fulton Market, Chicago', '(312) 555-0135' ],
		[ 'Cascade Edge Co.', 'Fabricator', 'WA', '3100 Airport Way S, Seattle', '(206) 555-0194' ],
		[ 'Palmetto Kitchen House', 'Showroom', 'FL', '120 NE 40th St, Miami', '(305) 555-0156' ],
	];
}

function aurelith_render_dealers() {
	$d      = aurelith_dealers();
	$states = array_unique( array_column( $d, 2 ) );
	sort( $states );
	ob_start(); ?>
	<div class="alignwide" data-wp-interactive="aurelith" <?php echo aurelith_ctx( [ 'state' => '' ] ); ?>>
		<form class="form" style="max-width:320px;margin-bottom:2rem" onsubmit="return false">
			<label><?php esc_html_e( 'Your state', 'aurelith' ); ?>
				<select data-wp-on--change="actions.pickState">
					<option value=""><?php esc_html_e( 'All states', 'aurelith' ); ?></option>
					<?php foreach ( $states as $st ) : ?><option value="<?php echo esc_attr( $st ); ?>"><?php echo esc_html( $st ); ?></option><?php endforeach; ?>
				</select>
			</label>
		</form>
		<div class="dealers">
			<?php foreach ( $d as [ $name, $kind, $st, $addr, $tel ] ) : ?>
				<article class="dealer" data-wp-context='<?php echo esc_attr( wp_json_encode( [ 'st' => $st ] ) ); ?>' data-wp-bind--hidden="state.dealerOff">
					<span class="kind"><?php echo esc_html( $kind ); ?></span>
					<h3><?php echo esc_html( $name ); ?></h3>
					<p style="margin:0" class="muted"><?php echo esc_html( $addr . ', ' . $st ); ?><br><a href="tel:<?php echo esc_attr( preg_replace( '/\D/', '', $tel ) ); ?>"><?php echo esc_html( $tel ); ?></a></p>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

function aurelith_render_form( $a ) {
	$kind = in_array( $a['kind'], [ 'contact', 'newsletter', 'samples' ], true ) ? $a['kind'] : 'contact';
	$btn  = [ 'contact' => __( 'Send message', 'aurelith' ), 'newsletter' => __( 'Subscribe', 'aurelith' ), 'samples' => __( 'Request samples', 'aurelith' ) ][ $kind ];
	ob_start(); ?>
	<div data-wp-interactive="aurelith" <?php echo aurelith_ctx( [ 'kind' => $kind, 'status' => '', 'msg' => '', 'busy' => false ] ); ?>>
		<?php if ( 'samples' === $kind ) : ?>
			<div class="chips" style="margin-bottom:2rem">
				<template data-wp-each="state.sampleItems" data-wp-each-key="context.item.id">
					<div class="mini"><img data-wp-bind--src="context.item.thumb" alt=""><div><b data-wp-text="context.item.name"></b><span class="muted num" data-wp-text="context.item.code"></span></div><button class="icon-btn" type="button" data-wp-on--click="actions.removeSample"><?php echo aurelith_icon( 'x' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'aurelith' ); ?></span></button></div>
				</template>
			</div>
			<p class="notice" data-wp-bind--hidden="state.hasSamples"><?php esc_html_e( 'Your basket is empty.', 'aurelith' ); ?> <a href="<?php echo esc_url( home_url( '/surfaces/' ) ); ?>"><?php esc_html_e( 'Pick up to four surfaces', 'aurelith' ); ?></a>.</p>
		<?php endif; ?>
		<form class="form" novalidate data-wp-on--submit="actions.submit" data-wp-bind--hidden="state.formDone">
			<?php if ( 'newsletter' !== $kind ) : ?>
				<div class="row">
					<label><?php esc_html_e( 'Name', 'aurelith' ); ?><input name="name" autocomplete="name" required maxlength="120"></label>
					<label><?php esc_html_e( 'Email', 'aurelith' ); ?><input name="email" type="email" autocomplete="email" required maxlength="190"></label>
				</div>
				<div class="row">
					<label><?php esc_html_e( 'ZIP code', 'aurelith' ); ?><input name="zip" autocomplete="postal-code" inputmode="numeric" maxlength="12"></label>
					<label><?php esc_html_e( 'I am a', 'aurelith' ); ?><select name="role"><option><?php esc_html_e( 'Homeowner', 'aurelith' ); ?></option><option><?php esc_html_e( 'Designer or architect', 'aurelith' ); ?></option><option><?php esc_html_e( 'Fabricator', 'aurelith' ); ?></option><option><?php esc_html_e( 'Builder', 'aurelith' ); ?></option></select></label>
				</div>
				<?php if ( 'contact' === $kind ) : ?>
					<label><?php esc_html_e( 'How can we help?', 'aurelith' ); ?><textarea name="message" rows="5" required maxlength="4000"></textarea></label>
				<?php endif; ?>
			<?php else : ?>
				<div class="row" style="align-items:end">
					<label><?php esc_html_e( 'Email', 'aurelith' ); ?><input name="email" type="email" autocomplete="email" required maxlength="190"></label>
					<button class="btn" type="submit" data-wp-bind--disabled="context.busy"><?php echo esc_html( $btn ); ?></button>
				</div>
			<?php endif; ?>
			<label class="hp" aria-hidden="true"><?php esc_html_e( 'Website', 'aurelith' ); ?><input name="website" tabindex="-1" autocomplete="off"></label>
			<p class="notice notice--error" hidden role="alert" data-wp-bind--hidden="state.noError" data-wp-text="context.msg"></p>
			<?php if ( 'newsletter' !== $kind ) : ?>
				<div><button class="btn" type="submit" data-wp-bind--disabled="context.busy"><?php echo esc_html( $btn ); ?></button></div>
			<?php endif; ?>
			<p class="muted" style="font-size:var(--wp--preset--font-size--xs);margin:0"><?php esc_html_e( 'Demo site: submissions are stored privately in WordPress and nothing is shipped.', 'aurelith' ); ?></p>
		</form>
		<p class="notice" hidden role="status" data-wp-bind--hidden="state.notDone" data-wp-text="context.msg"></p>
	</div>
	<?php
	return ob_get_clean();
}

function aurelith_render_collections() {
	$terms = get_terms( [ 'taxonomy' => 'collection', 'hide_empty' => false ] );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	$out = '<div class="coll-grid alignwide">';
	foreach ( $terms as $t ) {
		$out .= '<a class="tile" href="' . esc_url( get_term_link( $t ) ) . '"><img src="' . esc_url( aurelith_img( get_term_meta( $t->term_id, 'image', true ) ) ) . '" srcset="' . aurelith_srcset( get_term_meta( $t->term_id, 'image', true ) ) . '" sizes="(min-width: 800px) 40vw, 100vw" alt="" loading="lazy" width="1800" height="1200"><span class="tile__txt"><b>' . esc_html( $t->name ) . '</b><span>' . esc_html( $t->description ) . '</span></span></a>';
	}
	return $out . '</div>';
}
