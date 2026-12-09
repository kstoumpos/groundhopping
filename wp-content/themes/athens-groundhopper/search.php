<?php
/**
 * Search results, split in two:
 *
 * - Everything except Fixtures (Clubs, Grounds, AED Campaigns, Posts,
 *   Pages) — a separate, capped, unpaginated lookup, grouped by type.
 * - Fixtures — the main query/loop, fully paginated, since a popular
 *   club can turn up in hundreds of them; see ag_search_query() in
 *   functions.php, which restricts the main search query to just this
 *   post type.
 *
 * Done this way (rather than one paginated list mixing all types) so a
 * Club or Ground match is never buried behind several pages of matching
 * Fixtures. Fixture results use the same card as everywhere else
 * (Weekend Radar, Match Finder, the fixtures archive).
 *
 * @package Athens_Groundhopper
 */

get_header();

$ag_search_query = get_search_query();

$ag_other_results = array();
if ( '' !== trim( $ag_search_query ) ) {
	$ag_other_posts = get_posts( array(
		's'              => $ag_search_query,
		'post_type'      => ag_aed_paused() ? array( 'club', 'ground', 'post', 'page' ) : array( 'club', 'ground', 'campaign', 'post', 'page' ),
		'post_status'    => 'publish',
		'posts_per_page' => 24,
		'no_found_rows'  => true,
	) );
	foreach ( $ag_other_posts as $ag_post ) {
		$ag_other_results[ $ag_post->post_type ][] = $ag_post->ID;
	}
}

$ag_fixture_ids = array();
if ( have_posts() ) {
	while ( have_posts() ) {
		the_post();
		$ag_fixture_ids[] = get_the_ID();
	}
}

$ag_has_results = $ag_fixture_ids || $ag_other_results;

$ag_type_labels = array(
	'club'     => __( 'Clubs', 'athens-groundhopper' ),
	'ground'   => __( 'Grounds', 'athens-groundhopper' ),
	'campaign' => __( 'AED Campaigns', 'athens-groundhopper' ),
	'post'     => __( 'Posts', 'athens-groundhopper' ),
	'page'     => __( 'Pages', 'athens-groundhopper' ),
);
?>

<main id="main-content" tabindex="-1" class="bg-concrete-dark min-h-screen">
	<div class="max-w-[1200px] mx-auto w-full px-8 py-12">

		<h1 class="font-display font-normal text-h1 text-paper-light mb-2"><?php esc_html_e( 'Search', 'athens-groundhopper' ); ?></h1>
		<p class="text-body text-zinc-400 mb-6">
			<?php
			echo $ag_has_results
				/* translators: %s: search term */
				? sprintf( esc_html__( 'Results for “%s”.', 'athens-groundhopper' ), esc_html( $ag_search_query ) )
				/* translators: %s: search term */
				: sprintf( esc_html__( 'Nothing found for “%s”.', 'athens-groundhopper' ), esc_html( $ag_search_query ) );
			?>
		</p>

		<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex gap-2 mb-10">
			<input type="search" name="s" value="<?php echo esc_attr( $ag_search_query ); ?>" aria-label="<?php esc_attr_e( 'Search', 'athens-groundhopper' ); ?>"
				placeholder="<?php esc_attr_e( 'Search clubs, grounds, fixtures…', 'athens-groundhopper' ); ?>"
				class="ag-card px-3 py-2 text-sm bg-concrete-dark border border-zinc-700 text-paper-light">
			<button type="submit" class="ag-btn-primary text-xs"><?php esc_html_e( 'Search', 'athens-groundhopper' ); ?></button>
		</form>

		<?php if ( $ag_has_results ) : ?>

			<?php foreach ( array( 'club', 'ground', 'campaign', 'post', 'page' ) as $ag_type ) : ?>
				<?php if ( ! empty( $ag_other_results[ $ag_type ] ) ) : ?>
					<section class="mb-10">
						<h2 class="font-label text-label-sm uppercase text-zinc-400 mb-3">
							<?php echo esc_html( isset( $ag_type_labels[ $ag_type ] ) ? $ag_type_labels[ $ag_type ] : ucfirst( $ag_type ) ); ?>
						</h2>
						<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
							<?php foreach ( $ag_other_results[ $ag_type ] as $ag_id ) : ?>
								<div class="ag-card p-6">
									<h3 class="font-label font-semibold text-h3 text-paper-light">
										<a class="transition hover:text-hazard-yellow" href="<?php echo esc_url( get_permalink( $ag_id ) ); ?>">
											<?php echo esc_html( in_array( $ag_type, array( 'club', 'ground' ), true ) ? ag_display_name( $ag_id ) : get_the_title( $ag_id ) ); ?>
										</a>
									</h3>
									<?php if ( has_excerpt( $ag_id ) ) : ?>
										<div class="text-body-sm text-zinc-400 mt-2"><?php echo esc_html( get_the_excerpt( $ag_id ) ); ?></div>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>
			<?php endforeach; ?>

			<?php if ( $ag_fixture_ids ) : ?>
				<section>
					<h2 class="font-label text-label-sm uppercase text-zinc-400 mb-3"><?php esc_html_e( 'Fixtures', 'athens-groundhopper' ); ?></h2>
					<div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3 auto-rows-fr">
						<?php foreach ( $ag_fixture_ids as $ag_id ) : ?>
							<?php get_template_part( 'template-parts/fixture-card', null, array( 'post_id' => $ag_id ) ); ?>
						<?php endforeach; ?>
					</div>

					<div class="font-label text-label-sm uppercase text-zinc-400 mt-8">
						<?php
						the_posts_pagination( array(
							'prev_text' => '&larr; ' . esc_html__( 'Previous', 'athens-groundhopper' ),
							'next_text' => esc_html__( 'Next', 'athens-groundhopper' ) . ' &rarr;',
						) );
						?>
					</div>
				</section>
			<?php endif; ?>

		<?php else : ?>

			<?php get_template_part( 'template-parts/quick-links' ); ?>

		<?php endif; ?>

	</div>
</main>

<?php get_footer(); ?>
