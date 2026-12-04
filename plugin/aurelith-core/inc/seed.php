<?php
/**
 * Demo content. Runs once (from the Playground blueprint, or WP-CLI: `wp eval 'aurelith_seed();'`).
 * All names, copy and dealers are invented for this portfolio demo.
 */

defined( 'ABSPATH' ) || exit;

function aurelith_seed( $force = false ) {
	if ( get_option( 'aurelith_seeded' ) && ! $force ) {
		return 'already seeded';
	}
	aurelith_register_types();

	// ---- taxonomies ----
	$collections = [
		'lumen'    => [ 'Lumen', 'Bright whites with grey and gold veining.', 'kitchen-7.webp' ],
		'strata'   => [ 'Strata', 'Greys and concretes for calm, modern rooms.', 'kitchen-2.webp' ],
		'nocturne' => [ 'Nocturne', 'Deep blacks that glow under warm light.', 'bath-1.webp' ],
		'verdant'  => [ 'Verdant', 'Greens drawn from serpentine and malachite.', 'bath-4.webp' ],
		'terra'    => [ 'Terra', 'Warm sediment tones, sun-washed and soft.', 'bath-2.webp' ],
	];
	foreach ( $collections as $slug => [ $name, $desc, $img ] ) {
		$t = term_exists( $slug, 'collection' ) ?: wp_insert_term( $name, 'collection', [ 'slug' => $slug, 'description' => $desc ] );
		update_term_meta( (int) $t['term_id'], 'image', $img );
	}
	foreach ( [ 'white' => 'White', 'grey' => 'Grey', 'black' => 'Black', 'green' => 'Green', 'warm' => 'Warm' ] as $slug => $name ) {
		term_exists( $slug, 'colour' ) || wp_insert_term( $name, 'colour', [ 'slug' => $slug ] );
	}
	foreach ( [ 'soft' => 'Soft', 'veined' => 'Veined', 'bold' => 'Bold', 'concrete' => 'Concrete', 'banded' => 'Banded' ] as $slug => $name ) {
		term_exists( $slug, 'pattern' ) || wp_insert_term( $name, 'pattern', [ 'slug' => $slug ] );
	}

	// ---- surfaces: code, name, collection, colour, pattern, material, tier, texture, room, copy ----
	$Q = [ 'Polished', 'Honed' ];
	$P = [ 'Matte', 'Silk', 'Textured' ];
	$surfaces = [
		[ 'A-101', 'Halden White', 'lumen', 'white', 'veined', 'Quartz', 3, 'slab-white-1', 'kitchen-7', 'A clean white ground with long, soft grey veins that run the length of the slab. Book-matches well on a waterfall island.' ],
		[ 'A-102', 'Morning Ledger', 'lumen', 'white', 'soft', 'Quartz', 2, 'slab-white-2', 'kitchen-2', 'Milky white with a faint cloud of grey. The quiet choice when the cabinets or the view should do the talking.' ],
		[ 'A-103', 'Sable Thread', 'lumen', 'white', 'veined', 'Porcelain', 4, 'slab-white-3', 'bath-3', 'Thin graphite threads over cool white, printed through the full body so mitred edges carry the pattern round the corner.' ],
		[ 'A-104', 'Fjordline', 'lumen', 'white', 'bold', 'Quartz', 4, 'slab-white-4', 'kitchen-4', 'Bold sea-glass veins sweep across a bright ground. Our most requested sample and the one people photograph.' ],
		[ 'A-105', 'Paper Moon', 'lumen', 'white', 'soft', 'Quartz', 1, 'slab-white-5', 'kitchen-8', 'Near-solid white with the slightest drift of grey. Hard-wearing and our most affordable white.' ],
		[ 'B-201', 'Storm Archive', 'strata', 'grey', 'bold', 'Porcelain', 3, 'slab-grey-1', 'bath-4', 'Layered greys like weather over the sea. Large-format porcelain that works on walls, floors and outdoor kitchens.' ],
		[ 'B-202', 'Ash Meridian', 'strata', 'grey', 'veined', 'Quartz', 2, 'slab-grey-2', 'kitchen-5', 'Soft putty grey crossed by one warm, rust-gold vein. Bridges cool cabinetry and warm timber floors.' ],
		[ 'B-203', 'Pale Formwork', 'strata', 'grey', 'concrete', 'Quartz', 1, 'slab-concrete-2', 'kitchen-3', 'The look of poured concrete without the sealing, staining or cracking. Even, matte and easy to live with.' ],
		[ 'B-204', 'Quiet Mortar', 'strata', 'grey', 'concrete', 'Porcelain', 1, 'slab-concrete-3', 'kitchen-6', 'Warm mid-grey with a fine trowelled texture. Rated for outdoor use and heat straight from the grill.' ],
		[ 'C-301', 'Night Ledger', 'nocturne', 'black', 'veined', 'Quartz', 4, 'slab-black-1', 'bath-1', 'Soot black lit by fine white lightning. Polished, it reads like a night sky; honed, like slate.' ],
		[ 'C-302', 'Ember Coast', 'nocturne', 'black', 'veined', 'Porcelain', 3, 'slab-black-2', 'bath-2', 'Black with fractured white and blue-grey veins. Dramatic on a feature wall or a bar top.' ],
		[ 'C-303', 'Lava Field', 'nocturne', 'black', 'soft', 'Porcelain', 2, 'slab-black-3', 'kitchen-3', 'Deep charcoal with a mineral, almost volcanic texture. Hides crumbs, fingerprints and water marks.' ],
		[ 'D-401', 'Malachite Run', 'verdant', 'green', 'banded', 'Porcelain', 4, 'slab-green-1', 'bath-4', 'Banded greens inspired by polished malachite. One statement piece per home: a vanity, a bar, a fireplace.' ],
		[ 'D-402', 'Forest Assembly', 'verdant', 'green', 'veined', 'Quartz', 3, 'slab-green-2', 'kitchen-6', 'Dark forest green netted with paler veins. Pairs with brass, oak and plaster walls.' ],
		[ 'D-403', 'Glacier Moss', 'verdant', 'green', 'bold', 'Porcelain', 4, 'slab-green-3', 'bath-3', 'Moss green, glacier blue and a flash of ochre. The most painterly surface in the range.' ],
		[ 'E-501', 'Rose Sediment', 'terra', 'warm', 'banded', 'Quartz', 2, 'slab-warm-2', 'bath-2', 'Soft clay pink with drifting sediment bands. Warm without being sweet, especially in morning light.' ],
	];
	foreach ( $surfaces as [ $code, $name, $coll, $colour, $pattern, $mat, $tier, $tex, $room, $copy ] ) {
		if ( get_page_by_path( sanitize_title( $name ), OBJECT, 'surface' ) ) {
			continue;
		}
		$id = wp_insert_post( [
			'post_type'    => 'surface',
			'post_status'  => 'publish',
			'post_title'   => $name,
			'post_content' => $copy,
			'post_excerpt' => strtok( $copy, '.' ) . '.',
			'meta_input'   => [
				'code'      => $code,
				'material'  => $mat,
				'finishes'  => implode( ', ', 'Quartz' === $mat ? $Q : $P ),
				'thickness' => 'Quartz' === $mat ? '2 cm, 3 cm' : '6 mm, 12 mm, 20 mm',
				'slab'      => 'Quartz' === $mat ? '3050 x 1440 mm' : '3200 x 1600 mm',
				'tier'      => $tier,
				'texture'   => $tex . '.webp',
				'room'      => $room . '.webp',
			],
		] );
		wp_set_object_terms( $id, $coll, 'collection' );
		wp_set_object_terms( $id, $colour, 'colour' );
		wp_set_object_terms( $id, $pattern, 'pattern' );
	}

	// ---- pages ----
	$pages = aurelith_seed_pages();
	foreach ( $pages as $slug => [ $title, $content ] ) {
		if ( ! get_page_by_path( $slug ) ) {
			wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title, 'post_content' => $content ] );
		}
	}

	// ---- journal ----
	foreach ( aurelith_seed_posts() as [ $title, $excerpt, $img, $body ] ) {
		if ( get_page_by_path( sanitize_title( $title ), OBJECT, 'post' ) ) {
			continue;
		}
		$id = wp_insert_post( [ 'post_status' => 'publish', 'post_title' => $title, 'post_excerpt' => $excerpt, 'post_content' => $body ] );
		$att = aurelith_seed_attachment( $img, $id );
		$att && set_post_thumbnail( $id, $att );
	}
	wp_delete_post( 1, true ); // "Hello world"
	wp_delete_post( 2, true ); // "Sample Page"

	// ---- settings ----
	update_option( 'blogname', 'Aurelith Surfaces' );
	update_option( 'blogdescription', 'Quartz and porcelain surfaces for kitchens that get used.' );
	update_option( 'show_on_front', 'page' ); // front-page.html renders the home page
	update_option( 'page_on_front', get_page_by_path( 'home' )->ID );
	update_option( 'page_for_posts', get_page_by_path( 'journal' )->ID );
	update_option( 'permalink_structure', '/%postname%/' );
	update_option( 'posts_per_page', 9 );
	update_option( 'aurelith_seeded', 1 );
	flush_rewrite_rules();
	return 'seeded';
}

/** Copy a theme image into uploads and register it, so core blocks (featured image) can use it. */
function aurelith_seed_attachment( $file, $parent ) {
	$src = get_theme_file_path( 'assets/img/' . $file );
	if ( ! file_exists( $src ) ) {
		return 0;
	}
	$up   = wp_upload_dir();
	$dest = trailingslashit( $up['path'] ) . $file;
	copy( $src, $dest );
	$id = wp_insert_attachment( [ 'post_mime_type' => 'image/webp', 'post_title' => pathinfo( $file, PATHINFO_FILENAME ), 'post_status' => 'inherit' ], $dest, $parent );
	[ $w, $h ] = @getimagesize( $dest ) ?: [ 1800, 1200 ];
	wp_update_attachment_metadata( $id, [ 'width' => $w, 'height' => $h, 'file' => _wp_relative_upload_path( $dest ), 'sizes' => [] ] );
	return $id;
}

function aurelith_p( $text, $class = '' ) {
	$attrs = $class ? ' {"className":"' . $class . '"}' : '';
	$cls   = $class ? ' class="' . $class . '"' : '';
	return "<!-- wp:paragraph$attrs -->\n<p$cls>$text</p>\n<!-- /wp:paragraph -->\n";
}
function aurelith_h( $text, $level = 2 ) {
	$attr = 2 === $level ? '' : ' {"level":' . $level . '}';
	return "<!-- wp:heading$attr -->\n<h$level class=\"wp-block-heading\">$text</h$level>\n<!-- /wp:heading -->\n";
}
function aurelith_img_block( $file, $alt ) {
	$src = '/wp-content/themes/aurelith/assets/img/' . $file;
	return "<!-- wp:image {\"sizeSlug\":\"full\",\"align\":\"wide\"} -->\n<figure class=\"wp-block-image alignwide size-full\"><img src=\"$src\" alt=\"$alt\" loading=\"lazy\"/></figure>\n<!-- /wp:image -->\n";
}
function aurelith_cols( array $cols ) {
	$out = "<!-- wp:columns {\"align\":\"wide\",\"style\":{\"spacing\":{\"blockGap\":{\"left\":\"var:preset|spacing|50\"}}}} -->\n<div class=\"wp-block-columns alignwide\">\n";
	foreach ( $cols as $c ) {
		$out .= "<!-- wp:column -->\n<div class=\"wp-block-column\">\n$c</div>\n<!-- /wp:column -->\n";
	}
	return $out . "</div>\n<!-- /wp:columns -->\n";
}
function aurelith_faq( array $qa ) {
	$out = '<div class="faq">';
	foreach ( $qa as [ $q, $a ] ) {
		$out .= "<details><summary>$q</summary><p>$a</p></details>";
	}
	return "<!-- wp:html -->\n$out</div>\n<!-- /wp:html -->\n";
}

function aurelith_seed_pages() {
	$lede = fn( $t ) => aurelith_p( $t, 'lede muted' );
	return [
		'home'    => [ 'Home', '' ],
		'journal' => [ 'Journal', '' ],
		'samples' => [ 'Order samples', $lede( 'Four free samples, cut at 10 x 10 cm and shipped in two working days. Hold them against your cabinets, your floor and your light before you commit to a slab.' )
			. "<!-- wp:aurelith/form {\"kind\":\"samples\"} /-->\n" ],
		'where-to-buy' => [ 'Where to buy', $lede( 'Showrooms let you see full slabs. Fabricators measure, cut and fit. Most projects need both, and every partner below can quote either.' )
			. "<!-- wp:aurelith/dealers {\"align\":\"wide\"} /-->\n" ],
		'room-preview' => [ 'Room preview', $lede( 'Swap the island top through all sixteen surfaces. Use it to narrow down, then order samples for the final decision.' )
			. "<!-- wp:aurelith/room {\"align\":\"wide\"} /-->\n" ],
		'style-finder' => [ 'Style finder', $lede( 'Three questions, about a minute. You get four surfaces to start with, ranked by fit.' )
			. "<!-- wp:aurelith/quiz /-->\n" ],
		'collections-overview' => [ 'Collections', $lede( 'Five families of colour. Surfaces inside a collection are designed to sit together, so an island and a perimeter can differ without clashing.' )
			. "<!-- wp:aurelith/collections {\"align\":\"wide\"} /-->\n" ],
		'inspiration' => [ 'Inspiration', $lede( 'Kitchens and bathrooms finished in surfaces from the range. Tap through to the surface to order a sample.' )
			. "<!-- wp:gallery {\"columns\":3,\"linkTo\":\"none\",\"align\":\"wide\",\"sizeSlug\":\"full\"} -->\n<figure class=\"wp-block-gallery alignwide has-nested-images columns-3 is-cropped\">\n"
			. implode( '', array_map( fn( $f ) => "<!-- wp:image {\"sizeSlug\":\"full\"} -->\n<figure class=\"wp-block-image size-full\"><img src=\"/wp-content/themes/aurelith/assets/img/$f.webp\" alt=\"Finished room with stone surfaces\" loading=\"lazy\"/></figure>\n<!-- /wp:image -->\n", [ 'kitchen-1', 'bath-3', 'kitchen-4', 'kitchen-6', 'bath-1', 'kitchen-7', 'bath-4', 'kitchen-5', 'bath-2' ] ) )
			. "</figure>\n<!-- /wp:gallery -->\n" ],
		'care-and-warranty' => [ 'Care and warranty', $lede( 'Quartz and porcelain need less care than natural stone: no sealing, no special cleaners. A few habits keep them looking new.' )
			. aurelith_cols( [
				aurelith_h( 'Every day', 3 ) . aurelith_p( 'Warm water, a soft cloth and a drop of dish soap. Dry with a second cloth to avoid streaks on polished finishes.' ),
				aurelith_h( 'Stubborn marks', 3 ) . aurelith_p( 'A non-abrasive cream cleaner lifts most marks. For dried paint or glue, use a plastic scraper, never a blade.' ),
				aurelith_h( 'What to avoid', 3 ) . aurelith_p( 'Hot pans straight on quartz, bleach, oven cleaner, paint stripper and scouring pads. Porcelain handles heat; quartz prefers a trivet.' ),
			] )
			. aurelith_h( 'Your 25-year warranty' )
			. aurelith_p( 'Every surface installed by an approved fabricator is covered for manufacturing defects for 25 years, and the cover moves to the next owner if you sell. Register within 90 days of installation with your fabricator invoice.' )
			. aurelith_faq( [
				[ 'What does the warranty cover?', 'Defects in the material itself: cracking without impact, colour that fades unevenly, or resin failure. It does not cover damage from heat, impact, or cleaners on the avoid list.' ],
				[ 'How do I make a claim?', 'Email photos, your fabricator invoice and the surface code to our care team. We reply within two working days and send an inspector if needed.' ],
			] ) ],
		'sustainability' => [ 'Sustainability', $lede( 'Making stone surfaces takes energy, water and minerals. Here is what we measure, what we have cut, and what we still need to fix.' )
			. "<!-- wp:html -->\n<div class=\"stats alignwide\"><div><b class=\"num\">41%</b><span class=\"muted\">recycled content in quartz, from glass and mirror offcuts</span></div><div><b class=\"num\">92%</b><span class=\"muted\">of process water reclaimed and reused</span></div><div><b class=\"num\">&lt;10%</b><span class=\"muted\">crystalline silica in our low-silica quartz</span></div></div>\n<!-- /wp:html -->\n"
			. aurelith_img_block( 'quarry-2.webp', 'Cut marble blocks in a quarry' )
			. aurelith_h( 'Safer to cut' ) . aurelith_p( 'Silica dust is a real risk for the people who cut and fit stone. Our low-silica formula, wet-cutting requirement for approved fabricators and free dust-control training are how we take that seriously.' )
			. aurelith_h( 'What we have not solved yet' ) . aurelith_p( 'Resin binders are still petroleum-based, and porcelain firing is energy-hungry. We publish our progress on both every spring.' ) ],
		'professionals' => [ 'For professionals', $lede( 'Architects, designers, fabricators and builders get specification files, project pricing and a direct line to our technical team.' )
			. aurelith_img_block( 'desk-1.webp', 'Drafting table in a design studio' )
			. aurelith_cols( [
				aurelith_h( 'Designers and architects', 3 ) . aurelith_p( 'Full-resolution slab scans for renders, BIM-ready specification sheets, and sample boxes of up to twelve surfaces for client meetings.' ),
				aurelith_h( 'Fabricators', 3 ) . aurelith_p( 'Approved-fabricator status brings warranty registration, slab reservations, and free dust-safety and edge-detail training.' ),
				aurelith_h( 'Builders and developers', 3 ) . aurelith_p( 'Volume pricing across multi-unit projects, phased delivery, and one account manager from tender to handover.' ),
			] )
			. aurelith_h( 'Talk to the trade team' ) . "<!-- wp:aurelith/form {\"kind\":\"contact\"} /-->\n" ],
		'about' => [ 'About Aurelith', $lede( 'We make engineered stone for people who cook, spill, lean, and live on their counters. Beautiful matters; so does Tuesday night.' )
			. aurelith_img_block( 'quarry-1.webp', 'Terraced stone quarry' )
			. aurelith_cols( [
				aurelith_h( 'Show the price', 3 ) . aurelith_p( 'Every surface carries a price band. You should not need a phone call to learn whether something fits your budget.' ),
				aurelith_h( 'Sample first', 3 ) . aurelith_p( 'Screens lie about colour. Four free samples, in your hand, in your light, before you spend anything.' ),
				aurelith_h( 'Fewer, better', 3 ) . aurelith_p( 'Sixteen surfaces, not three hundred. Each one earns its place, and each one is in stock.' ),
			] ) ],
		'faq' => [ 'Questions', $lede( 'The things people ask us most, answered plainly.' )
			. aurelith_faq( [
				[ 'What is the difference between quartz and porcelain?', 'Quartz is crushed natural quartz bound with resin: tough, non-porous and warm to the touch, best indoors. Porcelain is fired clay and minerals: lighter, heat-proof and UV-stable, so it also works outdoors and on floors.' ],
				[ 'Are samples really free?', 'Yes. Up to four per order, shipped free in the US. If you need more for a client project, the trade team sends boxes of twelve.' ],
				[ 'What do the price bands mean?', 'They compare the installed cost of each surface with the rest of the range, from $ (most affordable) to $$$$ (premium). Your final price depends on edges, cut-outs and the fabricator.' ],
				[ 'Can I put a hot pan on it?', 'On porcelain, yes. On quartz, use a trivet: sudden heat can mark the resin.' ],
				[ 'How long does installation take?', 'Usually two to three weeks from template to fitting. The fitting itself takes a day for most kitchens.' ],
				[ 'Is this a real company?', 'No. Aurelith is a fictional brand built as a WordPress portfolio demo. The surfaces, dealers and prices are invented; the code is real.' ],
			] ) ],
		'contact' => [ 'Contact', $lede( 'Questions about a surface, a sample or a project. We reply within one working day.' )
			. "<!-- wp:aurelith/form {\"kind\":\"contact\"} /-->\n" ],
	];
}

function aurelith_seed_posts() {
	return [
		[ 'Quartz or porcelain: how to choose in five minutes', 'Two great materials, two different jobs. Here is the short version.', 'kitchen-5.webp',
			aurelith_p( 'Both are engineered, both are non-porous, and both beat natural marble for everyday kitchens. The difference is where they live.' )
			. aurelith_h( 'Choose quartz if' ) . aurelith_p( 'You want a warm, slightly soft feel under your hands, a thick edge profile, or an undermount sink with a crisp cut-out. Quartz is the classic indoor kitchen surface.' )
			. aurelith_h( 'Choose porcelain if' ) . aurelith_p( 'The surface goes outdoors, near a fireplace, on a floor or up a full wall. Porcelain shrugs off heat and sunlight and comes in thin, light slabs.' ) ],
		[ 'The four-sample method', 'How to test samples at home so the decision makes itself.', 'kitchen-7.webp',
			aurelith_p( 'Order four: your favourite, a safer version of it, a wildcard, and one you are sure you will not like. The last one is there to sharpen your eye.' )
			. aurelith_p( 'Tape them where the counter will be. Look at them at 8am, at noon and under evening lamps. Put a coffee cup and a chopping board on them. By day three, one of them will feel like home.' ) ],
		[ 'Edge profiles, explained without jargon', 'Eased, pencil, bullnose, mitred: what each says about a kitchen.', 'kitchen-3.webp',
			aurelith_p( 'An eased edge is a crisp square with the sharpness taken off: modern, and the easiest to keep clean. A pencil round softens it a little more. Bullnose rounds it fully, which feels traditional and is kind to hips in busy kitchens.' )
			. aurelith_p( 'A mitred apron folds the surface down at 45 degrees so a 2 cm slab reads as a thick block. It costs more and needs a skilled fabricator, but nothing looks more solid.' ) ],
		[ 'Living with a dark countertop', 'Black stone is dramatic. Here is how to keep it that way.', 'bath-1.webp',
			aurelith_p( 'Dark polished surfaces show water spots and dust more than light ones. A honed finish hides most of it, and a microfibre cloth beats paper towels every time.' )
			. aurelith_p( 'Light it well. Under-cabinet strips with a warm colour temperature make veining glow; cool overhead light makes black look flat.' ) ],
	];
}
