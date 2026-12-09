<?php
/**
 * Legal pages: Terms of use, Privacy policy, Cookie policy.
 *
 * The three pages are ordinary WordPress pages (created once, below, the
 * same way inc/contact.php creates /contact/) so they get real permalinks,
 * Yoast/sitemap entries and TranslatePress /el/ URLs. Their TEXT, though,
 * lives in the theme, in template-parts/legal/<slug>-<lang>.php — legal
 * wording should change through a reviewed code edit, not a stray click
 * in the editor, and both languages have to be kept in step. page-legal.php
 * renders whichever language the request is in (ag_is_el()).
 *
 * To edit a text: change BOTH template-parts/legal/<slug>-en.php and
 * <slug>-el.php, then bump AG_LEGAL_UPDATED.
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Date shown as "Last updated" on all three pages (Y-m-d).
 */
const AG_LEGAL_UPDATED = '2026-12-07';

/**
 * Address for privacy / data-protection requests, used inside the texts.
 */
const AG_LEGAL_EMAIL = 'info@groundhopping.gr';

/**
 * Slug => English page title (the WordPress page title) and the
 * translatable display title.
 */
function ag_legal_pages() {
	return array(
		'terms'   => array(
			'title' => 'Terms of Use',
			'label' => __( 'Terms of Use', 'athens-groundhopper' ),
		),
		'privacy' => array(
			'title' => 'Privacy Policy',
			'label' => __( 'Privacy Policy', 'athens-groundhopper' ),
		),
		'cookies' => array(
			'title' => 'Cookie Policy',
			'label' => __( 'Cookie Policy', 'athens-groundhopper' ),
		),
	);
}

/**
 * Create the three pages once, and point WordPress's own "Privacy Policy
 * page" setting (Settings → Privacy) at ours.
 */
function ag_ensure_legal_pages() {
	if ( get_option( 'ag_legal_pages_created' ) ) {
		return;
	}
	foreach ( ag_legal_pages() as $slug => $page ) {
		$existing = get_page_by_path( $slug );
		$page_id  = $existing ? $existing->ID : wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $page['title'],
			'post_name'    => $slug,
			'post_content' => '<!-- Text lives in the theme: template-parts/legal/' . $slug . '-en.php / -el.php -->',
		) );
		if ( 'privacy' === $slug && $page_id && ! is_wp_error( $page_id ) ) {
			update_option( 'wp_page_for_privacy_policy', (int) $page_id );
		}
	}
	update_option( 'ag_legal_pages_created', 1, false );
}
add_action( 'init', 'ag_ensure_legal_pages', 20 );

/**
 * Slug of the legal page being viewed, or '' when it isn't one.
 */
function ag_current_legal_slug() {
	if ( ! is_page() ) {
		return '';
	}
	$slug = get_post_field( 'post_name', get_queried_object_id() );
	return array_key_exists( $slug, ag_legal_pages() ) ? $slug : '';
}

function ag_legal_template( $template ) {
	if ( ag_current_legal_slug() ) {
		$legal = get_theme_file_path( 'page-legal.php' );
		if ( file_exists( $legal ) ) {
			return $legal;
		}
	}
	return $template;
}
add_filter( 'template_include', 'ag_legal_template' );

function ag_legal_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	return $page ? get_permalink( $page ) : home_url( '/' . $slug . '/' );
}

/**
 * Translated page title in the browser tab / Yoast titles on /el/.
 */
function ag_legal_title( $title ) {
	$slug = ag_current_legal_slug();
	if ( ! $slug || ! ag_is_el() ) {
		return $title;
	}
	$page = ag_legal_pages()[ $slug ];
	if ( is_array( $title ) ) { // document_title_parts
		$title['title'] = $page['label'];
		return $title;
	}
	return 0 === strpos( $title, $page['title'] ) ? $page['label'] . substr( $title, strlen( $page['title'] ) ) : $title;
}
add_filter( 'document_title_parts', 'ag_legal_title' );
add_filter( 'wpseo_title', 'ag_legal_title', 20 );
add_filter( 'wpseo_opengraph_title', 'ag_legal_title', 20 );
add_filter( 'wpseo_twitter_title', 'ag_legal_title', 20 );

/**
 * Footer links to the three pages (footer.php).
 */
function ag_legal_links( $class = '' ) {
	echo '<ul class="flex flex-wrap gap-x-4 gap-y-1 list-none m-0 p-0 ' . esc_attr( $class ) . '">';
	foreach ( ag_legal_pages() as $slug => $page ) {
		printf(
			'<li><a href="%1$s" class="text-zinc-400 hover:text-paper-light underline-offset-2">%2$s</a></li>',
			esc_url( ag_legal_page_url( $slug ) ),
			esc_html( $page['label'] )
		);
	}
	if ( function_exists( 'ag_consent_settings_button' ) ) {
		ag_consent_settings_button(); // inc/consent.php — re-opens the cookie banner
	}
	echo '</ul>';
}

/**
 * Mailto link for the privacy address, for use inside the texts.
 */
function ag_legal_email_link() {
	return '<a href="mailto:' . esc_attr( AG_LEGAL_EMAIL ) . '">' . esc_html( AG_LEGAL_EMAIL ) . '</a>';
}
