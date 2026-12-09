<?php
/**
 * Single story (/blog/<slug>/). Text comes in the page's language with a
 * fallback to the other one (see inc/blog.php); related clubs and grounds
 * are linked at the end, followed by three more stories.
 *
 * @package Athens_Groundhopper
 */

get_header();

while ( have_posts() ) :
	the_post();
	$ag_pid      = get_the_ID();
	$ag_cat      = ag_post_primary_category( $ag_pid );
	$ag_clubs    = array_filter( ag_post_related_ids( $ag_pid, 'club' ), static function ( $id ) {
		return 'publish' === get_post_status( $id );
	} );
	$ag_grounds  = array_filter( ag_post_related_ids( $ag_pid, 'ground' ), static function ( $id ) {
		return 'publish' === get_post_status( $id );
	} );
	?>
	<main id="main-content" tabindex="-1" class="bg-concrete-dark min-h-screen text-paper-light">

		<article <?php post_class(); ?>>
			<header class="relative overflow-hidden border-b border-zinc-800">
				<?php if ( has_post_thumbnail() ) : ?>
					<div class="absolute inset-0">
						<?php the_post_thumbnail( 'full', array( 'class' => 'w-full h-full object-cover opacity-40' ) ); ?>
						<div class="absolute inset-0 bg-gradient-to-t from-concrete-dark via-concrete-dark/70 to-transparent"></div>
					</div>
				<?php else : ?>
					<div class="absolute inset-0 ag-hero-glow"></div>
					<div class="absolute inset-0 ag-hero-grain"></div>
				<?php endif; ?>

				<div class="relative max-w-3xl mx-auto px-4 md:px-8 pt-16 md:pt-24 pb-10">
					<a href="<?php echo esc_url( ag_blog_page_url() ); ?>" class="font-label text-label-sm uppercase text-zinc-400 no-underline hover:text-hazard-yellow">&larr; <?php esc_html_e( 'All stories', 'athens-groundhopper' ); ?></a>
					<div class="flex flex-wrap items-center gap-3 mt-6 mb-4 font-mono text-[11px] uppercase tracking-[0.15em] text-zinc-300">
						<?php if ( $ag_cat ) : ?>
							<a href="<?php echo esc_url( get_category_link( $ag_cat ) ); ?>" class="ag-pill bg-hazard-yellow text-black no-underline"><?php echo esc_html( ag_category_name( $ag_cat ) ); ?></a>
						<?php endif; ?>
						<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( ag_greek_genitive_month( get_the_date( 'j F Y' ) ) ); ?></time>
						<span aria-hidden="true">·</span>
						<span>
							<?php
							/* translators: %d: minutes */
							echo esc_html( sprintf( _n( '%d min read', '%d min read', ag_reading_minutes( $ag_pid ), 'athens-groundhopper' ), ag_reading_minutes( $ag_pid ) ) );
							?>
						</span>
					</div>
					<h1 class="font-display text-4xl md:text-6xl font-bold leading-[0.95] tracking-tight m-0"><?php the_title(); ?></h1>
				</div>
			</header>

			<div class="max-w-3xl mx-auto px-4 md:px-8 py-12">
				<div class="ag-prose">
					<?php the_content(); ?>
				</div>

				<?php if ( $ag_clubs || $ag_grounds ) : ?>
					<aside class="mt-14 pt-8 border-t border-zinc-800">
						<?php if ( $ag_clubs ) : ?>
							<h2 class="font-label text-label-sm uppercase tracking-widest text-zinc-400 mb-3"><?php esc_html_e( 'Clubs in this story', 'athens-groundhopper' ); ?></h2>
							<div class="flex flex-wrap gap-2 mb-6">
								<?php foreach ( $ag_clubs as $ag_id ) : ?>
									<a href="<?php echo esc_url( get_permalink( $ag_id ) ); ?>" class="inline-flex items-center gap-2 ag-card rounded-full pl-2 pr-4 py-1.5 text-body-sm text-paper-light no-underline hover:border-hazard-yellow transition-colors">
										<?php echo ag_club_logo_img( $ag_id, 'w-6 h-6 object-contain' ); // phpcs:ignore WordPress.Security.EscapeOutput -- helper escapes ?>
										<?php echo esc_html( ag_display_name( $ag_id ) ); ?>
									</a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
						<?php if ( $ag_grounds ) : ?>
							<h2 class="font-label text-label-sm uppercase tracking-widest text-zinc-400 mb-3"><?php esc_html_e( 'Grounds in this story', 'athens-groundhopper' ); ?></h2>
							<div class="flex flex-wrap gap-2">
								<?php foreach ( $ag_grounds as $ag_id ) : ?>
									<a href="<?php echo esc_url( get_permalink( $ag_id ) ); ?>" class="inline-flex items-center gap-2 ag-card rounded-full px-4 py-1.5 text-body-sm text-paper-light no-underline hover:border-hazard-yellow transition-colors">
										📍 <?php echo esc_html( ag_display_name( $ag_id ) ); ?>
									</a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</aside>
				<?php endif; ?>
			</div>
		</article>

		<?php
		$ag_more = get_posts( array(
			'post_type'      => 'post',
			'posts_per_page' => 3,
			'post__not_in'   => array( $ag_pid ),
		) );
		if ( $ag_more ) :
			?>
			<section class="border-t border-zinc-800">
				<div class="max-w-6xl mx-auto px-4 md:px-8 py-12">
					<h2 class="font-display text-2xl font-bold mb-6"><?php esc_html_e( 'More stories', 'athens-groundhopper' ); ?></h2>
					<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
						<?php foreach ( $ag_more as $ag_post ) : ?>
							<?php get_template_part( 'template-parts/post-card', null, array( 'post_id' => $ag_post->ID ) ); ?>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php get_template_part( 'template-parts/newsletter' ); ?>
	</main>
	<?php
endwhile;

get_footer();
