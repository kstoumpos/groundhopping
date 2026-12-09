<?php
/**
 * Fixtures archive. Toggles between Upcoming (soonest kickoff first) and
 * Results (most recent kickoff first) via ?view=upcoming|results — see
 * ag_fixture_archive_query() in functions.php, which rewrites the main
 * query's date range and order before this template runs. Each card is
 * the same template-parts/fixture-card.php used on the homepage's
 * Weekend Radar and Match Finder.
 *
 * @package Athens_Groundhopper
 */

get_header();

$ag_view = ( isset( $_GET['view'] ) && 'results' === $_GET['view'] ) ? 'results' : 'upcoming'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view toggle, no state change
?>

<main id="main-content" tabindex="-1" class="bg-concrete-dark min-h-screen">
	<div class="max-w-[1200px] mx-auto w-full px-8 py-12">

		<div class="flex items-center justify-between flex-wrap gap-4 mb-8">
			<h1 class="font-display font-normal text-h1 text-paper-light"><?php esc_html_e( 'Fixtures', 'athens-groundhopper' ); ?></h1>
			<div class="flex gap-2">
				<a href="<?php echo esc_url( get_post_type_archive_link( 'fixture' ) ); ?>"
					class="font-label text-label-sm uppercase px-2.5 py-1 rounded-md transition <?php echo esc_attr( 'upcoming' === $ag_view ? 'bg-paper-light text-black hover:bg-white' : 'bg-zinc-800 text-zinc-300 hover:bg-zinc-700' ); ?>">
					<?php esc_html_e( 'Upcoming', 'athens-groundhopper' ); ?>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'view', 'results', get_post_type_archive_link( 'fixture' ) ) ); ?>"
					class="font-label text-label-sm uppercase px-2.5 py-1 rounded-md transition <?php echo esc_attr( 'results' === $ag_view ? 'bg-paper-light text-black hover:bg-white' : 'bg-zinc-800 text-zinc-300 hover:bg-zinc-700' ); ?>">
					<?php esc_html_e( 'Results', 'athens-groundhopper' ); ?>
				</a>
			</div>
		</div>

		<div class="bg-black border-l-2 border-hazard-yellow p-3 text-body-sm text-zinc-300 mb-6 flex items-start gap-2">
			<span aria-hidden="true">&#128260;</span>
			<p><?php esc_html_e( 'Fixture details are refreshed weekly. Kickoffs, grounds and prices can move — worth a quick check again a few days before you travel.', 'athens-groundhopper' ); ?></p>
		</div>

		<?php if ( have_posts() ) : ?>
			<div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3 auto-rows-fr">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/fixture-card', null, array( 'post_id' => get_the_ID() ) );
				endwhile;
				?>
			</div>

			<div class="font-label text-label-sm uppercase text-zinc-400 mt-8">
				<?php
				the_posts_pagination( array(
					'prev_text' => '&larr; ' . esc_html__( 'Previous', 'athens-groundhopper' ),
					'next_text' => esc_html__( 'Next', 'athens-groundhopper' ) . ' &rarr;',
				) );
				?>
			</div>
			<?php
		else :
			?>
			<p class="text-body text-zinc-400 border border-dashed border-zinc-700 p-6">
				<?php echo esc_html( 'results' === $ag_view ? __( 'No results yet.', 'athens-groundhopper' ) : __( 'No upcoming fixtures scheduled.', 'athens-groundhopper' ) ); ?>
			</p>
			<?php
		endif;
		?>

	</div>
</main>

<?php get_footer(); ?>
