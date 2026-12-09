<?php
/**
 * Template part: the blog listing — shared by home.php (/blog/) and
 * category.php (/blog/category/<slug>/).
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ag_current = is_category() ? get_queried_object() : null;
?>
<main id="main-content" tabindex="-1" class="bg-concrete-dark min-h-screen text-paper-light">

	<section class="border-b border-zinc-800">
		<div class="max-w-6xl mx-auto px-4 md:px-8 pt-14 pb-10">
			<p class="font-mono text-[11px] uppercase tracking-[0.25em] text-hazard-yellow/90 mb-3">
				<?php echo esc_html( $ag_current ? ag_category_name( $ag_current ) : __( 'Blog', 'athens-groundhopper' ) ); ?>
			</p>
			<h1 class="font-display text-4xl md:text-5xl font-bold leading-[0.95] tracking-tight mb-4 max-w-3xl">
				<?php esc_html_e( 'Stories from the terraces.', 'athens-groundhopper' ); ?>
			</h1>
			<p class="text-body-lg text-zinc-300 max-w-2xl m-0">
				<?php esc_html_e( 'Club histories, great days and the people who keep amateur football in Athens going — told from the stands.', 'athens-groundhopper' ); ?>
			</p>

			<?php $ag_cats = ag_blog_nav_categories(); ?>
			<?php if ( $ag_cats ) : ?>
				<nav class="flex flex-wrap gap-2 mt-8" aria-label="<?php esc_attr_e( 'Story categories', 'athens-groundhopper' ); ?>">
					<a href="<?php echo esc_url( ag_blog_page_url() ); ?>" class="ag-pill no-underline <?php echo esc_attr( $ag_current ? 'bg-transparent border border-zinc-700 text-zinc-300 hover:border-hazard-yellow' : 'bg-hazard-yellow text-black' ); ?>"<?php echo $ag_current ? '' : ' aria-current="page"'; ?>>
						<?php esc_html_e( 'All stories', 'athens-groundhopper' ); ?>
					</a>
					<?php foreach ( $ag_cats as $ag_term ) : ?>
						<?php $ag_on = $ag_current && (int) $ag_current->term_id === (int) $ag_term->term_id; ?>
						<a href="<?php echo esc_url( get_category_link( $ag_term ) ); ?>" class="ag-pill no-underline <?php echo esc_attr( $ag_on ? 'bg-hazard-yellow text-black' : 'bg-transparent border border-zinc-700 text-zinc-300 hover:border-hazard-yellow' ); ?>"<?php echo $ag_on ? ' aria-current="page"' : ''; ?>>
							<?php echo esc_html( ag_category_name( $ag_term ) ); ?>
						</a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
		</div>
	</section>

	<div class="max-w-6xl mx-auto px-4 md:px-8 py-12">
		<?php if ( have_posts() ) : ?>
			<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/post-card' );
				endwhile;
				?>
			</div>

			<div class="mt-12 font-label text-label-sm uppercase text-zinc-400">
				<?php
				the_posts_pagination( array(
					'prev_text' => '&larr; ' . esc_html__( 'Previous', 'athens-groundhopper' ),
					'next_text' => esc_html__( 'Next', 'athens-groundhopper' ) . ' &rarr;',
				) );
				?>
			</div>
		<?php else : ?>
			<div class="ag-card rounded-md p-10 text-center max-w-xl mx-auto">
				<p class="font-display text-2xl font-bold mb-2"><?php esc_html_e( 'The first stories are on their way.', 'athens-groundhopper' ); ?></p>
				<p class="text-body text-zinc-400 m-0">
					<?php esc_html_e( 'Know a club story that deserves telling?', 'athens-groundhopper' ); ?>
					<a href="<?php echo esc_url( ag_contact_page_url() ); ?>" class="text-hazard-yellow"><?php esc_html_e( 'Tell us about it.', 'athens-groundhopper' ); ?></a>
				</p>
			</div>
		<?php endif; ?>
	</div>

	<?php get_template_part( 'template-parts/newsletter' ); ?>
</main>
