<?php
/**
 * Contact form — /contact/ (and /el/contact/).
 *
 * - page-contact.php renders the form; WordPress picks that template by
 *   the page's slug, so the "Contact" page just has to exist. It's created
 *   automatically once (ag_ensure_contact_page()); rename its title in
 *   wp-admin freely, but keep the slug `contact`.
 * - Submissions post to admin-post.php (action ag_contact). Each one is
 *   emailed to ag_contact_recipient() AND saved as a private "Message"
 *   post in wp-admin, so nothing is lost if mail delivery fails (on Local,
 *   outgoing mail only reaches Local's Mailpit inbox, not a real inbox).
 * - Recipient: Settings → General → "Contact form recipient". Falls back
 *   to the site's Administration Email Address when left empty.
 * - Spam: nonce, honeypot field, minimum fill time, and a per-IP limit.
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where contact messages go.
 */
function ag_contact_recipient() {
	$to = sanitize_email( (string) get_option( 'ag_contact_recipient', '' ) );
	if ( ! is_email( $to ) ) {
		$to = get_option( 'admin_email' );
	}
	return apply_filters( 'ag_contact_recipient', $to );
}

/**
 * Settings → General → "Contact form recipient".
 */
function ag_contact_register_setting() {
	register_setting( 'general', 'ag_contact_recipient', array(
		'type'              => 'string',
		'sanitize_callback' => 'sanitize_email',
		'default'           => '',
	) );
	add_settings_field(
		'ag_contact_recipient',
		'Contact form recipient',
		'ag_contact_recipient_field',
		'general'
	);
}
add_action( 'admin_init', 'ag_contact_register_setting' );

function ag_contact_recipient_field() {
	printf(
		'<input type="email" id="ag_contact_recipient" name="ag_contact_recipient" value="%s" class="regular-text" placeholder="%s"><p class="description">%s</p>',
		esc_attr( get_option( 'ag_contact_recipient', '' ) ),
		esc_attr( get_option( 'admin_email' ) ),
		'Where messages from the Contact page are emailed. Leave empty to use the Administration Email Address. Every message is also saved under Messages in the admin menu.'
	);
}

/**
 * Topic dropdown: value => label. Values are stored; labels translate.
 */
function ag_contact_topics() {
	return array(
		'general'     => __( 'General question', 'athens-groundhopper' ),
		'correction'  => __( 'Fixture or ground correction', 'athens-groundhopper' ),
		'club'        => __( 'I run or represent a club', 'athens-groundhopper' ),
		'partnership' => __( 'Partnership or press', 'athens-groundhopper' ),
		'other'       => __( 'Something else', 'athens-groundhopper' ),
	);
}

/**
 * Private CPT holding a copy of every message.
 */
function ag_register_message_cpt() {
	register_post_type( 'ag_message', array(
		'labels'          => array(
			'name'          => 'Messages',
			'singular_name' => 'Message',
			'menu_name'     => 'Messages',
			'all_items'     => 'All messages',
			'edit_item'     => 'Message',
			'search_items'  => 'Search messages',
			'not_found'     => 'No messages yet.',
		),
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => true,
		'menu_position'   => 26,
		'menu_icon'       => 'dashicons-email-alt',
		'supports'        => array( 'title', 'editor' ),
		'capability_type' => 'post',
		'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'    => true,
	) );
}
add_action( 'init', 'ag_register_message_cpt' );

function ag_message_columns( $columns ) {
	return array(
		'cb'       => $columns['cb'],
		'title'    => 'Subject',
		'ag_from'  => 'From',
		'ag_topic' => 'Topic',
		'ag_lang'  => 'Lang',
		'date'     => 'Received',
	);
}
add_filter( 'manage_ag_message_posts_columns', 'ag_message_columns' );

function ag_message_column_content( $column, $post_id ) {
	switch ( $column ) {
		case 'ag_from':
			$from = get_post_meta( $post_id, 'ag_email', true );
			echo esc_html( get_post_meta( $post_id, 'ag_name', true ) ) . '<br><a href="mailto:' . esc_attr( $from ) . '">' . esc_html( $from ) . '</a>';
			break;
		case 'ag_topic':
			echo esc_html( get_post_meta( $post_id, 'ag_topic', true ) );
			break;
		case 'ag_lang':
			echo esc_html( strtoupper( (string) get_post_meta( $post_id, 'ag_lang', true ) ) );
			break;
	}
}
add_action( 'manage_ag_message_posts_custom_column', 'ag_message_column_content', 10, 2 );

/**
 * Show sender details above the message body on the edit screen.
 */
function ag_message_sender_box() {
	add_meta_box( 'ag_message_sender', 'Sender', function ( $post ) {
		$from = get_post_meta( $post->ID, 'ag_email', true );
		printf(
			'<p><strong>%s</strong> &lt;<a href="mailto:%s">%s</a>&gt;<br>Topic: %s · Language: %s</p>',
			esc_html( get_post_meta( $post->ID, 'ag_name', true ) ),
			esc_attr( $from ),
			esc_html( $from ),
			esc_html( get_post_meta( $post->ID, 'ag_topic', true ) ),
			esc_html( strtoupper( (string) get_post_meta( $post->ID, 'ag_lang', true ) ) )
		);
	}, 'ag_message', 'side', 'high' );
}
add_action( 'add_meta_boxes', 'ag_message_sender_box' );

/**
 * Create the Contact page once if it doesn't exist yet.
 */
function ag_ensure_contact_page() {
	if ( get_option( 'ag_contact_page_created' ) ) {
		return;
	}
	if ( ! get_page_by_path( 'contact' ) ) {
		wp_insert_post( array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Contact',
			'post_name'   => 'contact',
		) );
	}
	update_option( 'ag_contact_page_created', 1, false );
}
add_action( 'init', 'ag_ensure_contact_page', 20 );

function ag_contact_page_url() {
	$page = get_page_by_path( 'contact' );
	return $page ? get_permalink( $page ) : home_url( '/contact/' );
}

/**
 * Hashed client IP — only for rate limiting, never stored with a message.
 */
function ag_client_ip_hash() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return md5( $ip . wp_salt( 'nonce' ) );
}

/**
 * Redirect back to the page the form was on (keeps /el/), with a status
 * flag, then exit.
 */
function ag_form_redirect( $args, $anchor = '' ) {
	$back = wp_get_referer();
	if ( ! $back ) {
		$back = home_url( '/' );
	}
	$back = remove_query_arg( array( 'ag_contact', 'ag_newsletter' ), $back );
	$back = preg_replace( '/#.*$/', '', $back );
	wp_safe_redirect( add_query_arg( $args, $back ) . ( $anchor ? '#' . $anchor : '' ) );
	exit;
}

function ag_handle_contact() {
	if ( ! isset( $_POST['ag_contact_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ag_contact_nonce'] ) ), 'ag_contact' ) ) {
		ag_form_redirect( array( 'ag_contact' => 'expired' ), 'contact-form' );
	}

	// Honeypot: real people never see or fill this field. Pretend success.
	if ( ! empty( $_POST['website'] ) ) {
		ag_form_redirect( array( 'ag_contact' => 'sent' ), 'contact-form' );
	}

	// Filled in under 3 seconds = a bot.
	$started = isset( $_POST['ag_started'] ) ? (int) $_POST['ag_started'] : 0;
	if ( $started && ( time() - $started ) < 3 ) {
		ag_form_redirect( array( 'ag_contact' => 'sent' ), 'contact-form' );
	}

	$name    = isset( $_POST['ag_name'] ) ? sanitize_text_field( wp_unslash( $_POST['ag_name'] ) ) : '';
	$from    = isset( $_POST['ag_email'] ) ? sanitize_email( wp_unslash( $_POST['ag_email'] ) ) : '';
	$topic   = isset( $_POST['ag_topic'] ) ? sanitize_key( wp_unslash( $_POST['ag_topic'] ) ) : 'general';
	$message = isset( $_POST['ag_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ag_message'] ) ) : '';
	$lang    = ( isset( $_POST['ag_lang'] ) && 'el' === $_POST['ag_lang'] ) ? 'el' : 'en';

	$topic_labels_en = array(
		'general'     => 'General question',
		'correction'  => 'Fixture or ground correction',
		'club'        => 'Club',
		'partnership' => 'Partnership or press',
		'other'       => 'Other',
	);
	if ( ! isset( $topic_labels_en[ $topic ] ) ) {
		$topic = 'general';
	}

	if ( '' === $name || ! is_email( $from ) || mb_strlen( $message ) < 10 ) {
		ag_form_redirect( array( 'ag_contact' => 'invalid' ), 'contact-form' );
	}

	// At most 5 messages per hour from the same connection.
	$rate_key = 'ag_contact_rate_' . ag_client_ip_hash();
	$count    = (int) get_transient( $rate_key );
	if ( $count >= 5 ) {
		ag_form_redirect( array( 'ag_contact' => 'limit' ), 'contact-form' );
	}
	set_transient( $rate_key, $count + 1, HOUR_IN_SECONDS );

	$topic_en = $topic_labels_en[ $topic ];
	$subject  = sprintf( '[Groundhopping.gr] %s — %s', $topic_en, $name );

	$post_id = wp_insert_post( array(
		'post_type'    => 'ag_message',
		'post_status'  => 'private',
		'post_title'   => $subject,
		'post_content' => $message,
	) );
	if ( $post_id && ! is_wp_error( $post_id ) ) {
		update_post_meta( $post_id, 'ag_name', $name );
		update_post_meta( $post_id, 'ag_email', $from );
		update_post_meta( $post_id, 'ag_topic', $topic_en );
		update_post_meta( $post_id, 'ag_lang', $lang );
	}

	$body  = "Name: {$name}\n";
	$body .= "Email: {$from}\n";
	$body .= "Topic: {$topic_en}\n";
	$body .= 'Language: ' . strtoupper( $lang ) . "\n\n";
	$body .= $message . "\n";

	$headers = array(
		'Content-Type: text/plain; charset=UTF-8',
		sprintf( 'Reply-To: %s <%s>', str_replace( array( "\r", "\n", '<', '>', '"' ), '', $name ), $from ),
	);

	wp_mail( ag_contact_recipient(), $subject, $body, $headers );

	// Saved in wp-admin either way, so a mail failure still counts as sent.
	ag_form_redirect( array( 'ag_contact' => 'sent' ), 'contact-form' );
}
add_action( 'admin_post_nopriv_ag_contact', 'ag_handle_contact' );
add_action( 'admin_post_ag_contact', 'ag_handle_contact' );

/**
 * The Contact page's own title is stored in English; show it translated
 * in the browser tab on /el/contact/.
 */
function ag_contact_document_title( $parts ) {
	if ( is_page( 'contact' ) ) {
		$parts['title'] = __( 'Contact', 'athens-groundhopper' );
	}
	return $parts;
}
add_filter( 'document_title_parts', 'ag_contact_document_title' );
