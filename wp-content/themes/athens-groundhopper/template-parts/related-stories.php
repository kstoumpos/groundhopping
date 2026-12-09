<?php
/**
 * Template part: "From the blog" — stories linked to the current club or
 * ground (via the "Σχετικές ομάδες & γήπεδα" box on a story). Prints
 * nothing when there are none.
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ag_type    = isset( $args['type'] ) ? $args['type'] : get_post_type();
$ag_stories = ag_stories_for( get_the_ID(), $ag_type, 3 );
if ( ! $ag_stories ) {
	return;
}
?>
<section class="border-t border-zinc-800">
	<div class="max-w-[1200px] mx-auto w-full px-8 py-10">
		<h2 class="font-display text-2xl font-bold text-paper-light mb-6"><?php esc_html_e( 'From the blog', 'athens-groundhopper' ); ?></h2>
		<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
			<?php foreach ( $ag_stories as $ag_story ) : ?>
				<?php get_template_part( 'template-parts/post-card', null, array( 'post_id' => $ag_story->ID ) ); ?>
			<?php endforeach; ?>
		</div>
	</div>
</section>
