<?php
/**
 * SEO titles for Yoast, in the language being shown.
 *
 * Yoast builds titles from raw post titles and its own templates. Here
 * that goes wrong in two ways: club, ground and fixture post_titles are
 * the canonical Greek names (so English pages got Greek titles), and the
 * archive/blog titles on /el/ were bare labels ("Αγώνες - Groundhopping.gr").
 *
 * This file sets a proper title, through __() so el.po translates it, for:
 * the homepage, the fixtures/clubs/grounds archives, single fixtures,
 * clubs and grounds, the blog index and blog categories.
 *
 * A title typed into Yoast's box on a page/post still wins (singles and
 * the homepage). Archive titles set in Yoast → Settings → Content types
 * are overridden — leave those at their defaults.
 *
 * Descriptions live in ag_seo_description() (functions.php), fed into
 * Yoast by ag_yoast_fallback_description().
 *
 * @package athens-groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The title separator chosen in Yoast (Site basics), '-' without Yoast.
 */
function ag_seo_separator() {
	if ( function_exists( 'wpseo_replace_vars' ) ) {
		$sep = trim( (string) wpseo_replace_vars( '%%sep%%', array() ) );
		if ( '' !== $sep ) {
			return html_entity_decode( $sep, ENT_QUOTES, 'UTF-8' );
		}
	}
	return '-';
}

/**
 * True when the current singular post/page has a title typed into Yoast.
 */
function ag_seo_has_manual_title() {
	$id = get_queried_object_id();
	if ( ! $id || ! ( is_singular() || is_front_page() ) ) {
		return false;
	}
	return '' !== trim( (string) get_post_meta( $id, '_yoast_wpseo_title', true ) );
}

/**
 * The full <title> for the current request, or '' to leave Yoast's own.
 */
function ag_seo_title() {
	if ( ag_seo_has_manual_title() ) {
		return '';
	}

	$site = get_bloginfo( 'name' );
	$sep  = ag_seo_separator();
	$part = '';

	if ( is_front_page() ) {
		return $site . ' ' . $sep . ' ' . __( 'The Independent Athens Football Guide', 'athens-groundhopper' );
	} elseif ( is_post_type_archive( 'fixture' ) ) {
		$part = __( 'Athens Football Fixtures & Results', 'athens-groundhopper' );
	} elseif ( is_post_type_archive( 'club' ) ) {
		$part = __( 'Athens & Attica Football Clubs', 'athens-groundhopper' );
	} elseif ( is_post_type_archive( 'ground' ) ) {
		$part = __( 'Athens Football Grounds Guide', 'athens-groundhopper' );
	} elseif ( is_home() ) {
		$part = __( 'Stories from Athens Amateur Football', 'athens-groundhopper' );
	} elseif ( is_category() && function_exists( 'ag_category_name' ) ) {
		/* translators: %s: blog category name */
		$part = sprintf( __( '%s: Athens Amateur Football Stories', 'athens-groundhopper' ), ag_category_name( get_queried_object() ) );
	} elseif ( is_singular( 'club' ) ) {
		/* translators: %s: club name */
		$part = sprintf( __( '%s: Fixtures, Ground & Matchday Guide', 'athens-groundhopper' ), ag_display_name( get_queried_object_id() ) );
	} elseif ( is_singular( 'ground' ) ) {
		/* translators: %s: ground name */
		$part = sprintf( __( '%s: How to Get There & Matchday Guide', 'athens-groundhopper' ), ag_display_name( get_queried_object_id() ) );
	} elseif ( is_singular( 'fixture' ) ) {
		$id   = get_queried_object_id();
		$home = (int) get_post_meta( $id, 'ag_home_club_id', true );
		$away = (int) get_post_meta( $id, 'ag_away_club_id', true );
		if ( $home && $away ) {
			$part = ag_vs( ag_display_name( $home ), ag_display_name( $away ) ) . ', ' . get_the_date( 'j M Y', $id );
		}
	}

	return '' === $part ? '' : $part . ' ' . $sep . ' ' . $site;
}

function ag_seo_yoast_title( $title ) {
	$ours = ag_seo_title();
	return '' === $ours ? $title : $ours;
}
// Priority 30: after ag_yoast_title (10) and ag_blog_yoast_title (20).
add_filter( 'wpseo_title', 'ag_seo_yoast_title', 30 );
add_filter( 'wpseo_opengraph_title', 'ag_seo_yoast_title', 30 );
add_filter( 'wpseo_twitter_title', 'ag_seo_yoast_title', 30 );
