<?php
/**
 * Template part: AED campaign progress + donate link.
 *
 * Shows the campaign's third-party embed widget (ag_embed_code) when one's
 * been set, otherwise falls back to the theme's own progress bar
 * (ag_goal_amount/ag_raised_amount). Either way, donating itself happens
 * on that third-party platform — ag_campaign_url — not on this site; see
 * ag_campaign_embed_metabox() in functions.php for where admins set both.
 *
 * Call it with a post ID via the $args param (WP 5.5+):
 *   get_template_part( 'template-parts/campaign-progress', null, array( 'post_id' => $id ) );
 * Pass 'hide_details_link' => true when this is already being rendered on
 * the campaign's own single page, so it doesn't link to itself.
 *
 * @package Athens_Groundhopper
 * @var array $args
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = isset( $args['post_id'] ) ? (int) $args['post_id'] : get_the_ID();

if ( ! $post_id || 'campaign' !== get_post_type( $post_id ) ) {
	return;
}

$goal              = (float) get_post_meta( $post_id, 'ag_goal_amount', true );
$raised            = (float) get_post_meta( $post_id, 'ag_raised_amount', true );
$status            = get_post_meta( $post_id, 'ag_status', true );
$percent           = $goal > 0 ? min( 100, round( ( $raised / $goal ) * 100 ) ) : 0;
$embed_code        = get_post_meta( $post_id, 'ag_embed_code', true );
$campaign_url      = get_post_meta( $post_id, 'ag_campaign_url', true );
$hide_details_link = ! empty( $args['hide_details_link'] ); // set true when this is already rendered on the campaign's own single page — no point linking to itself.
?>
<div class="ag-campaign-progress">

	<?php if ( 'funded' === $status || 'installed' === $status ) : ?>
		<span class="ag-pill inline-block font-label font-semibold text-label-sm uppercase tracking-[0.4px] text-white bg-amf-red-deep px-3 py-1 mb-3">
			<?php echo esc_html( 'installed' === $status ? __( 'AED installed', 'athens-groundhopper' ) : __( 'Fully funded', 'athens-groundhopper' ) ); ?>
		</span>
	<?php endif; ?>

	<?php if ( $embed_code ) : ?>
		<!--
			Trusted, admin-only input — see ag_campaign_embed_metabox() in
			functions.php. Deliberately not escaped: it's the whole point,
			an <iframe>/<script> widget from the chosen crowdfunding/
			donation platform, saved outside register_post_meta's normal
			(tag-stripping) sanitization.
		-->
		<div class="ag-campaign-embed">
			<?php echo $embed_code; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- see comment above. ?>
		</div>
	<?php else : ?>
		<!-- No third-party widget set yet — fall back to the built-in bar. -->
		<div class="ag-progress-track" role="progressbar"
			aria-valuenow="<?php echo esc_attr( $percent ); ?>"
			aria-valuemin="0"
			aria-valuemax="100"
			aria-label="<?php esc_attr_e( 'Funds raised toward this ground’s AED', 'athens-groundhopper' ); ?>">
			<div class="ag-progress-fill" style="width: <?php echo esc_attr( $percent ); ?>%;"></div>
		</div>

		<div class="flex justify-between mt-2 font-sans text-caption text-zinc-400">
			<span><?php echo esc_html( sprintf( /* translators: 1: amount raised, 2: goal */ __( '%1$s raised of %2$s', 'athens-groundhopper' ), ag_format_eur( $raised ), ag_format_eur( $goal ) ) ); ?></span>
			<span><?php echo esc_html( $percent ); ?>%</span>
		</div>
	<?php endif; ?>

	<?php if ( $campaign_url && ( 'active' === $status || ! $status ) ) : ?>
		<a class="ag-btn-primary w-full mt-4" href="<?php echo esc_url( $campaign_url ); ?>" target="_blank" rel="noopener">
			<?php esc_html_e( 'Donate on the platform', 'athens-groundhopper' ); ?> &rarr;
		</a>
	<?php endif; ?>

	<?php if ( ! $hide_details_link && ( 'active' === $status || ! $status ) ) : ?>
		<a class="block text-center text-xs font-label uppercase tracking-[0.4px] text-zinc-400 hover:text-hazard-yellow transition mt-3"
			href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
			<?php esc_html_e( 'Full campaign details', 'athens-groundhopper' ); ?> &rarr;
		</a>
	<?php endif; ?>

</div>
