<?php
/**
 * Athens Groundhopper theme functions.
 *
 * Registers the custom post types and meta fields that mirror the data
 * architecture from our sourcing research: Grounds, Clubs, Fixtures and
 * AED Campaigns. Fixtures/grounds can be entered by hand for now; the meta
 * fields are REST-exposed (show_in_rest => true) so a future sync script
 * (API-Football, or a union data-sharing export) can populate them the
 * same way an editor would in wp-admin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_theme_file_path( 'inc/i18n.php' );
require_once get_theme_file_path( 'inc/contact.php' );
require_once get_theme_file_path( 'inc/newsletter.php' );
require_once get_theme_file_path( 'inc/blog.php' );
require_once get_theme_file_path( 'inc/social.php' );
require_once get_theme_file_path( 'inc/legal.php' );
require_once get_theme_file_path( 'inc/consent.php' );
require_once get_theme_file_path( 'inc/seo.php' );

/**
 * Theme support.
 */
function ag_theme_setup() {
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'title-tag' );
	add_editor_style( 'style.css' );

	// Club logos: soft-sized (never hard-cropped), since most club badges
	// aren't square and a crop would clip them. Displayed with object-contain
	// wherever it's shown, so this just caps the stored file size.
	add_image_size( 'ag-club-logo', 240, 240, false );
}
add_action( 'after_setup_theme', 'ag_theme_setup' );

/**
 * Custom logo support, so the logo in header.php/footer.php is editable
 * from Appearance → Customize → Site Identity instead of hardcoded markup.
 * Both templates fall back to the original hand-styled text badge
 * ("GROUNDHOPPING.GR") when no logo has been uploaded yet.
 */
function ag_custom_logo_setup() {
	add_theme_support( 'custom-logo', array(
		'height'      => 120,
		'width'       => 120,
		'flex-height' => true,
		'flex-width'  => true,
		'flex-sizes'  => true,
	) );
}
add_action( 'after_setup_theme', 'ag_custom_logo_setup' );

/**
 * The logo is shown at most ~160px tall (footer) and ~96px (header), but
 * WordPress's default `sizes` makes browsers fetch the full upload
 * (1110×1140). Tell them the real display size so srcset picks a small file.
 */
function ag_custom_logo_sizes( $attr ) {
	$attr['sizes']    = '160px';
	$attr['decoding'] = 'async';
	return $attr;
}
add_filter( 'get_custom_logo_image_attributes', 'ag_custom_logo_sizes' );

/**
 * One hero slide's <img>, with srcset so phones get a smaller file.
 *
 * Slide 1 is the page's LCP image: loaded eagerly with high priority.
 * Slides 2–3 sit in the viewport at opacity 0, so loading="lazy" would not
 * hold them back; instead they carry data-ag-src/-srcset, and
 * hero-slider.js swaps them in after the page has loaded (or when a dot
 * is pressed).
 *
 * @param string $url   Image URL as stored by the Customizer.
 * @param string $alt   Alt text.
 * @param bool   $first Whether this is the first (visible) slide.
 */
function ag_hero_img_html( $url, $alt, $first ) {
	$id     = attachment_url_to_postid( $url );
	$src    = $url;
	$srcset = '';
	if ( $id ) {
		$full   = wp_get_attachment_image_src( $id, 'full' );
		$src    = $full ? $full[0] : $url;
		$srcset = (string) wp_get_attachment_image_srcset( $id, 'full' );
	}
	$attrs = array(
		'alt'      => $alt,
		'class'    => 'ag-hero-img w-full h-full object-cover',
		'sizes'    => '100vw',
		'decoding' => 'async',
	);
	if ( $first ) {
		$attrs['src']           = $src;
		$attrs['srcset']        = $srcset;
		$attrs['fetchpriority'] = 'high';
		$attrs['loading']       = 'eager';
	} else {
		$attrs['data-ag-src']    = $src;
		$attrs['data-ag-srcset'] = $srcset;
	}
	$html = '<img';
	foreach ( $attrs as $name => $value ) {
		if ( '' === $value ) {
			continue;
		}
		$html .= ' ' . $name . '="' . ( in_array( $name, array( 'src', 'data-ag-src' ), true ) ? esc_url( $value ) : esc_attr( $value ) ) . '"';
	}
	return $html . '>';
}

/**
 * Homepage hero slider — fully editable from Appearance → Customize →
 * Hero Slider. Each of up to 3 slides carries its own image, eyebrow,
 * headline, subhead, caption pill and up to two buttons — the whole hero
 * message swaps together with the photo, not just the picture. Nothing
 * here is tied to Ground posts/photos: the editor picks whatever images
 * and copy they want, independent of the data model. front-page.php reads
 * this through ag_get_hero_slides() and falls back to the plain dark hero
 * (hardcoded default copy) when fewer than 2 slides have an image set —
 * a single slide still renders fine as a static (non-crossfading) hero
 * using that slide's own text.
 *
 * Headline text is a plain Customizer field (no raw HTML allowed), but
 * wrapping a word in *asterisks* highlights it in the theme's accent
 * colour — see ag_hero_accent_html() — so editors can still get the
 * red-accent flourish the original hardcoded headline had, without a
 * rich-text control.
 */
function ag_customize_register( $wp_customize ) {
	$wp_customize->add_section( 'ag_hero_slider', array(
		'title'       => 'Hero Slider',
		'priority'    => 30,
		'description' => 'Up to 3 slides — each with its own image, headline, subhead and buttons — that crossfade on the homepage. Set at least 2 images to show the slider — with 0 or 1, the hero falls back to a plain background.',
	) );

	for ( $i = 1; $i <= 3; $i++ ) {
		$defaults = ag_hero_slide_defaults( $i );

		$wp_customize->add_setting( "ag_hero_slide_{$i}_image", array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'refresh',
		) );
		$wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, "ag_hero_slide_{$i}_image", array(
			'label'   => sprintf( 'Slide %d — Image', $i ),
			'section' => 'ag_hero_slider',
		) ) );

		$wp_customize->add_setting( "ag_hero_slide_{$i}_eyebrow", array(
			'default'           => $defaults['eyebrow'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		) );
		$wp_customize->add_control( "ag_hero_slide_{$i}_eyebrow", array(
			'label'       => sprintf( 'Slide %d — Eyebrow (optional)', $i ),
			'description' => 'Small label above the headline. Leave blank to omit it for this slide.',
			'section'     => 'ag_hero_slider',
			'type'        => 'text',
		) );

		$wp_customize->add_setting( "ag_hero_slide_{$i}_headline", array(
			'default'           => $defaults['headline'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		) );
		$wp_customize->add_control( "ag_hero_slide_{$i}_headline", array(
			'label'       => sprintf( 'Slide %d — Headline', $i ),
			'description' => 'Wrap a word in *asterisks* to highlight it in red, e.g. "Find a match *tonight*".',
			'section'     => 'ag_hero_slider',
			'type'        => 'text',
		) );

		$wp_customize->add_setting( "ag_hero_slide_{$i}_subhead", array(
			'default'           => $defaults['subhead'],
			'sanitize_callback' => 'sanitize_textarea_field',
			'transport'         => 'refresh',
		) );
		$wp_customize->add_control( "ag_hero_slide_{$i}_subhead", array(
			'label'       => sprintf( 'Slide %d — Subhead (optional)', $i ),
			'section'     => 'ag_hero_slider',
			'type'        => 'textarea',
		) );

		$wp_customize->add_setting( "ag_hero_slide_{$i}_button1_label", array(
			'default'           => $defaults['button1_label'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		) );
		$wp_customize->add_control( "ag_hero_slide_{$i}_button1_label", array(
			'label'       => sprintf( 'Slide %d — Button 1 label (optional)', $i ),
			'description' => 'Leave both the label and link blank to show no first button.',
			'section'     => 'ag_hero_slider',
			'type'        => 'text',
		) );
		$wp_customize->add_setting( "ag_hero_slide_{$i}_button1_link", array(
			'default'           => $defaults['button1_link'],
			'sanitize_callback' => 'sanitize_text_field', // not esc_url_raw: allows a same-page "#radar" anchor as well as a full URL
			'transport'         => 'refresh',
		) );
		$wp_customize->add_control( "ag_hero_slide_{$i}_button1_link", array(
			'label'       => sprintf( 'Slide %d — Button 1 link', $i ),
			'section'     => 'ag_hero_slider',
			'type'        => 'text',
			'input_attrs' => array( 'placeholder' => '#radar or https://…' ),
		) );

		$wp_customize->add_setting( "ag_hero_slide_{$i}_button2_label", array(
			'default'           => $defaults['button2_label'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		) );
		$wp_customize->add_control( "ag_hero_slide_{$i}_button2_label", array(
			'label'       => sprintf( 'Slide %d — Button 2 label (optional)', $i ),
			'description' => 'Leave both the label and link blank to show no second button.',
			'section'     => 'ag_hero_slider',
			'type'        => 'text',
		) );
		$wp_customize->add_setting( "ag_hero_slide_{$i}_button2_link", array(
			'default'           => $defaults['button2_link'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		) );
		$wp_customize->add_control( "ag_hero_slide_{$i}_button2_link", array(
			'label'       => sprintf( 'Slide %d — Button 2 link', $i ),
			'section'     => 'ag_hero_slider',
			'type'        => 'text',
			'input_attrs' => array( 'placeholder' => '#radar or https://…' ),
		) );

		$wp_customize->add_setting( "ag_hero_slide_{$i}_caption", array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		) );
		$wp_customize->add_control( "ag_hero_slide_{$i}_caption", array(
			'label'       => sprintf( 'Slide %d — Caption (optional)', $i ),
			'description' => 'Shown as a small pill in the corner of the slide. Also used as the image\'s alt text.',
			'section'     => 'ag_hero_slider',
			'type'        => 'text',
		) );

		$wp_customize->add_setting( "ag_hero_slide_{$i}_link", array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'refresh',
		) );
		$wp_customize->add_control( "ag_hero_slide_{$i}_link", array(
			'label'       => sprintf( 'Slide %d — Caption link (optional)', $i ),
			'description' => 'Makes the caption pill clickable. Leave blank for a plain, non-clickable caption.',
			'section'     => 'ag_hero_slider',
			'type'        => 'url',
			'input_attrs' => array( 'placeholder' => 'https://…' ),
		) );
	}
}
add_action( 'customize_register', 'ag_customize_register' );

/**
 * Starting copy for hero slide $i (1-3), themed around the three strands
 * the site covers (Super League 2 history, grassroots amateur football,
 * women's football) — purely so neither the Customizer nor a fresh
 * install is blank before an editor has touched it. Shared by
 * ag_customize_register() (as each control's own default) and
 * ag_get_hero_slides() (as the get_theme_mod() fallback) so the two
 * stay in sync — a setting that's never been explicitly saved falls
 * back to the same text the Customizer shows for it, instead of to an
 * empty string. Every field stays fully overridable, and clearing one
 * back to empty removes that piece from the slide.
 */
function ag_hero_slide_defaults( $i ) {
	$defaults = array(
		1 => array(
			'eyebrow'       => 'Athens & Attica · EN / GR',
			'headline'      => 'Find a match *tonight*, anywhere in Athens.',
			'subhead'       => 'Super League 2 nights, non-league Sundays, women\'s football — one club-neutral guide to every ground, kickoff and terrace in the city.',
			'button1_label' => "See this weekend's matches",
			'button1_link'  => '#radar',
			'button2_label' => '', // was "Fund an AED" — paused until the campaign is legally set up
			'button2_link'  => '',
		),
		2 => array(
			'eyebrow'       => 'EPSA · EPSP · Amateur football',
			'headline'      => 'Sunday league, *real* stakes.',
			'subhead'       => "Grassroots football across Attica — no half-empty stands, no corporate script, just the game as it's meant to be.",
			'button1_label' => "See this weekend's matches",
			'button1_link'  => '#radar',
			'button2_label' => '',
			'button2_link'  => '',
		),
		3 => array(
			'eyebrow'       => "WFL · Women's Football League",
			'headline'      => "Women's football, *undiluted*.",
			'subhead'       => "Top-flight women's football in Athens — the same passion, a fraction of the attention.",
			'button1_label' => "See this weekend's matches",
			'button1_link'  => '#radar',
			'button2_label' => '',
			'button2_link'  => '',
		),
	);
	return $defaults[ $i ];
}

/**
 * Hero slide text for the current language: looked up in languages/el.po
 * by its exact English wording (the theme's starting copy, plus the
 * captions currently set in the Customizer, are in there). Text without an
 * entry is shown as typed — add it to el.po, or translate it on the Greek
 * page with TranslatePress (Translate Site).
 */
function ag_hero_text( $value, $default = '' ) {
	if ( '' === (string) $value ) {
		return $value;
	}
	// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- the defaults are listed for translators in languages/el.po.
	return translate( $value, 'athens-groundhopper' );
}

/**
 * Turns *word* in a Customizer-entered hero headline into a highlighted
 * <span>, so editors get the red-accent flourish the original hardcoded
 * headline had without needing a rich-text control. The text is escaped
 * first, so the asterisk markers are the only "markup" a headline can
 * carry — this is safe to echo unescaped.
 */
function ag_hero_accent_html( $text ) {
	$escaped = esc_html( $text );
	return preg_replace( '/\*(.+?)\*/', '<span class="text-amf-red">$1</span>', $escaped );
}

/**
 * Kickoff date strings. post_date IS kickoff, by convention. get_the_date()
 * runs through the active locale, so Greek pages get Greek day/month names.
 */
function ag_kickoff_short( $post_id ) {
	return get_the_date( 'D j M, H:i', $post_id );
}

function ag_kickoff_long( $post_id ) {
	return ag_greek_genitive_month( get_the_date( 'l j F, H:i', $post_id ) );
}

/**
 * "6 Δεκέμβριος" → "6 Δεκεμβρίου": Greek needs the genitive month after a
 * day number. WordPress only does this when the installed Greek language
 * pack turns month declension on, which this one doesn't — so do it here.
 * No-op on English pages.
 */
function ag_greek_genitive_month( $date ) {
	if ( ! ag_is_el() ) {
		return $date;
	}
	$map = array(
		'Ιανουάριος'  => 'Ιανουαρίου',
		'Φεβρουάριος' => 'Φεβρουαρίου',
		'Μάρτιος'     => 'Μαρτίου',
		'Απρίλιος'    => 'Απριλίου',
		'Μάιος'       => 'Μαΐου',
		'Ιούνιος'     => 'Ιουνίου',
		'Ιούλιος'     => 'Ιουλίου',
		'Αύγουστος'   => 'Αυγούστου',
		'Σεπτέμβριος' => 'Σεπτεμβρίου',
		'Οκτώβριος'   => 'Οκτωβρίου',
		'Νοέμβριος'   => 'Νοεμβρίου',
		'Δεκέμβριος'  => 'Δεκεμβρίου',
	);
	return preg_replace_callback(
		'/(\d{1,2}\s+)(' . implode( '|', array_keys( $map ) ) . ')/u',
		static function ( $m ) use ( $map ) {
			return $m[1] . $map[ $m[2] ];
		},
		$date
	);
}

/**
 * Pitch surface label from the stored ag_surface value.
 */
function ag_surface_label( $surface ) {
	$labels = array(
		'artificial_turf' => __( 'Artificial turf', 'athens-groundhopper' ),
		'grass'           => __( 'Grass', 'athens-groundhopper' ),
		'natural'         => __( 'Grass', 'athens-groundhopper' ),
		'clay'            => __( 'Clay', 'athens-groundhopper' ),
		'dirt'            => __( 'Dirt', 'athens-groundhopper' ),
		'sand'            => __( 'Sand', 'athens-groundhopper' ),
		'hybrid'          => __( 'Hybrid grass', 'athens-groundhopper' ),
	);
	return $labels[ $surface ] ?? ucfirst( str_replace( '_', ' ', (string) $surface ) );
}

/**
 * Validated hero slides from the Customizer — only slots that actually
 * have an image set, re-indexed 0..n so the caller never has to deal with
 * gaps (e.g. only slide 1 and 3 filled in). Each slide carries everything
 * front-page.php needs to render it standalone: eyebrow, headline,
 * subhead, up to two buttons, and the corner caption pill.
 */
function ag_get_hero_slides() {
	$slides = array();
	for ( $i = 1; $i <= 3; $i++ ) {
		$image = get_theme_mod( "ag_hero_slide_{$i}_image", '' );
		if ( ! $image ) {
			continue;
		}
		$defaults = ag_hero_slide_defaults( $i );
		$slides[] = array(
			'image'          => $image,
			'eyebrow'        => ag_hero_text( get_theme_mod( "ag_hero_slide_{$i}_eyebrow", $defaults['eyebrow'] ), $defaults['eyebrow'] ),
			'headline'       => ag_hero_text( get_theme_mod( "ag_hero_slide_{$i}_headline", $defaults['headline'] ), $defaults['headline'] ),
			'subhead'        => ag_hero_text( get_theme_mod( "ag_hero_slide_{$i}_subhead", $defaults['subhead'] ), $defaults['subhead'] ),
			'button1_label'  => ag_hero_text( get_theme_mod( "ag_hero_slide_{$i}_button1_label", $defaults['button1_label'] ), $defaults['button1_label'] ),
			'button1_link'   => get_theme_mod( "ag_hero_slide_{$i}_button1_link", $defaults['button1_link'] ),
			'button2_label'  => ag_hero_text( get_theme_mod( "ag_hero_slide_{$i}_button2_label", $defaults['button2_label'] ), $defaults['button2_label'] ),
			'button2_link'   => get_theme_mod( "ag_hero_slide_{$i}_button2_link", $defaults['button2_link'] ),
			'caption'        => ag_hero_text( get_theme_mod( "ag_hero_slide_{$i}_caption", '' ) ),
			'link'           => get_theme_mod( "ag_hero_slide_{$i}_link", '' ),
		);
	}
	return $slides;
}

/**
 * Editor colour/font palette — the classic-theme equivalent of what
 * theme.json's settings.color.palette / typography.fontSizes did for the
 * old block-theme templates. This still matters: Ground and Campaign posts
 * support the block editor for their body content, so editors writing
 * that content should get on-brand swatches, same as before.
 */
function ag_editor_palette_setup() {
	add_theme_support( 'editor-color-palette', array(
		// Logo palette (Nov 2026 refresh — navy/orange/green pulled from
		// the official Ground Hopping Athens logo). Same slugs as before,
		// so existing content keeps its colour assignments.
		array( 'name' => 'Concrete Dark',  'slug' => 'concrete-dark',   'color' => '#0f2a4d' ),
		array( 'name' => 'Card Dark',      'slug' => 'card-dark',       'color' => '#15335c' ),
		array( 'name' => 'Zinc 800',       'slug' => 'zinc-800',        'color' => '#27272a' ),
		array( 'name' => 'Zinc 400',       'slug' => 'zinc-400',        'color' => '#a1a1aa' ),
		array( 'name' => 'Paper Light',    'slug' => 'paper-light',     'color' => '#f6f1e8' ),
		array( 'name' => 'AMF Red',        'slug' => 'amf-red',         'color' => '#db5d29' ),
		array( 'name' => 'Hazard Yellow',  'slug' => 'hazard-yellow',   'color' => '#f0923e' ),
		array( 'name' => 'Spray Neon',     'slug' => 'spray-neon',      'color' => '#1c8c47' ),
		array( 'name' => 'WFL Purple',     'slug' => 'wfl-purple',      'color' => '#a855f7' ),
		array( 'name' => 'White',          'slug' => 'white',           'color' => '#ffffff' ),
		array( 'name' => 'Black',          'slug' => 'black',           'color' => '#000000' ),
	) );

	add_theme_support( 'editor-font-sizes', array(
		array( 'name' => 'Body',  'slug' => 'body',  'size' => 15 ),
		array( 'name' => 'H3',    'slug' => 'h3',     'size' => 20 ),
		array( 'name' => 'H2',    'slug' => 'h2',     'size' => 28 ),
		array( 'name' => 'H1',    'slug' => 'h1',     'size' => 40 ),
		array( 'name' => 'Hero',  'slug' => 'hero',   'size' => 56 ),
	) );
}
add_action( 'after_setup_theme', 'ag_editor_palette_setup' );

/**
 * A classic theme needs an explicit nav-menu location if it wants one
 * managed from Appearance → Menus, rather than the hand-typed links
 * currently in header.php. Registered but not yet assigned to a menu —
 * header.php falls back to its hardcoded links until you build one.
 */
function ag_register_nav_menus() {
	register_nav_menus( array(
		'primary' => 'Primary navigation',
	) );
}
add_action( 'after_setup_theme', 'ag_register_nav_menus' );

/**
 * Extra body classes from the original mockup (antialiased, selection:*).
 * header.php calls body_class() the normal classic-theme way; this filter
 * just keeps those utility classes out of a hand-typed class="" attribute.
 */
function ag_body_classes( $classes ) {
	$classes[] = 'antialiased';
	$classes[] = 'selection:bg-amf-red';
	$classes[] = 'selection:text-white';
	return $classes;
}
add_filter( 'body_class', 'ag_body_classes' );

/**
 * Fonts — self-hosted (assets/css/fonts.css + assets/fonts/*.woff2).
 *
 * Until Dec 2026 these came from fonts.googleapis.com, which sends every
 * visitor's IP address to Google on page load (a German court, LG Munich,
 * Jan 2022, held that breaches GDPR without consent). Same families and
 * weights as before, served from this server:
 *   Chakra Petch 600/700/700i, IBM Plex Mono 400/400i/600, Permanent Marker,
 *   Alfa Slab One, Oswald 400–700, Inter 400–700, and the Greek fallbacks
 *   Tektur 500–700, Sofia Sans Extra Condensed 500–700, Noto Sans Mono
 *   400/600, Roboto Slab 800 (Chakra Petch, Oswald, IBM Plex Mono and Alfa
 *   Slab One have no Greek glyphs — see the stacks in tailwind.config.js).
 * Only latin, latin-ext and greek subsets are shipped; each @font-face has
 * a unicode-range, so browsers fetch only the subsets a page uses.
 * Regenerate from the @fontsource npm packages if weights change.
 */
function ag_enqueue_fonts() {
	$path = get_theme_file_path( 'assets/css/fonts.css' );
	wp_enqueue_style(
		'ag-fonts',
		get_theme_file_uri( 'assets/css/fonts.css' ),
		array(),
		file_exists( $path ) ? (string) filemtime( $path ) : null
	);
}
add_action( 'wp_enqueue_scripts', 'ag_enqueue_fonts' );

/**
 * Tailwind output. Compiled by `npm run build` from src/input.css into
 * assets/css/tailwind.css — see package.json. WordPress hosting has no
 * Node build step, so this compiled file is committed to the repo like any
 * other asset; running `npm run build` again after editing any .php
 * template or template-parts/ file is a required part of the deploy, not
 * optional tooling.
 */
function ag_enqueue_tailwind() {
	$file = get_theme_file_path( 'assets/css/tailwind.css' );
	wp_enqueue_style(
		'ag-tailwind',
		get_theme_file_uri( 'assets/css/tailwind.css' ),
		array(),
		file_exists( $file ) ? filemtime( $file ) : '0.1.0'
	);
}
add_action( 'wp_enqueue_scripts', 'ag_enqueue_tailwind' );
add_action( 'enqueue_block_editor_assets', 'ag_enqueue_tailwind' );

/**
 * Homepage hero slider script — crossfades between Ground featured images.
 * Only enqueued on the front page; it's a no-op anywhere else anyway, but
 * no reason to ship it on every request.
 */
function ag_enqueue_hero_slider() {
	if ( ! is_front_page() ) {
		return;
	}
	$file = get_theme_file_path( 'assets/js/hero-slider.js' );
	wp_enqueue_script(
		'ag-hero-slider',
		get_theme_file_uri( 'assets/js/hero-slider.js' ),
		array(),
		file_exists( $file ) ? filemtime( $file ) : '0.1.0',
		true
	);
}
add_action( 'wp_enqueue_scripts', 'ag_enqueue_hero_slider' );

/**
 * Hamburger menu toggle for small screens (header.php). Every page.
 */
function ag_enqueue_mobile_menu() {
	$path = get_theme_file_path( 'assets/js/mobile-menu.js' );
	wp_enqueue_script(
		'ag-mobile-menu',
		get_theme_file_uri( 'assets/js/mobile-menu.js' ),
		array(),
		file_exists( $path ) ? (string) filemtime( $path ) : null,
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);
}
add_action( 'wp_enqueue_scripts', 'ag_enqueue_mobile_menu' );

/**
 * Pause button for the header ticker (header.php). Every page.
 */
function ag_enqueue_ticker() {
	$path = get_theme_file_path( 'assets/js/ticker.js' );
	wp_enqueue_script(
		'ag-ticker',
		get_theme_file_uri( 'assets/js/ticker.js' ),
		array(),
		file_exists( $path ) ? (string) filemtime( $path ) : null,
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);
}
add_action( 'wp_enqueue_scripts', 'ag_enqueue_ticker' );

/**
 * Hopping Match Finder — the month/area/tier filter bar, searching the
 * whole upcoming fixture list (not just this weekend — see Weekend Radar
 * below for that). Enqueued only on the front page; localizes the AJAX
 * endpoint + nonce that ag_ajax_filter_fixtures() (below) checks.
 */
function ag_enqueue_match_finder() {
	if ( ! is_front_page() ) {
		return;
	}
	$file = get_theme_file_path( 'assets/js/match-finder.js' );
	wp_enqueue_script(
		'ag-match-finder',
		get_theme_file_uri( 'assets/js/match-finder.js' ),
		array(),
		file_exists( $file ) ? filemtime( $file ) : '0.1.0',
		true
	);
	wp_localize_script( 'ag-match-finder', 'agMatchFinder', array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'ag_filter_fixtures' ),
		'lang'    => ag_lang(),
	) );
}
add_action( 'wp_enqueue_scripts', 'ag_enqueue_match_finder' );

/**
 * Weekend Radar's map — Leaflet (CDN, no API key needed) + radar-map.js,
 * only on the front page. Localizes the AJAX endpoint/nonce for
 * ag_ajax_radar_map() below, and an Attica-wide default center/zoom for
 * the moment before any markers have loaded (or if there are none).
 */
function ag_enqueue_radar_map() {
	if ( ! is_front_page() ) {
		return;
	}
	// Leaflet is NOT enqueued here: radar-map.js loads it itself when the
	// map nears the viewport, so it doesn't weigh on the first paint.
	$file = get_theme_file_path( 'assets/js/radar-map.js' );
	wp_enqueue_script(
		'ag-radar-map',
		get_theme_file_uri( 'assets/js/radar-map.js' ),
		array(),
		file_exists( $file ) ? filemtime( $file ) : '0.1.0',
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);
	wp_localize_script( 'ag-radar-map', 'agRadarMap', array(
		'leafletJs'     => 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js',
		'leafletCss'    => 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css',
		'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
		'nonce'         => wp_create_nonce( 'ag_radar_map' ),
		'lang'          => ag_lang(),
		'i18n'          => ag_js_strings(),
		'defaultCenter' => array( 37.9838, 23.7275 ), // Athens/Attica
		'defaultZoom'   => 10,
	) );
}
add_action( 'wp_enqueue_scripts', 'ag_enqueue_radar_map' );

/**
 * Single Ground page's map — a small static Leaflet pin for this one
 * ground (left column, above the write-up — see single-ground.php).
 * Separate from the homepage's Weekend Radar map above: no AJAX, just one
 * marker at this ground's own ag_lat/ag_lng. Re-registering the 'leaflet'
 * handle here is safe even though ag_enqueue_radar_map() also registers it
 * — WordPress enqueues a given handle once no matter how many functions
 * ask for it. Only enqueued when the ground actually HAS coordinates —
 * some newly-imported grounds don't yet (sit at 0,0) — and single-ground.php
 * mirrors this same check so it never prints an empty map container.
 */
function ag_enqueue_ground_map() {
	if ( ! is_singular( 'ground' ) ) {
		return;
	}

	$lat = get_post_meta( get_the_ID(), 'ag_lat', true );
	$lng = get_post_meta( get_the_ID(), 'ag_lng', true );
	if ( ! $lat || ! $lng ) {
		return;
	}

	wp_enqueue_style( 'leaflet', 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css', array(), '1.9.4' );
	wp_enqueue_script( 'leaflet', 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js', array(), '1.9.4', true );

	$file = get_theme_file_path( 'assets/js/ground-map.js' );
	wp_enqueue_script(
		'ag-ground-map',
		get_theme_file_uri( 'assets/js/ground-map.js' ),
		array( 'leaflet' ),
		file_exists( $file ) ? filemtime( $file ) : '0.1.0',
		true
	);
	wp_localize_script( 'ag-ground-map', 'agGroundMap', array(
		'lat'   => (float) $lat,
		'lng'   => (float) $lng,
		'title' => ag_display_name( get_the_ID() ),
		'zoom'  => 15,
	) );
}
add_action( 'wp_enqueue_scripts', 'ag_enqueue_ground_map' );

/**
 * Custom post type: Ground
 * A physical venue. One ground can host many clubs and many fixtures.
 */
function ag_register_ground_cpt() {
	register_post_type( 'ground', array(
		'labels' => array(
			'name'          => 'Grounds',
			'singular_name' => 'Ground',
			'add_new_item'  => 'Add New Ground',
		),
		'public'       => true,
		'show_in_rest' => true,
		'menu_icon'    => 'dashicons-location-alt',
		'supports'     => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
		'has_archive'  => true,
		'rewrite'      => array( 'slug' => 'grounds' ),
		'template'     => array(
			array( 'core/paragraph', array( 'placeholder' => 'A short description of the ground — who plays here, what it feels like on matchday.' ) ),
		),
	) );

	$ground_meta_fields = array(
		'ag_address'           => 'string',
		'ag_lat'               => 'number',
		'ag_lng'               => 'number',
		'ag_surface'           => 'string',   // grass, artificial_turf, etc. — mirrors the OSM `surface` tag
		'ag_capacity'          => 'integer',
		'ag_length_m'          => 'number',   // pitch length in metres, as published by the union
		'ag_width_m'           => 'number',   // pitch width in metres
		'ag_has_changing_rooms' => 'string', // 'yes' | 'no' — literal strings, not boolean: WP stores a false meta value as '', indistinguishable from unset
		'ag_has_lighting'       => 'string',
		'ag_has_stands'         => 'string',
		'ag_union'             => 'string',   // epsa / epspeir / epsana / epsda / espg / super-league — which body this ground's fixtures come from
		'ag_osm_id'            => 'string',   // OpenStreetMap node/way id, for re-syncing geometry
		'ag_aed_status'        => 'string',   // confirmed | unconfirmed | none-confirmed — never assert "non-compliant"
		'ag_aed_checked_on'    => 'string',   // ISO date of the last verification, shown next to any AED claim
		'ag_name_en'           => 'string',   // English display name — additive only; post_title stays the canonical Greek sync/matching key. See ag_display_name().
	);
	foreach ( $ground_meta_fields as $key => $type ) {
		register_post_meta( 'ground', $key, array(
			'show_in_rest' => true,
			'single'       => true,
			'type'         => $type,
		) );
	}
}
add_action( 'init', 'ag_register_ground_cpt' );

/**
 * Custom post type: Club
 * A team. Has a home ground and belongs to a competition tier.
 */
function ag_register_club_cpt() {
	register_post_type( 'club', array(
		'labels' => array(
			'name'          => 'Clubs',
			'singular_name' => 'Club',
			'add_new_item'  => 'Add New Club',
		),
		'public'       => true,
		'show_in_rest' => true,
		'menu_icon'    => 'dashicons-groups',
		'supports'     => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
		'has_archive'  => true,
		'rewrite'      => array( 'slug' => 'clubs' ),
	) );

	register_post_meta( 'club', 'ag_home_ground_id', array(
		'show_in_rest' => true,
		'single'       => true,
		'type'         => 'integer', // post ID of a `ground`
	) );
	register_post_meta( 'club', 'ag_union', array(
		'show_in_rest' => true,
		'single'       => true,
		'type'         => 'string',
	) );
	register_post_meta( 'club', 'ag_address', array(
		'show_in_rest' => true,
		'single'       => true,
		'type'         => 'string', // club office / contact address — distinct from the ground's own address
	) );
	register_post_meta( 'club', 'ag_email', array(
		'show_in_rest' => true,
		'single'       => true,
		'type'         => 'string',
	) );
	register_post_meta( 'club', 'ag_gga_code', array(
		'show_in_rest' => true,
		'single'       => true,
		'type'         => 'string', // the club's registration code with the Γενική Γραμματεία Αθλητισμού (General Secretariat of Sports), where a union publishes it instead of contact info
	) );
	register_post_meta( 'club', 'ag_name_en', array(
		'show_in_rest' => true,
		'single'       => true,
		'type'         => 'string', // English display name — additive only; post_title stays the canonical Greek sync/matching key. See ag_display_name().
	) );
}
add_action( 'init', 'ag_register_club_cpt' );

/**
 * Display name for a club or ground: its 'ag_name_en' meta when set, else
 * the post's own (Greek) title. 'ag_name_en' is purely additive — the
 * Greek post_title stays canonical for permalinks/slugs and for the
 * title-matching the weekly union-site fixture sync and the CLI importer
 * rely on (see ag-import names-en in inc/class-ag-cli-import.php). Use
 * this everywhere a club or ground name is shown to a visitor.
 */
function ag_display_name( $post_id ) {
	$post_id = (int) $post_id;
	if ( ! $post_id ) {
		return '';
	}
	if ( ag_is_el() ) {
		return get_the_title( $post_id ); // Greek pages: the canonical Greek name.
	}
	$name_en = get_post_meta( $post_id, 'ag_name_en', true );
	return $name_en ? $name_en : get_the_title( $post_id );
}

/**
 * A club's logo — its featured image, rendered at the non-cropped
 * 'ag-club-logo' size — as an <img> tag, or '' if the club has none set.
 * Shared by the clubs archive, the single club page, and the fixture card
 * (which looks up the logo via ag_home_club_id/ag_away_club_id rather than
 * parsing the fixture's "Home vs Away" title).
 */
function ag_club_logo_img( $club_id, $class = '' ) {
	$club_id = (int) $club_id;
	if ( ! $club_id || 'club' !== get_post_type( $club_id ) || ! has_post_thumbnail( $club_id ) ) {
		return '';
	}
	return get_the_post_thumbnail( $club_id, 'ag-club-logo', array(
		'class' => $class,
		'alt'   => esc_attr( ag_display_name( $club_id ) ),
	) );
}

/**
 * Custom post type: Fixture
 * One match. Links two clubs and a ground.
 */
function ag_register_fixture_cpt() {
	register_post_type( 'fixture', array(
		'labels' => array(
			'name'          => 'Fixtures',
			'singular_name' => 'Fixture',
			'add_new_item'  => 'Add New Fixture',
		),
		'public'       => true,
		'show_in_rest' => true,
		'menu_icon'    => 'dashicons-calendar-alt',
		'supports'     => array( 'title', 'custom-fields' ),
		'has_archive'  => true,
		'rewrite'      => array( 'slug' => 'fixtures' ),
	) );

	$fixture_meta_fields = array(
		'ag_kickoff'      => 'string',  // ISO 8601 datetime
		'ag_home_club_id' => 'integer',
		'ag_away_club_id' => 'integer',
		'ag_ground_id'    => 'integer',
		'ag_home_score'   => 'integer',
		'ag_away_score'   => 'integer',
		'ag_status'       => 'string',  // scheduled | live | finished | postponed
		'ag_source'       => 'string',  // which feed/union this came from, for auditing
		'ag_door_price'   => 'string',  // free-text, e.g. "3€ – 5€" or "Free for U16" — gate prices vary too much to force a number
		'ag_vibe_note'    => 'string',  // one or two sentences: what to expect on the terrace
		'ag_transit_note' => 'string',  // how to get there by metro/bus/tram
	);
	foreach ( $fixture_meta_fields as $key => $type ) {
		register_post_meta( 'fixture', $key, array(
			'show_in_rest' => true,
			'single'       => true,
			'type'         => $type,
		) );
	}
}
add_action( 'init', 'ag_register_fixture_cpt' );

/**
 * Custom post type: Campaign
 * An AED fundraising campaign for one ground. Only one Campaign is ever
 * meant to be "live" at a time — see ag_get_active_campaign() — with the
 * next ground picked by visitor vote (ag_aed_votes on the ground CPT,
 * ag_ajax_vote_ground() below) rather than running several campaigns in
 * parallel. The actual donation happens on a third-party crowdfunding
 * platform; ag_embed_code/ag_campaign_url point to that. ag_ground_id can
 * still be empty for a general, not-ground-specific campaign if you ever
 * want one, but the normal case now is one ground, one campaign at a time.
 */
function ag_register_campaign_cpt() {
	register_post_type( 'campaign', array(
		'labels' => array(
			'name'          => 'AED Campaigns',
			'singular_name' => 'Campaign',
			'add_new_item'  => 'Add New Campaign',
		),
		'public'       => true,
		'show_in_rest' => true,
		'menu_icon'    => 'dashicons-heart',
		'supports'     => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
		'has_archive'  => true,
		'rewrite'      => array( 'slug' => 'support' ),
		'template'     => array(
			array( 'core/paragraph', array( 'placeholder' => 'Why this ground needs an AED — two or three sentences, ideally in the club\u2019s own words.' ) ),
		),
	) );

	$campaign_meta_fields = array(
		'ag_ground_id'      => 'integer', // empty/0 = general fund (rare now — see note above)
		'ag_goal_amount'    => 'number',  // fallback progress bar only — see ag_embed_code
		'ag_raised_amount'  => 'number',  // fallback progress bar only — see ag_embed_code
		'ag_currency'       => 'string',  // EUR
		'ag_status'         => 'string',  // active | funded | installed
		'ag_installed_on'   => 'string',  // ISO date, shown in the "funded so far" list once complete
		// ag_embed_code / ag_campaign_url (third-party widget + link) are
		// NOT registered here on purpose — see ag_campaign_embed_metabox()
		// below. register_post_meta()'s default sanitizer for a 'string'
		// field is sanitize_text_field(), which strips tags and would
		// mangle an <iframe>/<script> embed snippet on every save.
	);
	foreach ( $campaign_meta_fields as $key => $type ) {
		register_post_meta( 'campaign', $key, array(
			'show_in_rest' => true,
			'single'       => true,
			'type'         => $type,
		) );
	}
}
add_action( 'init', 'ag_register_campaign_cpt' );

/**
 * AED campaign paused (Dec 2026) until it can be run on a proper legal
 * footing. While paused, /support/ and every single campaign page
 * (both languages) redirect to the homepage with a temporary 302 — so
 * search engines don't drop the URLs for good — and campaigns are left
 * out of site search and the Yoast sitemap. The Campaign posts and the
 * templates stay untouched in wp-admin.
 *
 * To bring it back, switch it off in one place:
 *   add_filter( 'ag_aed_paused', '__return_false' );
 */
function ag_aed_paused() {
	return (bool) apply_filters( 'ag_aed_paused', true );
}

function ag_aed_paused_redirect() {
	if ( ag_aed_paused() && ( is_post_type_archive( 'campaign' ) || is_singular( 'campaign' ) ) ) {
		wp_safe_redirect( home_url( '/' ), 302 ); // TranslatePress keeps /el/ on Greek requests.
		exit;
	}
}
add_action( 'template_redirect', 'ag_aed_paused_redirect' );

function ag_aed_paused_sitemap( $excluded, $post_type ) {
	return ( 'campaign' === $post_type && ag_aed_paused() ) ? true : $excluded;
}
add_filter( 'wpseo_sitemap_exclude_post_type', 'ag_aed_paused_sitemap', 10, 2 );

/**
 * Taxonomy: competition tier.
 * Super League 1, Super League 2, Greek Cup, the four Attica amateur
 * unions' divisions, and the women's top flight — attached to `club`
 * and `fixture` so both can be filtered/queried by tier.
 */
function ag_register_competition_taxonomy() {
	register_taxonomy( 'competition', array( 'club', 'fixture' ), array(
		'labels' => array(
			'name'          => 'Competitions',
			'singular_name' => 'Competition',
		),
		'public'            => true,
		'show_in_rest'      => true,
		'hierarchical'      => true,
		'rewrite'           => array( 'slug' => 'competition' ),
		// Surfaces as its own "League" column on the Fixtures (and Clubs)
		// admin list tables, alongside the league filter dropdown below.
		'show_admin_column' => true,
	) );
}
add_action( 'init', 'ag_register_competition_taxonomy' );

/**
 * Fixtures admin list: filter by league and by kickoff date.
 *
 * Date is free — WordPress adds a "Filter by date" month/year dropdown to
 * every non-attachment post type's admin list automatically, and since a
 * fixture's post_date IS its kickoff (see single-fixture.php and
 * fixture-card.php), that built-in dropdown already groups fixtures by
 * kickoff month with no extra code. The two functions below add the one
 * piece that isn't automatic: a "League" dropdown (the `competition`
 * taxonomy isn't a category/tag, so wp-admin doesn't filter by it on its
 * own) next to that date dropdown, and make sure it actually narrows the
 * list once chosen.
 */
function ag_fixture_competition_filter() {
	$screen = get_current_screen();
	if ( ! $screen || 'fixture' !== $screen->post_type || 'edit' !== $screen->base ) {
		return;
	}

	$selected = isset( $_GET['competition'] ) ? sanitize_title( wp_unslash( $_GET['competition'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter, no state change

	wp_dropdown_categories( array(
		'show_option_all' => 'All leagues',
		'taxonomy'        => 'competition',
		'name'            => 'competition',
		'orderby'         => 'name',
		'selected'        => $selected,
		'hierarchical'    => true,
		'hide_empty'      => true,
		'value_field'     => 'slug',
	) );
}
add_action( 'restrict_manage_posts', 'ag_fixture_competition_filter' );

function ag_fixture_competition_filter_query( $query ) {
	global $pagenow;

	if ( ! is_admin() || 'edit.php' !== $pagenow || ! $query->is_main_query() ) {
		return;
	}

	if ( 'fixture' !== $query->get( 'post_type' ) || empty( $_GET['competition'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter, no state change
		return;
	}

	$query->set( 'tax_query', array(
		array(
			'taxonomy' => 'competition',
			'field'    => 'slug',
			'terms'    => sanitize_title( wp_unslash( $_GET['competition'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		),
	) );
}
add_action( 'pre_get_posts', 'ag_fixture_competition_filter_query' );

/**
 * SEO & social preview tags — meta description, Open Graph, and Twitter
 * Card. When Yoast SEO is active it prints these tags itself, so the
 * theme's own printer stands down (see ag_print_seo_meta_tags()) and
 * ag_seo_description() / ag_seo_image_url() are fed into Yoast instead,
 * as fallbacks for any page where no description/image was set in Yoast.
 */

/**
 * True when Yoast SEO is loaded and handling <head> SEO output.
 */
function ag_yoast_active() {
	return defined( 'WPSEO_VERSION' );
}

/**
 * Yoast: use the theme's per-page description when Yoast has none
 * (no manual meta description and no template). A description typed
 * into Yoast's box always wins.
 */
function ag_yoast_fallback_description( $desc ) {
	if ( '' !== trim( (string) $desc ) ) {
		return $desc;
	}
	return ag_seo_description();
}
add_filter( 'wpseo_metadesc', 'ag_yoast_fallback_description' );
add_filter( 'wpseo_opengraph_desc', 'ag_yoast_fallback_description' );
add_filter( 'wpseo_twitter_description', 'ag_yoast_fallback_description' );

/**
 * Yoast: when a page has no social image of its own (featured image or
 * one set in Yoast), add the theme's fallback — e.g. the home club's
 * crest on a fixture page.
 */
function ag_yoast_fallback_image( $container ) {
	if ( method_exists( $container, 'has_images' ) && $container->has_images() ) {
		return;
	}
	$url = ag_seo_image_url();
	if ( $url && method_exists( $container, 'add_image_by_url' ) ) {
		$container->add_image_by_url( $url );
	}
}
add_action( 'wpseo_add_opengraph_additional_images', 'ag_yoast_fallback_image' );

/**
 * The description text for the current request — one accurate sentence
 * tailored to what's being viewed. Reused for <meta name="description">,
 * og:description, and twitter:description so all three always agree.
 */
function ag_seo_description() {
	if ( is_404() ) {
		return '';
	}

	if ( is_search() ) {
		/* translators: 1: search term, 2: site name */
		return sprintf( __( 'Search results for “%1$s” on %2$s.', 'athens-groundhopper' ), get_search_query(), get_bloginfo( 'name' ) );
	}

	if ( is_singular( 'fixture' ) ) {
		$post_id      = get_the_ID();
		$home_club_id = (int) get_post_meta( $post_id, 'ag_home_club_id', true );
		$away_club_id = (int) get_post_meta( $post_id, 'ag_away_club_id', true );
		$ground_id    = (int) get_post_meta( $post_id, 'ag_ground_id', true );
		$home_name    = $home_club_id ? ag_display_name( $home_club_id ) : '';
		$away_name    = $away_club_id ? ag_display_name( $away_club_id ) : '';
		$ground_name  = $ground_id ? ag_display_name( $ground_id ) : '';
		$terms        = get_the_terms( $post_id, 'competition' );
		$tier         = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '';

		$desc = trim( ag_vs( $home_name, $away_name ) );
		$bits = array_filter( array( $tier, get_the_date( 'j F, H:i', $post_id ) ) );
		if ( $bits ) {
			$desc .= ' — ' . implode( ', ', $bits );
		}
		if ( $ground_name ) {
			/* translators: %s: ground name */
			$desc .= '. ' . sprintf( __( 'At %s.', 'athens-groundhopper' ), $ground_name );
		}
		return $desc;
	}

	if ( is_singular( 'club' ) ) {
		$post_id = get_the_ID();
		$excerpt = get_the_excerpt( $post_id );
		if ( $excerpt ) {
			return wp_strip_all_tags( $excerpt );
		}
		$ground_id = (int) get_post_meta( $post_id, 'ag_home_ground_id', true );
		$ground    = $ground_id ? ag_display_name( $ground_id ) : '';
		return $ground
			/* translators: 1: club name, 2: ground name */
			? sprintf( __( '%1$s — groundhopping guide, fixtures and matchday info. Plays at %2$s.', 'athens-groundhopper' ), ag_display_name( $post_id ), $ground )
			/* translators: %s: club name */
			: sprintf( __( '%s — groundhopping guide, fixtures and matchday info.', 'athens-groundhopper' ), ag_display_name( $post_id ) );
	}

	if ( is_singular( 'ground' ) ) {
		$post_id = get_the_ID();
		$excerpt = get_the_excerpt( $post_id );
		if ( $excerpt ) {
			return wp_strip_all_tags( $excerpt );
		}
		$address = get_post_meta( $post_id, 'ag_address', true );
		return $address
			/* translators: 1: ground name, 2: address */
			? sprintf( __( '%1$s, %2$s — matchday guide: getting there, the terrace, and the area around it.', 'athens-groundhopper' ), ag_display_name( $post_id ), $address )
			/* translators: %s: ground name */
			: sprintf( __( '%s — matchday guide: getting there, the terrace, and the area around it.', 'athens-groundhopper' ), ag_display_name( $post_id ) );
	}

	if ( is_singular( 'campaign' ) ) {
		$excerpt = get_the_excerpt();
		if ( $excerpt ) {
			return wp_strip_all_tags( $excerpt );
		}
		return get_the_title() . ' — ' . __( 'help fund a defibrillator for this ground.', 'athens-groundhopper' );
	}

	if ( is_post_type_archive( 'fixture' ) ) {
		return __( 'Every upcoming match and recent result across Athens & Attica football — Super League down to grassroots amateur leagues and women’s football.', 'athens-groundhopper' );
	}

	if ( is_post_type_archive( 'club' ) ) {
		return __( 'Every club in the Athens Groundhopper guide, from historic refugee clubs to grassroots amateur league sides.', 'athens-groundhopper' );
	}

	if ( is_post_type_archive( 'ground' ) ) {
		return __( 'Every ground in the Athens Groundhopper guide — matchday logistics, transit, and terrace notes.', 'athens-groundhopper' );
	}

	if ( is_singular( 'post' ) ) {
		return wp_strip_all_tags( get_the_excerpt( get_queried_object_id() ) );
	}

	if ( is_home() && ! is_front_page() ) {
		return __( 'Club histories, great days and the people who keep amateur football in Athens going — told from the stands.', 'athens-groundhopper' );
	}

	if ( is_front_page() ) {
		return __( 'The independent Athens football guide: weekend fixtures, grounds and matchday tips, from Super League to amateur and women’s football.', 'athens-groundhopper' );
	}

	if ( is_category() ) {
		$cat_descriptions = array(
			'club-stories' => __( 'The histories of Athens’ amateur clubs: how they started, who keeps them going and what they mean to their neighbourhoods.', 'athens-groundhopper' ),
			'big-moments'  => __( 'Promotions, cup runs and unforgettable matchdays: the big moments of amateur football in Athens.', 'athens-groundhopper' ),
			'grounds'      => __( 'Stories of the grounds where Athens football is played: old terraces, new pitches and the neighbourhoods around them.', 'athens-groundhopper' ),
			'people'       => __( 'The players, coaches, volunteers and fans who keep amateur football in Athens alive.', 'athens-groundhopper' ),
		);
		$cat = get_queried_object();
		if ( $cat && isset( $cat_descriptions[ $cat->slug ] ) ) {
			return $cat_descriptions[ $cat->slug ];
		}
		return __( 'Club histories, great days and the people who keep amateur football in Athens going — told from the stands.', 'athens-groundhopper' );
	}

	if ( is_page( 'contact' ) ) {
		return __( 'Got a fixture, a correction or a story from your local ground? Get in touch with Groundhopping.gr.', 'athens-groundhopper' );
	}

	$legal_descriptions = array(
		'terms'   => __( 'The terms for using Groundhopping.gr, an independent, non-commercial guide to football in Athens.', 'athens-groundhopper' ),
		'privacy' => __( 'How Groundhopping.gr handles personal data: what is collected, why, and your rights under the GDPR.', 'athens-groundhopper' ),
		'cookies' => __( 'Which cookies Groundhopping.gr uses, what they do and how to change your choice.', 'athens-groundhopper' ),
	);
	foreach ( $legal_descriptions as $slug => $legal_desc ) {
		if ( is_page( $slug ) ) {
			return $legal_desc;
		}
	}

	$tagline = get_bloginfo( 'description' );
	return $tagline ? $tagline : get_bloginfo( 'name' );
}

/**
 * og:image / twitter:image URL for the current request, or '' if nothing
 * suitable exists. Falls back featured image → (for a fixture) the home
 * club's crest → the site icon. Never a generic placeholder — absence
 * just omits the image tags rather than stretching a small logo into a
 * 1200×630 slot.
 */
function ag_seo_image_url() {
	if ( is_singular() && has_post_thumbnail() ) {
		$src = wp_get_attachment_image_src( get_post_thumbnail_id(), 'large' );
		if ( $src ) {
			return $src[0];
		}
	}

	if ( is_singular( 'fixture' ) ) {
		$home_club_id = (int) get_post_meta( get_the_ID(), 'ag_home_club_id', true );
		if ( $home_club_id && has_post_thumbnail( $home_club_id ) ) {
			$src = wp_get_attachment_image_src( get_post_thumbnail_id( $home_club_id ), 'large' );
			if ( $src ) {
				return $src[0];
			}
		}
	}

	$site_icon_id = get_option( 'site_icon' );
	if ( $site_icon_id ) {
		$src = wp_get_attachment_image_src( $site_icon_id, 'full' );
		if ( $src ) {
			return $src[0];
		}
	}

	return '';
}

/**
 * Prints <meta name="description">, Open Graph, and Twitter Card tags.
 * Hooked at priority 1 so they land near the top of <head>, ahead of
 * whatever else wp_head() queues.
 */
function ag_print_seo_meta_tags() {
	if ( is_admin() || ag_yoast_active() ) {
		return; // Yoast prints these; see ag_yoast_fallback_description().
	}

	$description = ag_seo_description();
	$image       = ag_seo_image_url();
	$url         = home_url( add_query_arg( null, null ) ); // current URL, query string (e.g. ?view=results) included
	$title       = wp_get_document_title();

	echo "\n<!-- Athens Groundhopper: SEO & social preview tags -->\n";

	if ( $description ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
	}

	printf( '<meta property="og:type" content="website">' . "\n" );
	printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
	printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
	if ( $description ) {
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $description ) );
	}
	printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
	if ( $image ) {
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
	}

	printf( '<meta name="twitter:card" content="%s">' . "\n", esc_attr( $image ? 'summary_large_image' : 'summary' ) );
	printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
	if ( $description ) {
		printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $description ) );
	}
	if ( $image ) {
		printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $image ) );
	}
}
add_action( 'wp_head', 'ag_print_seo_meta_tags', 1 );

/**
 * A club as a schema.org SportsTeam, for ag_print_fixture_jsonld()'s
 * homeTeam/awayTeam.
 */
function ag_fixture_jsonld_team( $club_id ) {
	$team = array(
		'@type' => 'SportsTeam',
		'name'  => ag_display_name( $club_id ),
		'url'   => get_permalink( $club_id ),
	);
	if ( has_post_thumbnail( $club_id ) ) {
		$src = wp_get_attachment_image_src( get_post_thumbnail_id( $club_id ), 'large' );
		if ( $src ) {
			$team['logo'] = $src[0];
		}
	}
	return $team;
}

/**
 * SportsEvent JSON-LD for a single fixture. Reuses ag_seo_description()
 * and ag_seo_image_url() so the schema always agrees with the page's own
 * meta description and social image, rather than drifting out of sync as
 * a second, hand-maintained copy would.
 *
 * ag_door_price is free text ("Free for U16", "3€ – 5€") far more often
 * than a clean single number, and schema.org's Offer has no honest way
 * to represent a range or a conditional price — so it's only turned into
 * an Offer when it's unambiguously one number; anything else is left out
 * rather than guessed at.
 */
function ag_print_fixture_jsonld() {
	if ( ! is_singular( 'fixture' ) ) {
		return;
	}

	$post_id      = get_the_ID();
	$home_club_id = (int) get_post_meta( $post_id, 'ag_home_club_id', true );
	$away_club_id = (int) get_post_meta( $post_id, 'ag_away_club_id', true );
	$ground_id    = (int) get_post_meta( $post_id, 'ag_ground_id', true );
	$status       = get_post_meta( $post_id, 'ag_status', true );
	$door_price   = get_post_meta( $post_id, 'ag_door_price', true );

	$home_name = $home_club_id ? ag_display_name( $home_club_id ) : '';
	$away_name = $away_club_id ? ag_display_name( $away_club_id ) : '';

	if ( ! $home_name || ! $away_name ) {
		return; // Not enough to honestly describe a match.
	}

	$data = array(
		'@context'            => 'https://schema.org',
		'@type'               => 'SportsEvent',
		'name'                => $home_name . ' vs ' . $away_name,
		'startDate'           => get_the_date( 'c', $post_id ),
		'eventStatus'         => 'postponed' === $status
			? 'https://schema.org/EventPostponed'
			: 'https://schema.org/EventScheduled',
		'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
		'description'         => ag_seo_description(),
		'url'                 => get_permalink( $post_id ),
	);

	$image = ag_seo_image_url();
	if ( $image ) {
		$data['image'] = array( $image );
	}

	if ( $ground_id ) {
		$address = get_post_meta( $ground_id, 'ag_address', true );
		$lat     = get_post_meta( $ground_id, 'ag_lat', true );
		$lng     = get_post_meta( $ground_id, 'ag_lng', true );

		$place = array(
			'@type' => 'Place',
			'name'  => ag_display_name( $ground_id ),
		);
		if ( $address ) {
			$place['address'] = $address;
		}
		if ( '' !== $lat && '' !== $lng ) {
			$place['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => (float) $lat,
				'longitude' => (float) $lng,
			);
		}
		$data['location'] = $place;
	}

	if ( $home_club_id ) {
		$data['homeTeam'] = ag_fixture_jsonld_team( $home_club_id );
	}
	if ( $away_club_id ) {
		$data['awayTeam'] = ag_fixture_jsonld_team( $away_club_id );
	}

	if ( $door_price && preg_match( '/^\s*€?\s*(\d+(?:[.,]\d+)?)\s*€?\s*$/u', $door_price, $m ) ) {
		$data['offers'] = array(
			'@type'         => 'Offer',
			'price'         => str_replace( ',', '.', $m[1] ),
			'priceCurrency' => 'EUR',
			'availability'  => 'https://schema.org/InStock',
			'url'           => get_permalink( $post_id ),
		);
	}

	echo "\n<!-- Athens Groundhopper: fixture structured data -->\n";
	// JSON_UNESCAPED_SLASHES deliberately omitted: default slash-escaping
	// turns any "</script>" that ever ended up in a string value (a vibe
	// note, say) into the harmless "<\/script>", so this can't be used to
	// break out of the surrounding <script> tag.
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'ag_print_fixture_jsonld' );

/**
 * WP-CLI content importer (wp ag-import grounds/clubs/fixtures/campaigns).
 * Guarded inside the required file too, but checking here as well means
 * the file is never even opened on a normal web request.
 */
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once get_theme_file_path( 'inc/class-ag-cli-import.php' );
}

/**
 * Weekly fixture sync from the union sites (EPSA, EPS Piraeus, EPSDA).
 * Loaded on every request because WP-Cron runs it; also adds the
 * `wp ag-sync fixtures` / `wp ag-sync status` commands under WP-CLI.
 */
require_once get_theme_file_path( 'inc/class-ag-fixture-sync.php' );

/**
 * Tools → Groundhopping Sync: upload CSVs and run the union sync from
 * wp-admin, for hosting without SSH / WP-CLI. Admin only.
 */
if ( is_admin() ) {
	require_once get_theme_file_path( 'inc/class-ag-admin-sync.php' );
}

/**
 * Fixture convention: a fixture's post_date IS its kickoff time (set it
 * when creating the post), and its post_title is "Home Club vs Away Club".
 * That lets the_title() / the_date() display a fixture correctly with no
 * extra fields. ag_kickoff meta stays in sync for API/export use, but
 * templates should read post_date, not the meta field.
 *
 * Query-arg helpers (classic-theme replacement for the old
 * query_loop_block_query_vars filter): call these into `new WP_Query()`
 * directly in a template, e.g.
 *   new WP_Query( ag_upcoming_fixtures_args( array( 'posts_per_page' => 3 ) ) )
 */
function ag_upcoming_fixtures_args( $extra = array() ) {
	$defaults = array(
		'post_type'      => 'fixture',
		'posts_per_page' => 6,
		'orderby'        => 'date',
		'order'          => 'ASC',
		'date_query'     => array(
			array(
				'after'     => 'today',
				'inclusive' => true,
			),
		),
	);
	return array_merge( $defaults, $extra );
}

/**
 * Fixtures archive (archive-fixture.php): toggles the main query between
 * "Upcoming" (default — kickoff today or later, soonest first) and
 * "Results" (kickoff before today, most recent first) via a ?view=
 * query string. Same today-is-the-dividing-line convention as
 * ag_upcoming_fixtures_args(), just reversible. This is date-based, not
 * ag_status-based, so a postponed fixture whose original kickoff has
 * already passed falls into Results rather than Upcoming — rare enough,
 * and closer to "what happened" than "what's coming up", to leave as is.
 */
function ag_fixture_archive_query( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'fixture' ) ) {
		return;
	}

	$view = ( isset( $_GET['view'] ) && 'results' === $_GET['view'] ) ? 'results' : 'upcoming'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view toggle, no state change

	if ( 'results' === $view ) {
		$query->set( 'order', 'DESC' );
		$query->set( 'date_query', array(
			array(
				'before'    => 'today',
				'inclusive' => false,
			),
		) );
	} else {
		$query->set( 'order', 'ASC' );
		$query->set( 'date_query', array(
			array(
				'after'     => 'today',
				'inclusive' => true,
			),
		) );
	}

	$query->set( 'orderby', 'date' );
	$query->set( 'posts_per_page', 12 );
}
add_action( 'pre_get_posts', 'ag_fixture_archive_query' );

/**
 * Search template (search.php): restricts the main query/loop to Fixtures
 * only, by far the largest and most naturally paginated content type here
 * (a popular club can appear in hundreds of them). Matching Clubs,
 * Grounds, Campaigns, Posts and Pages are fetched separately in
 * search.php — capped, unpaginated — specifically so one of those is
 * never buried behind several pages of matching fixtures.
 */
function ag_search_query( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
		return;
	}
	$query->set( 'post_type', array( 'fixture' ) );
	$query->set( 'posts_per_page', 12 );
}
add_action( 'pre_get_posts', 'ag_search_query' );

/**
 * The upcoming weekend — the next Saturday on/after today, and the Sunday
 * right after it, both at midnight site time. If today IS Saturday, that's
 * today; this is deliberately not special-cased further (a Sunday visitor
 * sees next weekend, not "the rest of today"). Powers Weekend Radar's map —
 * see ag_ajax_radar_map() below.
 *
 * @return array{saturday: DateTimeImmutable, sunday: DateTimeImmutable}
 */
function ag_upcoming_weekend_range() {
	$now                 = current_datetime();
	$iso_day_of_week      = (int) $now->format( 'N' ); // 1 (Mon) .. 7 (Sun)
	$days_until_saturday = ( 6 - $iso_day_of_week + 7 ) % 7;
	$saturday            = $now->setTime( 0, 0, 0 )->modify( "+{$days_until_saturday} days" );
	return array(
		'saturday' => $saturday,
		'sunday'   => $saturday->modify( '+1 day' ),
	);
}

/**
 * Human-readable label for a weekend range, e.g. "Sat 7 Nov – Sun 8 Nov".
 */
function ag_weekend_label( $weekend = null ) {
	$weekend = $weekend ?: ag_upcoming_weekend_range();
	return wp_date( 'D j M', $weekend['saturday']->getTimestamp() ) . ' – ' . wp_date( 'D j M', $weekend['sunday']->getTimestamp() );
}

/**
 * A ground's own AED campaign(s) — scoped by ag_ground_id meta.
 */
function ag_ground_campaign_args( $ground_id, $extra = array() ) {
	$defaults = array(
		'post_type'      => 'campaign',
		'posts_per_page' => 1,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'key'   => 'ag_ground_id',
				'value' => (int) $ground_id,
				'type'  => 'NUMERIC',
			),
		),
	);
	return array_merge( $defaults, $extra );
}

/**
 * Helper: format a EUR amount consistently across templates.
 */
function ag_format_eur( $amount ) {
	return '€' . number_format_i18n( (float) $amount, 0 );
}

/**
 * Helper: human-readable union name from its short code (as stored in
 * ag_union meta, and used as the taxonomy's top-level "union" term name).
 * One place to keep this mapping so the importer and templates agree.
 */
function ag_union_label( $code ) {
	$labels = array(
		'epsa'         => __( 'EPSA Athens', 'athens-groundhopper' ),
		'epspeir'      => __( 'EPS Piraeus', 'athens-groundhopper' ),
		'epsana'       => __( 'EPSANA (East Attica)', 'athens-groundhopper' ),
		'epsda'        => __( 'EPSDA (West Attica)', 'athens-groundhopper' ),
		'espg'         => __( 'ESPG (Women’s)', 'athens-groundhopper' ),
		'superleague1' => __( 'Super League 1', 'athens-groundhopper' ),
		'superleague2' => __( 'Super League 2', 'athens-groundhopper' ),
		'gammaethniki' => __( 'Gamma Ethniki', 'athens-groundhopper' ),
	);
	return $labels[ $code ] ?? strtoupper( $code );
}

/**
 * Helper: safe AED status label. Never renders an unverified ground as
 * "non-compliant" — see the sourcing research's legal caveat.
 */
function ag_aed_status_label( $status ) {
	switch ( $status ) {
		case 'confirmed':
			return __( 'AED confirmed on site', 'athens-groundhopper' );
		case 'none-confirmed':
			return __( 'No AED confirmed on site', 'athens-groundhopper' );
		default:
			return __( 'AED status unverified', 'athens-groundhopper' );
	}
}

/**
 * Helper: colour + label for a fixture's competition tag pill, keyed by
 * the `competition` taxonomy term SLUG. Add a case here for every
 * competition tier you create in wp-admin; unknown or unset slugs fall back
 * to a neutral zinc pill rather than guessing a colour.
 *
 * Women's football (any slug containing "women" or "wfl") always gets the
 * wfl-purple treatment regardless of tier, so a new women's competition
 * doesn't need its own case added here.
 */
function ag_competition_pill_classes( $term_slug ) {
	if ( false !== strpos( $term_slug, 'women' ) || false !== strpos( $term_slug, 'wfl' ) ) {
		return 'bg-wfl-purple text-white';
	}

	switch ( $term_slug ) {
		case 'epsa':
		case 'epspeir':
		case 'epsana':
		case 'epsda':
			return 'bg-spray-neon text-black'; // amateur / non-league
		case 'gamma-ethniki':
		case 'super-league-1':
		case 'super-league-2':
			return 'bg-amf-red-deep text-white'; // pro / semi-pro tiers
		default:
			return 'bg-zinc-800 text-zinc-300';
	}
}

/**
 * Label for a fixture's ag_status, for the single fixture page. 'scheduled'
 * (the default, unremarkable state — most fixtures, most of the time)
 * returns '' so an ordinary upcoming match shows no badge at all; only the
 * three states worth calling out get one.
 */
function ag_fixture_status_label( $status ) {
	switch ( $status ) {
		case 'live':
			return __( 'Live now', 'athens-groundhopper' );
		case 'finished':
			return __( 'Full time', 'athens-groundhopper' );
		case 'postponed':
			return __( 'Postponed', 'athens-groundhopper' );
		default:
			return '';
	}
}

/**
 * Pill colour for the same status. 'status-live' is the hot-pink token
 * reserved in tailwind.config.js for exactly this — distinct from amf-red so
 * "live" never reads as just another competition-tier colour.
 */
function ag_fixture_status_classes( $status ) {
	switch ( $status ) {
		case 'live':
			return 'bg-status-live text-white animate-pulse';
		case 'finished':
			return 'bg-zinc-700 text-zinc-200';
		case 'postponed':
			return 'bg-amf-red-deep text-white';
		default:
			return '';
	}
}

/**
 * A fixture's broad tier — 'international' | 'sl1' | 'sl2' | 'gamma-ethniki'
 * | 'non-league' | 'womens' | '' (untagged) — for the Match Finder's tier
 * pills. Derived from the TOP-LEVEL ancestor of the fixture's `competition`
 * term(s), not the term's own slug: the fixture sync tags a fixture with
 * the DIVISION term only (e.g. "Α Κατηγορία 1ος Όμιλος"), whose own slug
 * says nothing about tier — its parent's slug (epsa/epspeir/epsana/epsda)
 * does. A fixture with no competition term at all returns '', which only
 * shows up when no tier pill is selected.
 *
 * 'international' is the fallback for anything that isn't a recognised
 * domestic tier or women's football — Champions League, Europa League, or
 * any other continental/international competition term, present or future.
 */
function ag_fixture_tier( $post_id ) {
	// Includes legacy/duplicate area-taxonomy roots from earlier import
	// generations (eps-athens/eps-pireaus/eps-east-athens/epsda-2) alongside
	// the canonical epsa/epspeir/epsana/epsda — a fixture tagged under either
	// one is still amateur football, and must not leak into 'international'.
	static $amateur_unions = array(
		'epsa',
		'epspeir',
		'epsana',
		'epsda',
		'epsda-2',
		'eps-athens',
		'eps-pireaus',
		'eps-east-athens',
	);

	$terms = get_the_terms( $post_id, 'competition' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}

	$top = $terms[0];
	while ( $top->parent ) {
		$parent = get_term( $top->parent, 'competition' );
		if ( ! $parent || is_wp_error( $parent ) ) {
			break;
		}
		$top = $parent;
	}

	if ( 'espg' === $top->slug || false !== strpos( $top->slug, 'women' ) || false !== strpos( $top->slug, 'wfl' ) ) {
		return 'womens';
	}
	if ( in_array( $top->slug, $amateur_unions, true ) ) {
		return 'non-league';
	}
	switch ( $top->slug ) {
		case 'super-league-1':
			return 'sl1';
		case 'super-league-2':
			return 'sl2';
		case 'gamma-ethniki':
			return 'gamma-ethniki';
		default:
			return 'international';
	}
}

/**
 * Hopping Match Finder — AJAX endpoint behind the homepage filter bar
 * (month / area / tier pills). Re-runs ag_upcoming_fixtures_args() with the
 * filters layered on and returns fixture-card markup for
 * assets/js/match-finder.js to swap into #ag-finder-results — this tool's
 * OWN results grid, separate from Weekend Radar's map. Public (nopriv):
 * this is just matchday data.
 *
 * - month: one calendar month ("YYYY-MM"), replacing the default "today
 *   onward" window with the whole month (past days included — picking a
 *   month is a deliberate browse, not necessarily a search for what's next).
 * - area: one of the amateur union codes (epsa/epspeir/epsana/epsda) —
 *   resolved to that union's Grounds, then to fixtures played at one of
 *   them, since a Fixture itself has no area/union field of its own.
 * - tiers[]: zero or more of international/sl1/sl2/gamma-ethniki/non-league/
 *   womens, OR'd together via ag_fixture_tier(); zero selected = no tier
 *   restriction.
 */
function ag_ajax_filter_fixtures() {
	check_ajax_referer( 'ag_filter_fixtures', 'nonce' );
	ag_ajax_apply_language();

	$month = isset( $_POST['month'] ) ? sanitize_text_field( wp_unslash( $_POST['month'] ) ) : '';
	$area  = isset( $_POST['area'] ) ? sanitize_text_field( wp_unslash( $_POST['area'] ) ) : '';
	$tiers = isset( $_POST['tiers'] ) ? array_filter( array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['tiers'] ) ) ) : array();

	$args = ag_upcoming_fixtures_args( array(
		'posts_per_page' => 100,
		'fields'         => 'ids',
	) );

	if ( $month && preg_match( '/^\d{4}-\d{2}$/', $month ) ) {
		$args['date_query'] = array(
			array(
				'year'  => (int) substr( $month, 0, 4 ),
				'month' => (int) substr( $month, 5, 2 ),
			),
		);
	}

	$known_unions = array( 'epsa', 'epspeir', 'epsana', 'epsda' );
	if ( $area && in_array( $area, $known_unions, true ) ) {
		$ground_ids = get_posts( array(
			'post_type'      => 'ground',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => 'ag_union', 'value' => $area ),
			),
		) );
		$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'key'     => 'ag_ground_id',
				'value'   => $ground_ids ?: array( 0 ),
				'compare' => 'IN',
			),
		);
	}

	$matched = array();
	foreach ( get_posts( $args ) as $id ) {
		if ( $tiers && ! in_array( ag_fixture_tier( $id ), $tiers, true ) ) {
			continue;
		}
		$matched[] = $id;
	}

	ob_start();
	if ( $matched ) {
		?>
		<div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3 auto-rows-fr">
			<?php foreach ( $matched as $ag_id ) : ?>
				<?php get_template_part( 'template-parts/fixture-card', null, array( 'post_id' => $ag_id ) ); ?>
			<?php endforeach; ?>
		</div>
		<?php
	} else {
		?>
		<p class="text-sm text-zinc-400 border border-dashed border-zinc-700 p-6">
			<?php esc_html_e( 'No fixtures match those filters right now. Try a different month, area or tier.', 'athens-groundhopper' ); ?>
		</p>
		<?php
	}

	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
add_action( 'wp_ajax_ag_filter_fixtures', 'ag_ajax_filter_fixtures' );
add_action( 'wp_ajax_nopriv_ag_filter_fixtures', 'ag_ajax_filter_fixtures' );

/**
 * Weekend Radar's map — AJAX endpoint behind the Saturday/Sunday toggle.
 * Finds every fixture within ag_upcoming_weekend_range() (narrowed to just
 * the selected day(s)), groups them by Ground — a ground with two fixtures
 * gets one pin listing both — and returns each ground's coordinates +
 * fixture list for assets/js/radar-map.js to plot with Leaflet. A fixture
 * with no ground, or whose ground has no ag_lat/ag_lng yet, can't be
 * plotted; it's counted separately (unmapped_count) so the map's caption
 * can say so rather than silently dropping it. Public (nopriv): matchday
 * data. Selecting neither day returns no markers without even querying.
 */
function ag_ajax_radar_map() {
	check_ajax_referer( 'ag_radar_map', 'nonce' );
	ag_ajax_apply_language();

	$days = isset( $_POST['days'] )
		? array_values( array_intersect(
			array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['days'] ) ),
			array( 'saturday', 'sunday' )
		) )
		: array();

	$weekend = ag_upcoming_weekend_range();

	if ( ! $days ) {
		wp_send_json_success( array(
			'markers'        => array(),
			'unmapped_count' => 0,
			'total_count'    => 0,
			'weekend'        => ag_weekend_label( $weekend ),
		) );
	}

	$want_saturday = in_array( 'saturday', $days, true );
	$want_sunday   = in_array( 'sunday', $days, true );

	if ( $want_saturday && $want_sunday ) {
		$start = $weekend['saturday'];
		$end   = $weekend['sunday']->setTime( 23, 59, 59 );
	} elseif ( $want_saturday ) {
		$start = $weekend['saturday'];
		$end   = $weekend['saturday']->setTime( 23, 59, 59 );
	} else {
		$start = $weekend['sunday'];
		$end   = $weekend['sunday']->setTime( 23, 59, 59 );
	}

	$ids = get_posts( array(
		'post_type'      => 'fixture',
		'post_status'    => 'publish',
		'posts_per_page' => 200,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'orderby'        => 'date',
		'order'          => 'ASC',
		'date_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'after'     => $start->format( 'Y-m-d H:i:s' ),
				'before'    => $end->format( 'Y-m-d H:i:s' ),
				'inclusive' => true,
			),
		),
	) );

	$by_ground      = array();
	$unmapped_count = 0;

	foreach ( $ids as $id ) {
		$ground_id = (int) get_post_meta( $id, 'ag_ground_id', true );
		$lat       = $ground_id ? get_post_meta( $ground_id, 'ag_lat', true ) : '';
		$lng       = $ground_id ? get_post_meta( $ground_id, 'ag_lng', true ) : '';

		if ( ! $ground_id || '' === $lat || '' === $lng ) {
			++$unmapped_count;
			continue;
		}

		if ( ! isset( $by_ground[ $ground_id ] ) ) {
			$by_ground[ $ground_id ] = array(
				'groundId'   => $ground_id,
				'groundName' => ag_display_name( $ground_id ),
				'groundUrl'  => get_permalink( $ground_id ),
				'lat'        => (float) $lat,
				'lng'        => (float) $lng,
				'fixtures'   => array(),
			);
		}

		$fixture_home_id   = (int) get_post_meta( $id, 'ag_home_club_id', true );
		$fixture_away_id   = (int) get_post_meta( $id, 'ag_away_club_id', true );
		$fixture_home_name = $fixture_home_id ? ag_display_name( $fixture_home_id ) : '';
		$fixture_away_name = $fixture_away_id ? ag_display_name( $fixture_away_id ) : '';
		$fixture_title     = ( $fixture_home_name && $fixture_away_name )
			? ag_vs( $fixture_home_name, $fixture_away_name )
			: get_the_title( $id );

		$by_ground[ $ground_id ]['fixtures'][] = array(
			'title'     => $fixture_title,
			'url'       => get_permalink( $id ),
			'kickoff'   => ag_kickoff_short( $id ), // post_date IS kickoff, by convention
			'doorPrice' => get_post_meta( $id, 'ag_door_price', true ),
		);
	}

	wp_send_json_success( array(
		'markers'        => array_values( $by_ground ),
		'unmapped_count' => $unmapped_count,
		'total_count'    => count( $ids ),
		'weekend'        => ag_weekend_label( $weekend ),
	) );
}
add_action( 'wp_ajax_ag_radar_map', 'ag_ajax_radar_map' );
add_action( 'wp_ajax_nopriv_ag_radar_map', 'ag_ajax_radar_map' );

register_post_meta('fixture', 'match_date', ['show_in_rest' => true, 'single' => true, 'type' => 'string']);
register_post_meta('fixture', 'match_time', ['show_in_rest' => true, 'single' => true, 'type' => 'string']);
register_post_meta('fixture', 'home_team_name', ['show_in_rest' => true, 'single' => true, 'type' => 'string']);
register_post_meta('fixture', 'away_team_name', ['show_in_rest' => true, 'single' => true, 'type' => 'string']);
register_post_meta('fixture', 'ground_name', ['show_in_rest' => true, 'single' => true, 'type' => 'string']);
register_post_meta('fixture', 'source_url', ['show_in_rest' => true, 'single' => true, 'type' => 'string']);

/**
 * ============================================================
 * Single-active-campaign AED fund
 * ============================================================
 *
 * The site runs ONE AED campaign at a time rather than several in
 * parallel. ag_get_active_campaign() below is the single source of truth
 * for which one that is — archive-campaign.php (/support/), front-page.php
 * and single-campaign.php all call it instead of each doing their own
 * query. Which ground gets the NEXT campaign is picked directly by whoever
 * runs the site (creating the Campaign post for it, and moving the
 * previous one to funded/installed) — there's no visitor-facing voting;
 * an earlier version of this had one, but the ag_aed_status data wasn't
 * reliable enough yet to safely tell visitors which grounds still need one.
 */

/**
 * The one Campaign currently considered "live": the most recently created
 * Campaign post whose status is neither funded nor installed. Status
 * empty/unset counts as active too (matches the existing convention in
 * template-parts/campaign-progress.php). Returns null if every campaign
 * created so far is already funded/installed (nothing currently running)
 * or none exist yet.
 */
function ag_get_active_campaign() {
	$posts = get_posts( array(
		'post_type'      => 'campaign',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'no_found_rows'  => true,
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'key'     => 'ag_status',
				'value'   => array( 'funded', 'installed' ),
				'compare' => 'NOT IN',
			),
		),
	) );

	return $posts ? $posts[0] : null;
}

/**
 * Most recently completed campaigns (funded or installed), for a short
 * "previously funded" list on /support/ — a track record is part of the
 * transparency pitch, not just the live widget.
 */
function ag_get_completed_campaigns( $limit = 6 ) {
	return get_posts( array(
		'post_type'      => 'campaign',
		'post_status'    => 'publish',
		'posts_per_page' => $limit,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'no_found_rows'  => true,
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'key'     => 'ag_status',
				'value'   => array( 'funded', 'installed' ),
				'compare' => 'IN',
			),
		),
	) );
}

/**
 * Classic metabox for a Campaign's third-party embed fields. Deliberately
 * NOT handled via register_post_meta()'s REST sanitization (see the note
 * above $campaign_meta_fields) — ag_embed_code needs to survive as raw
 * HTML (an <iframe> or <script> snippet from whichever crowdfunding/
 * donation platform was chosen), so it's saved via a plain save_post hook
 * behind an edit_post capability check instead, the same trust level as
 * editing the post's own content.
 */
function ag_campaign_embed_metabox() {
	add_meta_box(
		'ag_campaign_embed',
		'Third-party donation widget',
		'ag_render_campaign_embed_metabox',
		'campaign',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'ag_campaign_embed_metabox' );

function ag_render_campaign_embed_metabox( $post ) {
	wp_nonce_field( 'ag_save_campaign_embed', 'ag_campaign_embed_nonce' );
	$embed_code   = get_post_meta( $post->ID, 'ag_embed_code', true );
	$campaign_url = get_post_meta( $post->ID, 'ag_campaign_url', true );
	?>
	<p>
		<label for="ag_campaign_url"><strong>Campaign URL</strong></label><br>
		<input type="url" id="ag_campaign_url" name="ag_campaign_url" class="widefat"
			value="<?php echo esc_attr( $campaign_url ); ?>"
			placeholder="https://opencollective.com/your-campaign">
		<span class="description">Link to this campaign&#8217;s page on the crowdfunding/donation platform. Shown as a clear &#8220;view it there&#8221; link next to the widget.</span>
	</p>
	<p>
		<label for="ag_embed_code"><strong>Embed code</strong></label><br>
		<textarea id="ag_embed_code" name="ag_embed_code" rows="6" class="widefat"
			placeholder="&lt;iframe src=&quot;...&quot;&gt;&lt;/iframe&gt;"><?php echo esc_textarea( $embed_code ); ?></textarea>
		<span class="description">Paste the platform&#8217;s embeddable progress/donate widget. Shown instead of the built-in progress bar once filled in. Saved as-is (not stripped) — only paste code from a platform you actually trust.</span>
	</p>
	<?php
}

function ag_save_campaign_embed_metabox( $post_id ) {
	if ( ! isset( $_POST['ag_campaign_embed_nonce'] ) || ! wp_verify_nonce( $_POST['ag_campaign_embed_nonce'], 'ag_save_campaign_embed' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( isset( $_POST['ag_campaign_url'] ) ) {
		update_post_meta( $post_id, 'ag_campaign_url', esc_url_raw( wp_unslash( $_POST['ag_campaign_url'] ) ) );
	}
	if ( isset( $_POST['ag_embed_code'] ) ) {
		update_post_meta( $post_id, 'ag_embed_code', wp_unslash( $_POST['ag_embed_code'] ) );
	}
}
add_action( 'save_post_campaign', 'ag_save_campaign_embed_metabox' );
