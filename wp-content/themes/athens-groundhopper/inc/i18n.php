<?php
/**
 * Bilingual (EN / EL) support.
 *
 * How the two languages fit together:
 * - TranslatePress owns the URLs and the language switch: English is the
 *   default (no prefix), Greek lives under /el/. On a /el/ request it sets
 *   the WordPress locale to `el`.
 * - Every hard-coded string in this theme goes through __() / esc_html_e()
 *   with the 'athens-groundhopper' text domain. The Greek translations ship
 *   with the theme in languages/el.po (+ compiled el.mo), so they're in the
 *   repo, version-controlled, and deploy with the theme — not stored in the
 *   TranslatePress database.
 * - Club and ground names: ag_display_name() returns the canonical Greek
 *   post_title on Greek pages and the ag_name_en meta on English pages.
 * - Free-text content typed into posts (ground descriptions, vibe/transit
 *   notes, customised hero slide copy) is translated the usual
 *   TranslatePress way: Translate Site → click the text.
 *
 * To add/change a translation: edit languages/el.po (Poedit or any text
 * editor) and recompile el.mo — see languages/README.md.
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ag_load_textdomain() {
	load_theme_textdomain( 'athens-groundhopper', get_template_directory() . '/languages' );
}
add_action( 'after_setup_theme', 'ag_load_textdomain' );

/**
 * True when the current request renders in Greek.
 */
function ag_is_el() {
	return 0 === strpos( (string) get_locale(), 'el' );
}

/**
 * Two-letter language code of the current request ('el' or 'en').
 */
function ag_lang() {
	return ag_is_el() ? 'el' : 'en';
}

/**
 * admin-ajax.php requests carry no /el/ prefix, so the front-end JS sends
 * the page's language along as `ag_lang` and every AJAX handler that
 * renders visitor-facing text calls this first. Also makes permalinks in
 * the returned HTML/JSON point at the Greek URLs.
 */
function ag_ajax_apply_language() {
	$lang = isset( $_REQUEST['ag_lang'] ) ? sanitize_key( wp_unslash( $_REQUEST['ag_lang'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- language hint only; callers verify their own nonce
	if ( 'el' !== $lang ) {
		return;
	}
	switch_to_locale( 'el' );
	// switch_to_locale() is a no-op when TranslatePress has already set
	// the locale for this AJAX request, which leaves the day/month names
	// built at bootstrap in English. Rebuild them in Greek explicitly.
	load_default_textdomain( 'el' );
	$GLOBALS['wp_locale'] = new WP_Locale(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	load_theme_textdomain( 'athens-groundhopper', get_template_directory() . '/languages' );
	add_filter( 'post_type_link', 'ag_lang_url', 99 );
	add_filter( 'post_link', 'ag_lang_url', 99 );
	add_filter( 'page_link', 'ag_lang_url', 99 );
	add_filter( 'post_type_archive_link', 'ag_lang_url', 99 );
}

/**
 * The Greek (/el/) version of a site URL, via TranslatePress's own URL
 * converter. Returns the URL unchanged when TranslatePress isn't active or
 * the URL is already Greek.
 */
function ag_lang_url( $url ) {
	if ( ! class_exists( 'TRP_Translate_Press' ) ) {
		return $url;
	}
	$trp       = TRP_Translate_Press::get_trp_instance();
	$converter = $trp ? $trp->get_component( 'url_converter' ) : null;
	if ( ! $converter || ! method_exists( $converter, 'get_url_for_language' ) ) {
		return $url;
	}
	return $converter->get_url_for_language( 'el', $url, '' );
}

/**
 * Inline SVG flags for the language switcher (no image requests, sharp at
 * any size, and they render the same on every OS — emoji flags show up as
 * plain "GB"/"GR" letters on Windows).
 */
function ag_flag_svg( $lang ) {
	if ( 'el' === $lang ) {
		// Greece: 9 stripes, white cross on blue canton.
		return '<svg viewBox="0 0 27 18" aria-hidden="true" focusable="false" class="block w-full h-full">'
			. '<rect width="27" height="18" fill="#0D5EAF"/>'
			. '<path d="M0 3h27M0 7h27M0 11h27M0 15h27" stroke="#fff" stroke-width="2"/>'
			. '<rect width="10" height="10" fill="#0D5EAF"/>'
			. '<path d="M5 0v10M0 5h10" stroke="#fff" stroke-width="2"/>'
			. '</svg>';
	}
	// United Kingdom.
	return '<svg viewBox="0 0 60 30" aria-hidden="true" focusable="false" class="block w-full h-full" preserveAspectRatio="xMidYMid slice">'
		. '<clipPath id="ag-uk-t"><path d="M30 15h30v15zv15H0zH0V0zV0h30z"/></clipPath>'
		. '<path d="M0 0v30h60V0z" fill="#012169"/>'
		. '<path d="M0 0l60 30m0-30L0 30" stroke="#fff" stroke-width="6"/>'
		. '<path d="M0 0l60 30m0-30L0 30" clip-path="url(#ag-uk-t)" stroke="#C8102E" stroke-width="4"/>'
		. '<path d="M30 0v30M0 15h60" stroke="#fff" stroke-width="10"/>'
		. '<path d="M30 0v30M0 15h60" stroke="#C8102E" stroke-width="6"/>'
		. '</svg>';
}

/**
 * Flag switcher (English / Greek) for the current page. Uses
 * TranslatePress's public trp_custom_language_switcher() so each flag
 * lands on the same page in the other language; prints nothing if
 * TranslatePress is off. The current language's flag is full opacity
 * with a ring; the other is dimmed until hovered.
 */
function ag_language_switcher( $class = '', $on_dark = false ) {
	if ( ! function_exists( 'trp_custom_language_switcher' ) ) {
		return;
	}
	$languages = trp_custom_language_switcher();
	if ( ! $languages || count( $languages ) < 2 ) {
		return;
	}
	$names = array(
		'en' => 'English',
		'el' => 'Ελληνικά',
	);
	echo '<div class="' . esc_attr( trim( 'flex items-center gap-2 ' . $class ) ) . '" data-no-translation>';
	foreach ( $languages as $code => $lang ) {
		$short   = strtolower( substr( $code, 0, 2 ) );
		$current = ( $short === ag_lang() );
		$ring    = $on_dark ? 'ring-paper-light' : 'ring-black';
		printf(
			'<a href="%1$s" hreflang="%2$s" lang="%2$s" title="%3$s" aria-label="%3$s" class="%4$s"%5$s>%6$s</a>',
			esc_url( $lang['current_page_url'] ),
			esc_attr( $short ),
			esc_attr( $names[ $short ] ?? strtoupper( $short ) ),
			esc_attr( 'block w-7 h-[18px] overflow-hidden rounded-sm shadow-sm transition-opacity ' . ( $current ? 'ring-2 ring-offset-1 ' . $ring . ( $on_dark ? ' ring-offset-concrete-dark' : ' ring-offset-paper-light' ) : 'opacity-50 hover:opacity-100' ) ),
			$current ? ' aria-current="true"' : '',
			ag_flag_svg( $short ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup
		);
	}
	echo '</div>';
}

/**
 * Strings the front-end scripts render themselves (map popups, notes).
 * Localized onto each script as `.i18n`.
 */
function ag_js_strings() {
	return array(
		'lang'         => ag_lang(),
		'groundGuide'  => __( 'Ground guide', 'athens-groundhopper' ),
		/* translators: %d: number of fixtures */
		'unmappedOne'  => __( '%d fixture this weekend doesn’t have a confirmed ground location yet, so it isn’t shown on the map.', 'athens-groundhopper' ),
		/* translators: %d: number of fixtures */
		'unmappedMany' => __( '%d fixtures this weekend don’t have a confirmed ground location yet, so they aren’t shown on the map.', 'athens-groundhopper' ),
		'pickADay'     => __( 'Select Saturday or Sunday to see this weekend’s matches.', 'athens-groundhopper' ),
	);
}

/**
 * The homepage is a WordPress page titled "Home"; translate that title in
 * the browser tab on /el/.
 */
function ag_front_page_document_title( $parts ) {
	if ( is_front_page() && isset( $parts['title'] ) && 'Home' === $parts['title'] ) {
		$parts['title'] = __( 'Home', 'athens-groundhopper' );
	}
	return $parts;
}
add_filter( 'document_title_parts', 'ag_front_page_document_title' );

/**
 * Yoast SEO builds its own <title> / og:title, bypassing the filter above.
 * Translate the leading "Home" / "Contact" page titles there too.
 */
function ag_yoast_title( $title ) {
	if ( ! ag_is_el() ) {
		return $title;
	}
	// Yoast's default archive template is "<Post type> Archive - <Site>".
	$archives = array(
		'ground'   => __( 'Grounds', 'athens-groundhopper' ),
		'club'     => __( 'Clubs', 'athens-groundhopper' ),
		'fixture'  => __( 'Fixtures', 'athens-groundhopper' ),
		'campaign' => __( 'AED Campaigns', 'athens-groundhopper' ),
	);
	foreach ( $archives as $type => $label ) {
		if ( is_post_type_archive( $type ) ) {
			return $label . ' - ' . get_bloginfo( 'name' );
		}
	}

	$map = array();
	if ( is_front_page() ) {
		$map['Home'] = __( 'Home', 'athens-groundhopper' );
	} elseif ( is_page( 'contact' ) ) {
		$map['Contact'] = __( 'Contact', 'athens-groundhopper' );
	}
	foreach ( $map as $en => $el ) {
		if ( 0 === strpos( $title, $en ) ) {
			$title = $el . substr( $title, strlen( $en ) );
		}
	}
	return $title;
}
add_filter( 'wpseo_title', 'ag_yoast_title' );
add_filter( 'wpseo_opengraph_title', 'ag_yoast_title' );
add_filter( 'wpseo_twitter_title', 'ag_yoast_title' );

/**
 * "Home vs Away" joined the way each language writes it.
 */
function ag_vs( $home, $away ) {
	/* translators: 1: home team, 2: away team */
	return sprintf( __( '%1$s vs %2$s', 'athens-groundhopper' ), $home, $away );
}

/**
 * Greek descriptions for grounds and clubs.
 *
 * The English description is the post's normal content; the Greek one is
 * kept in the `ag_content_el` field (editable in the "Περιγραφή
 * (Ελληνικά)" box on the edit screen) and shown instead on /el/ pages —
 * single pages, archive excerpts and the meta description alike. Empty →
 * the English text shows, so nothing goes blank.
 */
function ag_register_greek_content_meta() {
	foreach ( array( 'ground', 'club' ) as $type ) {
		register_post_meta( $type, 'ag_content_el', array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'wp_kses_post',
			'auth_callback'     => static function () {
				return current_user_can( 'edit_posts' );
			},
		) );
	}
}
add_action( 'init', 'ag_register_greek_content_meta' );

function ag_greek_content( $post_id ) {
	if ( ! ag_is_el() || ! in_array( get_post_type( $post_id ), array( 'ground', 'club' ), true ) ) {
		return '';
	}
	return trim( (string) get_post_meta( $post_id, 'ag_content_el', true ) );
}

function ag_filter_content_el( $content ) {
	$el = ag_greek_content( get_the_ID() );
	return '' !== $el ? wpautop( wptexturize( $el ) ) : $content;
}
add_filter( 'the_content', 'ag_filter_content_el', 5 );

function ag_filter_excerpt_el( $excerpt, $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return $excerpt;
	}
	$el = ag_greek_content( $post->ID );
	return '' !== $el ? wp_trim_words( wp_strip_all_tags( $el ), 55 ) : $excerpt;
}
add_filter( 'get_the_excerpt', 'ag_filter_excerpt_el', 5, 2 );

function ag_greek_content_metabox() {
	foreach ( array( 'ground', 'club' ) as $type ) {
		add_meta_box( 'ag_content_el', 'Περιγραφή (Ελληνικά)', 'ag_render_greek_content_metabox', $type, 'normal', 'high' );
	}
}
add_action( 'add_meta_boxes', 'ag_greek_content_metabox' );

function ag_render_greek_content_metabox( $post ) {
	wp_nonce_field( 'ag_content_el', 'ag_content_el_nonce' );
	printf(
		'<textarea name="ag_content_el" rows="5" style="width:100%%">%s</textarea><p class="description">Εμφανίζεται στο /el/ αντί για το αγγλικό κείμενο. Αν μείνει κενό, φαίνεται το αγγλικό.</p>',
		esc_textarea( (string) get_post_meta( $post->ID, 'ag_content_el', true ) )
	);
}

function ag_save_greek_content( $post_id ) {
	if ( ! isset( $_POST['ag_content_el_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ag_content_el_nonce'] ) ), 'ag_content_el' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$value = isset( $_POST['ag_content_el'] ) ? wp_kses_post( wp_unslash( $_POST['ag_content_el'] ) ) : '';
	update_post_meta( $post_id, 'ag_content_el', $value );
}
add_action( 'save_post_ground', 'ag_save_greek_content' );
add_action( 'save_post_club', 'ag_save_greek_content' );
