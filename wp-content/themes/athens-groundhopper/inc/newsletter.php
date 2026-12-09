<?php
/**
 * Mailing list sign-up (homepage "Stay in the loop" block).
 *
 * Subscribers are stored in WordPress itself as a private CPT
 * (ag_subscriber: title = email address, meta = language, consent time,
 * source). wp-admin → Subscribers lists them, with an "Export CSV" button
 * that produces a file Brevo / MailerLite / Mailchimp all import directly,
 * so moving to a mailing service later loses nobody.
 *
 * Nothing is emailed to subscribers from here — sending (and the
 * unsubscribe link every campaign needs) will come from whichever
 * mailing service is picked.
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ag_register_subscriber_cpt() {
	register_post_type( 'ag_subscriber', array(
		'labels'          => array(
			'name'          => 'Subscribers',
			'singular_name' => 'Subscriber',
			'menu_name'     => 'Subscribers',
			'all_items'     => 'All subscribers',
			'edit_item'     => 'Subscriber',
			'search_items'  => 'Search subscribers',
			'not_found'     => 'No subscribers yet.',
		),
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => true,
		'menu_position'   => 27,
		'menu_icon'       => 'dashicons-groups',
		'supports'        => array( 'title' ),
		'capability_type' => 'post',
		'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'    => true,
	) );
}
add_action( 'init', 'ag_register_subscriber_cpt' );

function ag_subscriber_columns( $columns ) {
	return array(
		'cb'      => $columns['cb'],
		'title'   => 'Email',
		'ag_lang' => 'Language',
		'date'    => 'Subscribed',
	);
}
add_filter( 'manage_ag_subscriber_posts_columns', 'ag_subscriber_columns' );

function ag_subscriber_column_content( $column, $post_id ) {
	if ( 'ag_lang' === $column ) {
		echo esc_html( strtoupper( (string) get_post_meta( $post_id, 'ag_lang', true ) ) );
	}
}
add_action( 'manage_ag_subscriber_posts_custom_column', 'ag_subscriber_column_content', 10, 2 );

/**
 * "Export CSV" button above the Subscribers list.
 */
function ag_subscriber_export_button( $which ) {
	if ( 'top' !== $which || 'ag_subscriber' !== get_current_screen()->post_type ) {
		return;
	}
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=ag_export_subscribers' ), 'ag_export_subscribers' );
	echo '<div class="alignleft actions"><a class="button button-primary" href="' . esc_url( $url ) . '">Export CSV</a></div>';
}
add_action( 'manage_posts_extra_tablenav', 'ag_subscriber_export_button' );

function ag_export_subscribers() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'ag_export_subscribers' );

	$ids = get_posts( array(
		'post_type'      => 'ag_subscriber',
		'post_status'    => 'private',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'orderby'        => 'date',
		'order'          => 'ASC',
	) );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=groundhopping-subscribers-' . gmdate( 'Y-m-d' ) . '.csv' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM so Excel opens Greek correctly.
	fputcsv( $out, array( 'email', 'language', 'subscribed_at', 'consent_at', 'source' ) );
	foreach ( $ids as $id ) {
		fputcsv( $out, array(
			get_the_title( $id ),
			get_post_meta( $id, 'ag_lang', true ),
			get_the_date( 'Y-m-d H:i', $id ),
			get_post_meta( $id, 'ag_consent_at', true ),
			get_post_meta( $id, 'ag_source', true ),
		) );
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	exit;
}
add_action( 'admin_post_ag_export_subscribers', 'ag_export_subscribers' );

function ag_handle_newsletter() {
	if ( ! isset( $_POST['ag_newsletter_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ag_newsletter_nonce'] ) ), 'ag_newsletter' ) ) {
		ag_form_redirect( array( 'ag_newsletter' => 'expired' ), 'newsletter' );
	}

	// Honeypot.
	if ( ! empty( $_POST['website'] ) ) {
		ag_form_redirect( array( 'ag_newsletter' => 'ok' ), 'newsletter' );
	}

	$address = isset( $_POST['ag_email'] ) ? sanitize_email( wp_unslash( $_POST['ag_email'] ) ) : '';
	$consent = ! empty( $_POST['ag_consent'] );
	$lang    = ( isset( $_POST['ag_lang'] ) && 'el' === $_POST['ag_lang'] ) ? 'el' : 'en';

	if ( ! is_email( $address ) ) {
		ag_form_redirect( array( 'ag_newsletter' => 'invalid' ), 'newsletter' );
	}
	if ( ! $consent ) {
		ag_form_redirect( array( 'ag_newsletter' => 'consent' ), 'newsletter' );
	}

	$rate_key = 'ag_newsletter_rate_' . ag_client_ip_hash();
	$count    = (int) get_transient( $rate_key );
	if ( $count >= 10 ) {
		ag_form_redirect( array( 'ag_newsletter' => 'limit' ), 'newsletter' );
	}
	set_transient( $rate_key, $count + 1, HOUR_IN_SECONDS );

	$address = strtolower( $address );

	$existing = get_posts( array(
		'post_type'      => 'ag_subscriber',
		'post_status'    => 'any',
		'title'          => $address,
		'posts_per_page' => 1,
		'fields'         => 'ids',
	) );

	// Same response whether or not they were already on the list, so the
	// form can't be used to check who's subscribed.
	if ( ! $existing ) {
		$post_id = wp_insert_post( array(
			'post_type'   => 'ag_subscriber',
			'post_status' => 'private',
			'post_title'  => $address,
		) );
		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, 'ag_lang', $lang );
			update_post_meta( $post_id, 'ag_consent_at', current_time( 'mysql' ) );
			update_post_meta( $post_id, 'ag_source', 'homepage' );
		}
	}

	ag_form_redirect( array( 'ag_newsletter' => 'ok' ), 'newsletter' );
}
add_action( 'admin_post_nopriv_ag_newsletter', 'ag_handle_newsletter' );
add_action( 'admin_post_ag_newsletter', 'ag_handle_newsletter' );
