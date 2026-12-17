<?php
/**
 * Blog — stories about (mostly amateur) Athens football.
 *
 * - Uses normal WordPress Posts. The blog index is the page set as
 *   "Posts page" in Settings → Reading (slug `blog`), rendered by home.php.
 * - URLs: posts live at /blog/<slug>/ and categories at
 *   /blog/category/<slug>/ (+ /el/ versions via TranslatePress). Only
 *   posts and categories move — grounds, clubs and fixtures keep their URLs.
 * - Bilingual: the main editor is the English version; the "Ελληνική
 *   έκδοση" box holds the Greek title, summary and text. Each language
 *   falls back to the other when its version is missing, with a short
 *   note, so a story written in only one language still shows everywhere.
 * - "Σχετικές ομάδες & γήπεδα" box: link a story to clubs/grounds; the
 *   story then lists them, and their pages list it under "From the blog".
 * - Starting categories are created once: Club stories, Big moments,
 *   Grounds, People.
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------------------------------------------------------------------
 * URLs
 * ------------------------------------------------------------------ */

function ag_blog_rewrites() {
	add_rewrite_rule( '^blog/category/(.+?)/page/([0-9]+)/?$', 'index.php?category_name=$matches[1]&paged=$matches[2]', 'top' );
	add_rewrite_rule( '^blog/category/(.+?)/?$', 'index.php?category_name=$matches[1]', 'top' );
	add_rewrite_rule( '^blog/(?!page/|category/|feed/?$)([^/]+)/?$', 'index.php?name=$matches[1]', 'top' );

	// Rules are stored by WordPress; refresh them once whenever this list changes.
	if ( '2' !== get_option( 'ag_blog_rewrite_version' ) ) {
		flush_rewrite_rules( false );
		update_option( 'ag_blog_rewrite_version', '2', true );
	}
}
add_action( 'init', 'ag_blog_rewrites', 30 );

function ag_blog_post_link( $permalink, $post ) {
	if ( 'post' !== $post->post_type || ! in_array( $post->post_status, array( 'publish', 'private' ), true ) || '' === $post->post_name ) {
		return $permalink;
	}
	return home_url( '/blog/' . $post->post_name . '/' );
}
add_filter( 'post_link', 'ag_blog_post_link', 10, 2 );

function ag_blog_category_link( $link, $term, $taxonomy ) {
	if ( 'category' !== $taxonomy ) {
		return $link;
	}
	return home_url( '/blog/category/' . get_term_parents_list( $term->term_id, 'category', array( 'format' => 'slug', 'separator' => '/', 'link' => false, 'inclusive' => true ) ) );
}
add_filter( 'term_link', 'ag_blog_category_link', 10, 3 );

/**
 * WordPress still answers a story at its old root address (/<slug>/).
 * Send those to /blog/<slug>/ (or /el/blog/<slug>/) so each story has
 * one URL.
 */
function ag_blog_canonical_redirect() {
	if ( ! is_singular( 'post' ) || is_preview() ) {
		return;
	}
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
	if ( preg_match( '#^/(el/)?blog/#', $path ) ) {
		return;
	}
	$target = get_permalink();
	if ( ag_is_el() ) {
		$target = ag_lang_url( $target );
	}
	wp_safe_redirect( $target, 301 );
	exit;
}
add_action( 'template_redirect', 'ag_blog_canonical_redirect', 1 );

/* ---------------------------------------------------------------------
 * Categories
 * ------------------------------------------------------------------ */

/**
 * The starting categories: slug => English name. Their display names are
 * translated through ag_category_name(); categories added later in
 * wp-admin show as typed (translate them with TranslatePress).
 */
function ag_blog_default_categories() {
	return array(
		'club-stories' => 'Club stories',
		'big-moments'  => 'Big moments',
		'grounds'      => 'Grounds',
		'people'       => 'People',
	);
}

function ag_blog_ensure_categories() {
	if ( get_option( 'ag_blog_categories_created' ) ) {
		return;
	}
	foreach ( ag_blog_default_categories() as $slug => $name ) {
		if ( ! term_exists( $slug, 'category' ) ) {
			wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
		}
	}
	update_option( 'ag_blog_categories_created', 1, false );
}
add_action( 'init', 'ag_blog_ensure_categories', 31 );

function ag_category_name( $term ) {
	$labels = array(
		'club-stories' => __( 'Club stories', 'athens-groundhopper' ),
		'big-moments'  => __( 'Big moments', 'athens-groundhopper' ),
		'grounds'      => __( 'Grounds', 'athens-groundhopper' ),
		'people'       => __( 'People', 'athens-groundhopper' ),
	);
	return $labels[ $term->slug ] ?? $term->name;
}

/**
 * The categories to show as filter pills / card tags: everything with
 * posts except "Uncategorized", plus the four starting ones.
 */
function ag_blog_nav_categories() {
	$terms = get_terms( array(
		'taxonomy'   => 'category',
		'hide_empty' => false,
		'exclude'    => array( (int) get_option( 'default_category' ) ),
	) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	$defaults = array_keys( ag_blog_default_categories() );
	$terms    = array_filter( $terms, static function ( $t ) use ( $defaults ) {
		return $t->count > 0 || in_array( $t->slug, $defaults, true );
	} );
	usort( $terms, static function ( $a, $b ) use ( $defaults ) {
		$ia = array_search( $a->slug, $defaults, true );
		$ib = array_search( $b->slug, $defaults, true );
		$ia = false === $ia ? 99 : $ia;
		$ib = false === $ib ? 99 : $ib;
		return $ia <=> $ib ?: strcmp( $a->name, $b->name );
	} );
	return $terms;
}

/** First real category of a post (skips "Uncategorized"). */
function ag_post_primary_category( $post_id ) {
	foreach ( get_the_category( $post_id ) as $term ) {
		if ( (int) $term->term_id !== (int) get_option( 'default_category' ) ) {
			return $term;
		}
	}
	return null;
}

/* ---------------------------------------------------------------------
 * Bilingual content
 * ------------------------------------------------------------------ */

function ag_register_post_i18n_meta() {
	foreach ( array( 'ag_title_el', 'ag_excerpt_el', 'ag_content_el' ) as $key ) {
		register_post_meta( 'post', $key, array(
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'ag_content_el' === $key ? 'wp_kses_post' : 'sanitize_textarea_field',
			'auth_callback'     => static function () {
				return current_user_can( 'edit_posts' );
			},
		) );
	}
}
add_action( 'init', 'ag_register_post_i18n_meta' );

/**
 * Which language's text a post shows on the current page:
 * 'el' / 'en' — and whether that's a fallback (the page language's own
 * version is missing).
 */
function ag_post_lang_state( $post_id ) {
	$has_el = '' !== trim( (string) get_post_meta( $post_id, 'ag_content_el', true ) );
	$has_en = '' !== trim( (string) get_post_field( 'post_content', $post_id, 'raw' ) );
	$want   = ag_lang();

	if ( 'el' === $want ) {
		if ( $has_el || ! $has_en ) {
			return array( 'el', false );
		}
		return array( 'en', true );
	}
	if ( $has_en || ! $has_el ) {
		return array( 'en', false );
	}
	return array( 'el', true );
}

function ag_post_shows_greek( $post_id ) {
	return 'post' === get_post_type( $post_id ) && 'el' === ag_post_lang_state( $post_id )[0];
}

function ag_post_title_filter( $title, $post_id = 0 ) {
	if ( is_admin() || ! $post_id || ! ag_post_shows_greek( $post_id ) ) {
		return $title;
	}
	$el = trim( (string) get_post_meta( $post_id, 'ag_title_el', true ) );
	return '' !== $el ? esc_html( $el ) : $title;
}
add_filter( 'the_title', 'ag_post_title_filter', 10, 2 );

function ag_post_content_filter( $content ) {
	$post_id = get_the_ID();
	if ( is_admin() || 'post' !== get_post_type( $post_id ) ) {
		return $content;
	}
	list( $shown, $fallback ) = ag_post_lang_state( $post_id );

	if ( 'el' === $shown ) {
		$content = wpautop( wptexturize( (string) get_post_meta( $post_id, 'ag_content_el', true ) ) );
		$content = do_shortcode( $content );
	}
	if ( $fallback && in_the_loop() && is_singular( 'post' ) ) {
		$note    = 'el' === $shown
			? __( 'This story is currently available in Greek only.', 'athens-groundhopper' )
			: __( 'This story is currently available in English only.', 'athens-groundhopper' );
		$content = '<p class="ag-lang-note">' . esc_html( $note ) . '</p>' . $content;
	}
	return $content;
}
add_filter( 'the_content', 'ag_post_content_filter', 6 );

function ag_post_excerpt_filter( $excerpt, $post = null ) {
	$post = get_post( $post );
	if ( ! $post || 'post' !== $post->post_type || ! ag_post_shows_greek( $post->ID ) ) {
		return $excerpt;
	}
	$el = trim( (string) get_post_meta( $post->ID, 'ag_excerpt_el', true ) );
	if ( '' === $el ) {
		$el = wp_trim_words( wp_strip_all_tags( (string) get_post_meta( $post->ID, 'ag_content_el', true ) ), 40 );
	}
	return $el;
}
add_filter( 'get_the_excerpt', 'ag_post_excerpt_filter', 5, 2 );

/**
 * Reading time in minutes for the text actually shown.
 */
function ag_reading_minutes( $post_id ) {
	$text  = ag_post_shows_greek( $post_id )
		? (string) get_post_meta( $post_id, 'ag_content_el', true )
		: (string) get_post_field( 'post_content', $post_id, 'raw' );
	$words = count( preg_split( '/\s+/u', trim( wp_strip_all_tags( $text ) ), -1, PREG_SPLIT_NO_EMPTY ) );
	return max( 1, (int) round( $words / 200 ) );
}

/* ---------------------------------------------------------------------
 * Related clubs & grounds
 * ------------------------------------------------------------------ */

/**
 * IDs linked to a post. Stored one meta row per ID (ag_related_club /
 * ag_related_ground) so club and ground pages can query them directly.
 */
function ag_post_related_ids( $post_id, $type ) {
	return array_map( 'intval', (array) get_post_meta( $post_id, 'ag_related_' . $type, false ) );
}

/**
 * Published posts linked to a club or ground, newest first.
 */
function ag_stories_for( $object_id, $type, $limit = 3 ) {
	return get_posts( array(
		'post_type'      => 'post',
		'posts_per_page' => $limit,
		'meta_key'       => 'ag_related_' . $type, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		'meta_value'     => (int) $object_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
	) );
}

/* ---------------------------------------------------------------------
 * Edit-screen boxes
 * ------------------------------------------------------------------ */

function ag_blog_meta_boxes() {
	add_meta_box( 'ag_post_el', 'Ελληνική έκδοση', 'ag_render_post_el_box', 'post', 'normal', 'high' );
	add_meta_box( 'ag_post_related', 'Σχετικές ομάδες & γήπεδα', 'ag_render_post_related_box', 'post', 'side', 'default' );
}
add_action( 'add_meta_boxes', 'ag_blog_meta_boxes' );

function ag_render_post_el_box( $post ) {
	wp_nonce_field( 'ag_post_el', 'ag_post_el_nonce' );
	echo '<p class="description" style="margin-bottom:12px">Ο κύριος επεξεργαστής πάνω είναι η <strong>αγγλική</strong> έκδοση. Εδώ γράφεις την ελληνική. Αν λείπει μία από τις δύο, το άρθρο δείχνει την άλλη, με σημείωση.</p>';
	printf(
		'<p><label for="ag_title_el"><strong>Τίτλος</strong></label><br><input type="text" id="ag_title_el" name="ag_title_el" value="%s" style="width:100%%;font-size:1.2em"></p>',
		esc_attr( (string) get_post_meta( $post->ID, 'ag_title_el', true ) )
	);
	printf(
		'<p><label for="ag_excerpt_el"><strong>Σύντομη περιγραφή</strong> <span class="description">(στις κάρτες της λίστας — προαιρετικό)</span></label><br><textarea id="ag_excerpt_el" name="ag_excerpt_el" rows="2" style="width:100%%">%s</textarea></p>',
		esc_textarea( (string) get_post_meta( $post->ID, 'ag_excerpt_el', true ) )
	);
	echo '<p><strong>Κείμενο</strong></p>';
	wp_editor( (string) get_post_meta( $post->ID, 'ag_content_el', true ), 'ag_content_el', array(
		'textarea_name' => 'ag_content_el',
		'textarea_rows' => 18,
		'media_buttons' => true,
	) );
}

function ag_render_post_related_box( $post ) {
	wp_nonce_field( 'ag_post_related', 'ag_post_related_nonce' );
	foreach ( array( 'club' => 'Ομάδες', 'ground' => 'Γήπεδα' ) as $type => $label ) {
		$selected = ag_post_related_ids( $post->ID, $type );
		$items    = get_posts( array(
			'post_type'      => $type,
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
		) );
		printf(
			'<p style="margin:12px 0 4px"><strong>%s</strong> <span class="description ag-related-count" data-target="ag-related-%s">(%d)</span></p>',
			esc_html( $label ),
			esc_attr( $type ),
			count( $selected )
		);
		printf( '<input type="search" placeholder="Αναζήτηση…" class="ag-related-filter" data-target="ag-related-%1$s" style="width:100%%;margin-bottom:4px">', esc_attr( $type ) );
		printf(
			'<div id="ag-related-%1$s" class="ag-related-list" style="max-height:190px;overflow-y:auto;border:1px solid #dcdcde;border-radius:4px;padding:4px 8px;background:#fff">',
			esc_attr( $type )
		);
		foreach ( $items as $id ) {
			printf(
				'<label class="ag-related-row" style="display:block;padding:3px 0;cursor:pointer"><input type="checkbox" class="ag-related-checkbox" name="ag_related_%1$s[]" value="%2$d"%3$s> %4$s</label>',
				esc_attr( $type ),
				(int) $id,
				checked( in_array( (int) $id, $selected, true ), true, false ),
				esc_html( get_the_title( $id ) )
			);
		}
		echo '</div>';
	}
	echo '<p class="description">Τσεκάρισε όσες χρειάζεσαι· μπορείς να διαλέξεις παραπάνω από μία.</p>';
	?>
	<script>
	document.querySelectorAll( '.ag-related-filter' ).forEach( function ( input ) {
		input.addEventListener( 'input', function () {
			var q = input.value.toLocaleLowerCase( 'el' );
			document.getElementById( input.dataset.target ).querySelectorAll( '.ag-related-row' ).forEach( function ( row ) {
				var isChecked = row.querySelector( 'input' ).checked;
				row.hidden = q && ! isChecked && -1 === row.textContent.toLocaleLowerCase( 'el' ).indexOf( q );
			} );
		} );
	} );
	document.querySelectorAll( '.ag-related-list' ).forEach( function ( list ) {
		var counter = document.querySelector( '.ag-related-count[data-target="' + list.id + '"]' );
		if ( ! counter ) {
			return;
		}
		list.addEventListener( 'change', function () {
			counter.textContent = '(' + list.querySelectorAll( '.ag-related-checkbox:checked' ).length + ')';
		} );
	} );
	</script>
	<?php
}

function ag_save_post_blog_fields( $post_id ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( isset( $_POST['ag_post_el_nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ag_post_el_nonce'] ) ), 'ag_post_el' ) ) {
		update_post_meta( $post_id, 'ag_title_el', isset( $_POST['ag_title_el'] ) ? sanitize_text_field( wp_unslash( $_POST['ag_title_el'] ) ) : '' );
		update_post_meta( $post_id, 'ag_excerpt_el', isset( $_POST['ag_excerpt_el'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ag_excerpt_el'] ) ) : '' );
		update_post_meta( $post_id, 'ag_content_el', isset( $_POST['ag_content_el'] ) ? wp_kses_post( wp_unslash( $_POST['ag_content_el'] ) ) : '' );
	}

	if ( isset( $_POST['ag_post_related_nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ag_post_related_nonce'] ) ), 'ag_post_related' ) ) {
		foreach ( array( 'club', 'ground' ) as $type ) {
			delete_post_meta( $post_id, 'ag_related_' . $type );
			$ids = isset( $_POST[ 'ag_related_' . $type ] ) ? array_map( 'absint', (array) wp_unslash( $_POST[ 'ag_related_' . $type ] ) ) : array();
			foreach ( array_unique( array_filter( $ids ) ) as $id ) {
				if ( get_post_type( $id ) === $type ) {
					add_post_meta( $post_id, 'ag_related_' . $type, $id );
				}
			}
		}
	}
}
add_action( 'save_post_post', 'ag_save_post_blog_fields' );

/* ---------------------------------------------------------------------
 * Titles & descriptions
 * ------------------------------------------------------------------ */

function ag_blog_document_title( $parts ) {
	if ( is_home() && ! is_front_page() ) {
		$parts['title'] = __( 'Blog', 'athens-groundhopper' );
	} elseif ( is_category() ) {
		$parts['title'] = ag_category_name( get_queried_object() ) . ' — ' . __( 'Blog', 'athens-groundhopper' );
	}
	return $parts;
}
add_filter( 'document_title_parts', 'ag_blog_document_title', 20 );

/**
 * Yoast builds <title> from the raw post title; use the shown language's.
 */
function ag_blog_yoast_title( $title ) {
	if ( is_singular( 'post' ) && ag_post_shows_greek( get_queried_object_id() ) ) {
		$el = trim( (string) get_post_meta( get_queried_object_id(), 'ag_title_el', true ) );
		if ( '' !== $el ) {
			return $el . ' - ' . get_bloginfo( 'name' );
		}
	}
	if ( ag_is_el() && is_home() && ! is_front_page() ) {
		return __( 'Blog', 'athens-groundhopper' ) . ' - ' . get_bloginfo( 'name' );
	}
	if ( ag_is_el() && is_category() ) {
		return ag_category_name( get_queried_object() ) . ' — ' . __( 'Blog', 'athens-groundhopper' ) . ' - ' . get_bloginfo( 'name' );
	}
	return $title;
}
add_filter( 'wpseo_title', 'ag_blog_yoast_title', 20 );
add_filter( 'wpseo_opengraph_title', 'ag_blog_yoast_title', 20 );

function ag_blog_page_url() {
	$page_id = (int) get_option( 'page_for_posts' );
	return $page_id ? get_permalink( $page_id ) : home_url( '/blog/' );
}
