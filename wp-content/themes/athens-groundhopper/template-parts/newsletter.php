<?php
/**
 * Template part: mailing-list sign-up block (homepage). Posts to
 * admin-post.php → ag_handle_newsletter() in inc/newsletter.php, which
 * redirects back here with ?ag_newsletter=<status>#newsletter.
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ag_nl_status = isset( $_GET['ag_newsletter'] ) ? sanitize_key( wp_unslash( $_GET['ag_newsletter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only status flag

$ag_nl_notices = array(
	'ok'      => array( 'border-spray-neon', __( 'You’re on the list. We’ll be in touch when there’s news — and when the app is ready.', 'athens-groundhopper' ) ),
	'invalid' => array( 'border-amf-red', __( 'That email address doesn’t look right. Please check it and try again.', 'athens-groundhopper' ) ),
	'consent' => array( 'border-amf-red', __( 'Please tick the box so we know it’s OK to email you.', 'athens-groundhopper' ) ),
	'expired' => array( 'border-amf-red', __( 'The form expired before it was sent. Please try again.', 'athens-groundhopper' ) ),
	'limit'   => array( 'border-amf-red', __( 'Too many attempts in a short time. Please try again in an hour.', 'athens-groundhopper' ) ),
);
?>
<section id="newsletter" class="bg-card-dark text-paper-light scroll-mt-24">
	<div class="max-w-6xl mx-auto px-4 py-16 grid gap-10 md:grid-cols-2 items-center">

		<div>
			<p class="font-mono text-[11px] uppercase tracking-[0.25em] text-hazard-yellow/90 mb-3"><?php esc_html_e( 'Mailing list', 'athens-groundhopper' ); ?></p>
			<h2 class="font-display text-2xl md:text-4xl font-bold leading-tight mb-4">
				<?php esc_html_e( 'Stay in the loop.', 'athens-groundhopper' ); ?>
			</h2>
			<p class="text-sm md:text-base text-zinc-300 max-w-md">
				<?php esc_html_e( 'Sign up to hear our news first — new grounds and leagues on the site, matchday picks, and early access to the Groundhopping.gr app, coming soon.', 'athens-groundhopper' ); ?>
			</p>
			<?php if ( ag_social_links() ) : ?>
				<div class="mt-6 flex flex-wrap items-center gap-3">
					<span class="font-mono text-[11px] uppercase tracking-[0.25em] text-zinc-400"><?php esc_html_e( 'Or follow us', 'athens-groundhopper' ); ?></span>
					<?php ag_social_icons(); ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="ag-card bg-concrete-dark p-6">

			<?php if ( isset( $ag_nl_notices[ $ag_nl_status ] ) ) : ?>
				<div class="bg-black border-l-2 <?php echo esc_attr( $ag_nl_notices[ $ag_nl_status ][0] ); ?> p-3 text-body-sm text-zinc-200 mb-5" role="status">
					<?php echo esc_html( $ag_nl_notices[ $ag_nl_status ][1] ); ?>
				</div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="grid gap-4">
				<input type="hidden" name="action" value="ag_newsletter">
				<input type="hidden" name="ag_lang" value="<?php echo esc_attr( ag_lang() ); ?>">
				<?php wp_nonce_field( 'ag_newsletter', 'ag_newsletter_nonce' ); ?>

				<div class="absolute -left-[9999px]" aria-hidden="true">
					<label for="ag-nl-website">Website</label>
					<input type="text" id="ag-nl-website" name="website" tabindex="-1" autocomplete="off">
				</div>

				<label for="ag-nl-email" class="sr-only"><?php esc_html_e( 'Email address', 'athens-groundhopper' ); ?></label>
				<div class="flex flex-col sm:flex-row gap-3">
					<input type="email" id="ag-nl-email" name="ag_email" required maxlength="150" autocomplete="email"
						placeholder="<?php esc_attr_e( 'you@example.com', 'athens-groundhopper' ); ?>"
						class="box-border flex-1 min-w-0 px-3 py-3 text-body bg-card-dark border border-zinc-700 text-paper-light rounded-sm focus:border-hazard-yellow">
					<button type="submit" class="ag-btn ag-btn-primary px-6 py-3"><?php esc_html_e( 'Subscribe', 'athens-groundhopper' ); ?></button>
				</div>

				<label class="flex items-start gap-2.5 text-caption text-zinc-400 font-normal cursor-pointer">
					<input type="checkbox" name="ag_consent" value="1" required class="mt-0.5 accent-amf-red shrink-0">
					<span><?php esc_html_e( 'I’d like to receive emails from Groundhopping.gr. I can unsubscribe at any time.', 'athens-groundhopper' ); ?>
						<a href="<?php echo esc_url( ag_legal_page_url( 'privacy' ) ); ?>" class="text-zinc-300 underline underline-offset-2 hover:text-paper-light"><?php esc_html_e( 'Privacy Policy', 'athens-groundhopper' ); ?></a></span>
				</label>
			</form>
		</div>

	</div>
</section>
