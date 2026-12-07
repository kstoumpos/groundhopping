<?php
/**
 * Single AED Campaign.
 *
 * @package Athens_Groundhopper
 */

get_header();
?>

<main id="main-content" tabindex="-1" class="bg-concrete-dark min-h-screen">

	<?php
	while ( have_posts() ) :
		the_post();
		?>

		<?php if ( has_post_thumbnail() ) : ?>
			<div class="max-w-[1200px] mx-auto w-full px-8 pt-8">
				<?php the_post_thumbnail( 'large', array( 'class' => 'w-full aspect-[16/6] object-cover border border-zinc-800' ) ); ?>
			</div>
		<?php endif; ?>

		<div class="max-w-[1200px] mx-auto w-full px-8 pt-8">
			<h1 class="font-display font-normal text-h1 text-paper-light"><?php the_title(); ?></h1>
		</div>

		<div class="max-w-[1200px] mx-auto w-full px-8 py-10 grid grid-cols-1 md:grid-cols-[1fr_360px] gap-12 items-start">

			<div>
				<h2 class="font-label font-semibold text-h3 text-paper-light mb-4"><?php esc_html_e( 'Why this ground needs an AED', 'athens-groundhopper' ); ?></h2>
				<div class="text-body text-zinc-400"><?php the_content(); ?></div>
			</div>

			<div class="ag-card p-6 sticky top-24">
				<?php get_template_part( 'template-parts/campaign-progress', null, array( 'post_id' => get_the_ID(), 'hide_details_link' => true ) ); ?>
			</div>

		</div>

		<?php
	endwhile;
	?>

</main>

<?php get_footer(); ?>
