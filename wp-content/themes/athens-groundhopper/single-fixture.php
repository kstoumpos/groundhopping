<?php
/**
 * Single Fixture — the page every fixture link on the site points to
 * (Weekend Radar, Match Finder, the fixture card's own title and CTA).
 * Full match detail: competition + status, both clubs' crests, kickoff
 * (or final score once the fixture is finished), ground with a link to
 * its own guide/map, door price, vibe note, and transit tip.
 *
 * `fixture` only supports 'title' + 'custom-fields' (see
 * ag_register_fixture_cpt() in functions.php) — there's no the_content()
 * here, this page is built entirely from post meta.
 *
 * @package Athens_Groundhopper
 */

get_header();
?>

<main id="main-content" tabindex="-1" class="bg-concrete-dark min-h-screen">

	<?php
	while ( have_posts() ) :
		the_post();
		$post_id = get_the_ID();

		$home_club_id = (int) get_post_meta( $post_id, 'ag_home_club_id', true );
		$away_club_id = (int) get_post_meta( $post_id, 'ag_away_club_id', true );
		$ground_id    = (int) get_post_meta( $post_id, 'ag_ground_id', true );
		$status       = get_post_meta( $post_id, 'ag_status', true );
		$home_score   = get_post_meta( $post_id, 'ag_home_score', true );
		$away_score   = get_post_meta( $post_id, 'ag_away_score', true );
		$door_price   = get_post_meta( $post_id, 'ag_door_price', true );
		$vibe_note    = get_post_meta( $post_id, 'ag_vibe_note', true );
		$transit_note = get_post_meta( $post_id, 'ag_transit_note', true );

		$has_score = 'finished' === $status && '' !== $home_score && '' !== $away_score;

		$home_name = $home_club_id ? ag_display_name( $home_club_id ) : '';
		$away_name = $away_club_id ? ag_display_name( $away_club_id ) : '';
		$home_link = $home_club_id ? get_permalink( $home_club_id ) : '';
		$away_link = $away_club_id ? get_permalink( $away_club_id ) : '';

		$ground_name = $ground_id ? ag_display_name( $ground_id ) : '';
		$ground_link = $ground_id ? get_permalink( $ground_id ) : '';
		$address     = $ground_id ? get_post_meta( $ground_id, 'ag_address', true ) : '';

		$kickoff = ag_kickoff_long( $post_id ); // post_date IS kickoff, by convention — see fixture-card.php

		$terms       = get_the_terms( $post_id, 'competition' );
		$term        = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
		$tag_label   = $term ? $term->name : __( 'Fixture', 'athens-groundhopper' );
		$tag_slug    = $term ? $term->slug : '';
		$tag_class   = ag_competition_pill_classes( $tag_slug );
		$is_womens   = ( false !== strpos( $tag_slug, 'women' ) || false !== strpos( $tag_slug, 'wfl' ) );
		$cta_class   = $is_womens
			? 'bg-wfl-purple text-white hover:bg-purple-700'
			: 'bg-paper-light text-black hover:bg-white';
		$status_label   = ag_fixture_status_label( $status );
		$status_classes = ag_fixture_status_classes( $status );
		?>

		<div class="max-w-[800px] mx-auto w-full px-6 md:px-8 py-12">

			<div class="flex justify-between items-center mb-8">
				<span class="<?php echo esc_attr( $tag_class ); ?> text-xs font-bold px-2 py-1 uppercase">
					<?php echo esc_html( $tag_label ); ?>
				</span>
				<?php if ( $status_label ) : ?>
					<span class="<?php echo esc_attr( $status_classes ); ?> text-xs font-bold px-2 py-1 uppercase">
						<?php echo esc_html( $status_label ); ?>
					</span>
				<?php endif; ?>
			</div>

			<div class="grid grid-cols-[1fr_auto_1fr] items-center gap-4 md:gap-8 mb-8">

				<div class="text-center">
					<?php if ( $home_link ) : ?>
						<a class="flex flex-col items-center gap-3 hover:text-hazard-yellow" href="<?php echo esc_url( $home_link ); ?>">
					<?php else : ?>
						<div class="flex flex-col items-center gap-3">
					<?php endif; ?>
						<?php if ( $home_club_id ) : ?>
							<div class="w-20 h-20 md:w-24 md:h-24 flex items-center justify-center shrink-0">
								<?php echo ag_club_logo_img( $home_club_id, 'max-w-full max-h-full object-contain' ); // phpcs:ignore WordPress.Security.EscapeOutput -- helper already escapes alt/class ?>
							</div>
						<?php endif; ?>
						<span class="font-display font-bold text-base md:text-lg text-paper-light leading-tight"><?php echo esc_html( $home_name ); ?></span>
					<?php if ( $home_link ) : ?>
						</a>
					<?php else : ?>
						</div>
					<?php endif; ?>
				</div>

				<div class="text-center px-2">
					<?php if ( $has_score ) : ?>
						<div class="font-display text-h2 font-bold text-paper-light tabular-nums whitespace-nowrap">
							<?php echo esc_html( $home_score . '–' . $away_score ); ?>
						</div>
					<?php else : ?>
						<div class="font-display text-h3 font-bold text-zinc-400"><?php esc_html_e( 'vs', 'athens-groundhopper' ); ?></div>
					<?php endif; ?>
				</div>

				<div class="text-center">
					<?php if ( $away_link ) : ?>
						<a class="flex flex-col items-center gap-3 hover:text-hazard-yellow" href="<?php echo esc_url( $away_link ); ?>">
					<?php else : ?>
						<div class="flex flex-col items-center gap-3">
					<?php endif; ?>
						<?php if ( $away_club_id ) : ?>
							<div class="w-20 h-20 md:w-24 md:h-24 flex items-center justify-center shrink-0">
								<?php echo ag_club_logo_img( $away_club_id, 'max-w-full max-h-full object-contain' ); // phpcs:ignore WordPress.Security.EscapeOutput -- helper already escapes alt/class ?>
							</div>
						<?php endif; ?>
						<span class="font-display font-bold text-base md:text-lg text-paper-light leading-tight"><?php echo esc_html( $away_name ); ?></span>
					<?php if ( $away_link ) : ?>
						</a>
					<?php else : ?>
						</div>
					<?php endif; ?>
				</div>

			</div>

			<p class="text-center text-body text-zinc-300 mb-2 <?php echo esc_attr( 'postponed' === $status ? 'line-through text-zinc-400' : '' ); ?>">
				&#128336; <?php echo esc_html( $kickoff ); ?>
			</p>

			<p class="text-center text-[11px] font-mono uppercase tracking-wide text-zinc-400 mb-10">
				&#128260; <?php esc_html_e( 'Updated weekly — confirm again a few days out', 'athens-groundhopper' ); ?>
			</p>

			<?php if ( $ground_name ) : ?>
				<div class="ag-card p-6 mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
					<div>
						<p class="font-label text-label-sm uppercase text-zinc-400 mb-1"><?php esc_html_e( 'Ground', 'athens-groundhopper' ); ?></p>
						<p class="font-display text-h3 text-paper-light">
							&#128205;
							<?php if ( $ground_link ) : ?>
								<a class="text-white no-underline hover:text-hazard-yellow" href="<?php echo esc_url( $ground_link ); ?>"><?php echo esc_html( $ground_name ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $ground_name ); ?>
							<?php endif; ?>
						</p>
						<?php if ( $address ) : ?>
							<p class="text-body-sm text-zinc-400 mt-1"><?php echo esc_html( $address ); ?></p>
						<?php endif; ?>
					</div>
					<?php if ( $door_price ) : ?>
						<div class="shrink-0 text-left md:text-right">
							<p class="font-label text-label-sm uppercase text-zinc-400 mb-1"><?php esc_html_e( 'Door', 'athens-groundhopper' ); ?></p>
							<p class="text-body text-paper-light font-semibold"><?php echo esc_html( $door_price ); ?></p>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $vibe_note ) : ?>
				<div class="bg-black border-l-2 border-hazard-yellow p-4 text-body-sm text-zinc-300 mb-4">
					<strong class="text-paper-light"><?php esc_html_e( 'Vibe:', 'athens-groundhopper' ); ?></strong> <?php echo esc_html( $vibe_note ); ?>
				</div>
			<?php endif; ?>

			<?php if ( $transit_note ) : ?>
				<div class="text-body-sm text-zinc-300 border-t border-zinc-700 pt-3 mb-8">
					&#128652; <strong class="text-paper-light"><?php esc_html_e( 'Transit:', 'athens-groundhopper' ); ?></strong> <?php echo esc_html( $transit_note ); ?>
				</div>
			<?php endif; ?>

			<?php if ( $ground_link ) : ?>
				<a class="block text-center w-full font-display font-bold text-sm uppercase py-2 rounded-md transition <?php echo esc_attr( $cta_class ); ?>"
					href="<?php echo esc_url( $ground_link ); ?>">
					<?php esc_html_e( 'Ground Guide & Area Tips', 'athens-groundhopper' ); ?> &rarr;
				</a>
			<?php endif; ?>

		</div>

		<?php
	endwhile;
	?>

</main>

<?php get_footer(); ?>
