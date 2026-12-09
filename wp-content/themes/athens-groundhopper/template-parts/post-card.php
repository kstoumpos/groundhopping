<?php
/**
 * Template part: story card (blog index, category pages, "More stories",
 * "From the blog" on club/ground pages). Expects to run inside the loop or
 * with $args['post_id'].
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ag_pid  = isset( $args['post_id'] ) ? (int) $args['post_id'] : get_the_ID();
$ag_cat  = ag_post_primary_category( $ag_pid );
$ag_link = get_permalink( $ag_pid );
?>
<article class="ag-card rounded-md overflow-hidden flex flex-col transition-colors hover:border-hazard-yellow">
	<a href="<?php echo esc_url( $ag_link ); ?>" class="block aspect-[16/9] bg-concrete-dark overflow-hidden" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail( $ag_pid ) ) : ?>
			<?php echo get_the_post_thumbnail( $ag_pid, 'medium_large', array( 'class' => 'w-full h-full object-cover' ) ); ?>
		<?php else : ?>
			<div class="w-full h-full ag-hero-glow relative">
				<div class="absolute inset-0 ag-hero-grain"></div>
				<span class="absolute bottom-3 left-4 font-crest text-paper-light/30 text-3xl">GH</span>
			</div>
		<?php endif; ?>
	</a>
	<div class="p-5 flex flex-col gap-2 flex-1">
		<div class="flex items-center gap-3 font-mono text-[11px] uppercase tracking-[0.15em] text-zinc-400">
			<?php if ( $ag_cat ) : ?>
				<a href="<?php echo esc_url( get_category_link( $ag_cat ) ); ?>" class="text-hazard-yellow no-underline hover:underline"><?php echo esc_html( ag_category_name( $ag_cat ) ); ?></a>
				<span aria-hidden="true">·</span>
			<?php endif; ?>
			<time datetime="<?php echo esc_attr( get_the_date( 'c', $ag_pid ) ); ?>"><?php echo esc_html( get_the_date( 'j M Y', $ag_pid ) ); ?></time>
		</div>
		<h3 class="font-display text-xl font-bold leading-snug m-0">
			<a href="<?php echo esc_url( $ag_link ); ?>" class="text-paper-light no-underline hover:text-hazard-yellow transition-colors"><?php echo esc_html( get_the_title( $ag_pid ) ); ?></a>
		</h3>
		<p class="text-body text-zinc-400 m-0"><?php echo esc_html( wp_trim_words( get_the_excerpt( $ag_pid ), 28 ) ); ?></p>
		<a href="<?php echo esc_url( $ag_link ); ?>" class="mt-auto pt-2 font-label text-label-sm uppercase text-paper-light no-underline hover:text-hazard-yellow transition-colors">
			<?php esc_html_e( 'Read the story', 'athens-groundhopper' ); ?> &rarr;
		</a>
	</div>
</article>
