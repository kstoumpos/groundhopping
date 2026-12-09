<?php
/**
 * One-off cleanup: delete Super League 2 and WFL fixture posts whose home
 * club is not Attica-based.
 *
 * Why this is needed: the `wp ag-import fixtures` command only creates or
 * updates posts for rows present in the CSV it's given — it never deletes
 * a post for a row that's been removed from the CSV. The sl2-fixtures.csv
 * and wfl-fixtures.csv files were briefly imported with full-season data
 * (including away games outside Attica) before being trimmed back down to
 * Attica-only home fixtures, so those away-game posts are still live on
 * the site. This script removes exactly those orphaned posts by checking
 * each fixture's actual home club against the Attica roster, rather than
 * relying on a blank venue (some real Attica fixtures - e.g. Marko's -
 * also have no ground post yet, so "no venue" alone is not a safe signal).
 *
 * Usage (from the theme directory):
 *     wp eval-file data/cleanup-non-attica-fixtures.php
 *     wp eval-file data/cleanup-non-attica-fixtures.php --dry-run   (just lists what would be deleted)
 */

$dry_run = ! empty( $assoc_args['dry-run'] );

$sl2_attica = array(
	'ATHENS KALLITHEA',
	"ΜΑΡΚΟ (Super League 2)",
	"ΟΛΥΜΠΙΑΚΟΣ Β'",
	'ΠΑΝΙΩΝΙΟΣ Γ.Σ.Σ.',
);

$wfl_attica = array(
	'ΑΕΚ ΓΥΝΑΙΚΩΝ',
	'ΠΑΝΑΘΗΝΑΙΚΟΣ ΓΥΝΑΙΚΩΝ',
	'ΚΗΦΙΣΙΑ ΓΥΝΑΙΚΩΝ',
	'ΟΔΥΣΣΕΑΣ ΜΟΣΧΑΤΟΥ ΓΥΝΑΙΚΩΝ',
	'ΑΓΙΑ ΠΑΡΑΣΚΕΥΗ ΓΥΝΑΙΚΩΝ',
);

$competitions = array(
	'Super League 2'        => $sl2_attica,
	"Women's Football League" => $wfl_attica,
);

$deleted = 0;
$kept    = 0;

foreach ( $competitions as $competition_name => $attica_clubs ) {
	$posts = get_posts( array(
		'post_type'      => 'fixture',
		'posts_per_page' => -1,
		'post_status'    => 'any',
		'tax_query'      => array(
			array(
				'taxonomy' => 'competition',
				'field'    => 'name',
				'terms'    => $competition_name,
			),
		),
	) );

	foreach ( $posts as $post ) {
		$home_club_id = get_post_meta( $post->ID, 'ag_home_club_id', true );
		$home_title   = $home_club_id ? get_the_title( $home_club_id ) : '';

		if ( in_array( $home_title, $attica_clubs, true ) ) {
			++$kept;
			continue;
		}

		if ( $dry_run ) {
			WP_CLI::log( "[dry-run] Would delete: {$post->post_title} (#{$post->ID}, {$competition_name})" );
		} else {
			wp_delete_post( $post->ID, true );
			WP_CLI::log( "Deleted: {$post->post_title} (#{$post->ID}, {$competition_name})" );
		}
		++$deleted;
	}
}

WP_CLI::success( ( $dry_run ? '[dry-run] Would delete ' : 'Deleted ' ) . "{$deleted} non-Attica fixture(s); kept {$kept} Attica fixture(s)." );
