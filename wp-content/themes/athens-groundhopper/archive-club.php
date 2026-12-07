<?php
/**
 * Clubs archive.
 *
 * @package Athens_Groundhopper
 */

get_header();
?>

<main id="main-content" tabindex="-1" class="bg-concrete-dark min-h-screen">
	<div class="max-w-[1200px] mx-auto w-full px-8 py-12">

		<h1 class="font-display font-normal text-h1 text-paper-light mb-8"><?php esc_html_e( 'Clubs', 'athens-groundhopper' ); ?></h1>

		<?php if ( have_posts() ) : ?>
			<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
				<?php
				while ( have_posts() ) :
					the_post();
					$club_id   = get_the_ID();
					$ground_id = (int) get_post_meta( $club_id, 'ag_home_ground_id', true );
					?>
					<div class="ag-card p-6">
						<div class="flex items-center gap-3 mb-1">
							<?php if ( has_post_thumbnail() ) : ?>
								<div class="w-10 h-10 p-1 flex items-center justify-center shrink-0 bg-paper-light/5">
									<?php the_post_thumbnail( 'ag-club-logo', array( 'class' => 'max-w-full max-h-full object-contain' ) ); ?>
								</div>
							<?php endif; ?>
							<h3 class="font-label font-semibold text-h3 text-paper-light">
								<a class="transition hover:text-hazard-yellow" href="<?php the_permalink(); ?>"><?php echo esc_html( ag_display_name( $club_id ) ); ?></a>
							</h3>
						</div>
						<?php if ( has_excerpt() || get_the_content() ) : ?>
							<div class="text-body-sm text-zinc-400 mt-2"><?php the_excerpt(); ?></div>
						<?php elseif ( $ground_id && get_post( $ground_id ) ) : ?>
							<p class="text-body-sm text-zinc-400 mt-2"><?php echo esc_html( sprintf( /* translators: %s: ground name */ __( 'Plays at %s', 'athens-groundhopper' ), ag_display_name( $ground_id ) ) ); ?></p>
						<?php endif; ?>
					</div>
					<?php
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
			<p class="text-body text-zinc-400"><?php esc_html_e( 'No clubs added yet.', 'athens-groundhopper' ); ?></p>
			<?php
		endif;
		?>

	</div>
</main>

<?php get_footer(); ?>
