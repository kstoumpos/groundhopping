<?php
/**
 * Template part: a complete Weekend Radar fixture card — tag, title,
 * ground + kickoff line, vibe note, transit tip, and a CTA to the ground.
 *
 * Classic-theme replacement for the old fixture-card-meta block. Renders
 * its own title rather than relying on the_title() separately, because the
 * title needs to sit between the tag row and the location line. Call it
 * with a post ID via $args:
 *   get_template_part( 'template-parts/fixture-card', null, array( 'post_id' => $id ) );
 *
 * Simplification worth knowing: the card's own border colour (wfl-purple
 * for a women's fixture in the original mockup) is NOT varied per post
 * here — only the tag pill and the CTA button change colour by
 * competition. The card border stays a uniform zinc-800 for all fixtures.
 * Ask if you want the border to vary too.
 *
 * @package Athens_Groundhopper
 * @var array $args
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = isset( $args['post_id'] ) ? (int) $args['post_id'] : get_the_ID();

if ( ! $post_id || 'fixture' !== get_post_type( $post_id ) ) {
	return;
}

$door_price   = get_post_meta( $post_id, 'ag_door_price', true );
$vibe_note    = get_post_meta( $post_id, 'ag_vibe_note', true );
$transit_note = get_post_meta( $post_id, 'ag_transit_note', true );
$ground_id    = (int) get_post_meta( $post_id, 'ag_ground_id', true );
$home_club_id = (int) get_post_meta( $post_id, 'ag_home_club_id', true );
$away_club_id = (int) get_post_meta( $post_id, 'ag_away_club_id', true );

$terms     = get_the_terms( $post_id, 'competition' );
$term      = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
$tag_label = $term ? $term->name : __( 'Fixture', 'athens-groundhopper' );
$tag_slug  = $term ? $term->slug : '';
$tag_class = ag_competition_pill_classes( $tag_slug );
$is_womens = ( false !== strpos( $tag_slug, 'women' ) || false !== strpos( $tag_slug, 'wfl' ) );
$cta_class = $is_womens
	? 'bg-wfl-purple text-white hover:bg-purple-700'
	: 'bg-paper-light text-black hover:bg-white';

$ground_name = $ground_id ? ag_display_name( $ground_id ) : '';
$ground_link = $ground_id ? get_permalink( $ground_id ) : '';
$kickoff     = ag_kickoff_short( $post_id ); // post_date IS kickoff, by convention — same format as the Weekend Radar map markers

// Reconstructed from the home/away clubs' own display names rather than the
// fixture's own stored post_title, which is always literal Greek (set once
// at import) — see ag_display_name() in functions.php.
$home_display_name = $home_club_id ? ag_display_name( $home_club_id ) : '';
$away_display_name = $away_club_id ? ag_display_name( $away_club_id ) : '';
$fixture_title      = ( $home_display_name && $away_display_name )
	? ag_vs( $home_display_name, $away_display_name )
	: get_the_title( $post_id );
?>
<div class="ag-fixture-card">

	<div class="flex justify-between items-start mb-1.5">
		<span class="<?php echo esc_attr( $tag_class ); ?> text-[10px] font-bold px-1.5 py-0.5 uppercase">
			<?php echo esc_html( $tag_label ); ?>
		</span>
		<?php if ( $door_price ) : ?>
			<span class="text-[10px] text-zinc-300"><?php esc_html_e( 'Door:', 'athens-groundhopper' ); ?> <?php echo esc_html( $door_price ); ?></span>
		<?php endif; ?>
	</div>

	<h3 class="font-display text-lg font-bold mt-0.5 mb-0.5 text-white h-[3.25rem] leading-[1.625rem]">
		<a class="flex items-center gap-1.5 text-white no-underline hover:text-hazard-yellow transition-colors" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
			<?php if ( $home_club_id ) : ?>
				<?php echo ag_club_logo_img( $home_club_id, 'w-5 h-5 object-contain shrink-0' ); // phpcs:ignore WordPress.Security.EscapeOutput -- helper already escapes alt/class ?>
			<?php endif; ?>
			<span><?php echo esc_html( $fixture_title ); ?></span>
			<?php if ( $away_club_id ) : ?>
				<?php echo ag_club_logo_img( $away_club_id, 'w-5 h-5 object-contain shrink-0' ); // phpcs:ignore WordPress.Security.EscapeOutput -- helper already escapes alt/class ?>
			<?php endif; ?>
		</a>
	</h3>

	<?php if ( $ground_name ) : ?>
		<div class="text-xs text-zinc-300 mb-2">
			<p>
				&#128205;
				<?php if ( $ground_link ) : ?>
					<a class="text-white no-underline hover:text-hazard-yellow" href="<?php echo esc_url( $ground_link ); ?>"><?php echo esc_html( $ground_name ); ?></a>
				<?php else : ?>
					<?php echo esc_html( $ground_name ); ?>
				<?php endif; ?>
			</p>
			<p>&#128336; <?php echo esc_html( $kickoff ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( $vibe_note ) : ?>
		<div class="bg-black border-l-2 border-hazard-yellow p-2 text-xs text-zinc-300 mb-2">
			<strong><?php esc_html_e( 'Vibe:', 'athens-groundhopper' ); ?></strong> <?php echo esc_html( $vibe_note ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $transit_note ) : ?>
		<div class="text-[11px] text-zinc-300 border-t border-zinc-700 pt-1.5 mb-2">
			&#128652; <strong><?php esc_html_e( 'Transit:', 'athens-groundhopper' ); ?></strong> <?php echo esc_html( $transit_note ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $ground_link ) : ?>
		<a class="block text-center w-full font-display font-bold text-xs uppercase py-1 rounded-md transition mt-auto <?php echo esc_attr( $cta_class ); ?>"
			href="<?php echo esc_url( $ground_link ); ?>">
			<?php esc_html_e( 'Ground Guide & Area Tips', 'athens-groundhopper' ); ?> &rarr;
		</a>
	<?php endif; ?>

</div>
