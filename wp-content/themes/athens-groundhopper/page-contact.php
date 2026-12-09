<?php
/**
 * Contact page (/contact/, /el/contact/). Picked automatically for the
 * page with slug `contact` — see inc/contact.php for the handler, spam
 * checks and where messages go. Any text typed into the page's own editor
 * shows above the form.
 *
 * @package Athens_Groundhopper
 */

get_header();

$ag_status = isset( $_GET['ag_contact'] ) ? sanitize_key( wp_unslash( $_GET['ag_contact'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only status flag

$ag_notices = array(
	'sent'    => array( 'border-spray-neon', __( 'Thanks — your message is on its way. We usually reply within a few days.', 'athens-groundhopper' ) ),
	'invalid' => array( 'border-amf-red', __( 'Please fill in your name, a valid email address and a message of at least a few words.', 'athens-groundhopper' ) ),
	'expired' => array( 'border-amf-red', __( 'The form expired before it was sent. Please try again.', 'athens-groundhopper' ) ),
	'limit'   => array( 'border-amf-red', __( 'Too many messages in a short time. Please try again in an hour.', 'athens-groundhopper' ) ),
);
?>

<main id="main-content" tabindex="-1" class="bg-concrete-dark min-h-screen text-paper-light">
	<div class="max-w-6xl mx-auto w-full px-4 md:px-8 py-14 grid gap-12 md:grid-cols-[1fr_1.3fr] items-start">

		<div>
			<p class="font-mono text-[11px] uppercase tracking-[0.25em] text-hazard-yellow/90 mb-3"><?php esc_html_e( 'Contact', 'athens-groundhopper' ); ?></p>
			<h1 class="font-display text-4xl md:text-5xl font-bold leading-[0.95] tracking-tight mb-5">
				<?php esc_html_e( 'Get in touch.', 'athens-groundhopper' ); ?>
			</h1>
			<p class="text-body-lg text-zinc-300 mb-8 max-w-md">
				<?php esc_html_e( 'Spotted a wrong kickoff time, run a club we should feature, or just have a question about a matchday in Athens? Send us a message.', 'athens-groundhopper' ); ?>
			</p>

			<?php
			while ( have_posts() ) :
				the_post();
				if ( get_the_content() ) :
					?>
					<div class="text-body text-zinc-400 mb-8 max-w-md"><?php the_content(); ?></div>
					<?php
				endif;
			endwhile;
			?>

			<ul class="list-none p-0 m-0 space-y-4 text-body-sm text-zinc-400 max-w-md">
				<li class="border-l-2 border-hazard-yellow pl-3">
					<strong class="block font-label uppercase tracking-wide text-paper-light text-label-sm mb-1"><?php esc_html_e( 'Corrections', 'athens-groundhopper' ); ?></strong>
					<?php esc_html_e( 'Include the match or ground and what changed — we check it against the league before updating.', 'athens-groundhopper' ); ?>
				</li>
				<li class="border-l-2 border-hazard-yellow pl-3">
					<strong class="block font-label uppercase tracking-wide text-paper-light text-label-sm mb-1"><?php esc_html_e( 'Clubs', 'athens-groundhopper' ); ?></strong>
					<?php esc_html_e( 'Tell us about your ground, matchday and how visitors can find you.', 'athens-groundhopper' ); ?>
				</li>
				<li class="border-l-2 border-hazard-yellow pl-3">
					<strong class="block font-label uppercase tracking-wide text-paper-light text-label-sm mb-1"><?php esc_html_e( 'Language', 'athens-groundhopper' ); ?></strong>
					<?php esc_html_e( 'Write in English or Greek — whichever you prefer.', 'athens-groundhopper' ); ?>
				</li>
			</ul>

			<?php if ( ag_social_links() ) : ?>
				<div class="mt-10 max-w-md">
					<p class="font-mono text-[11px] uppercase tracking-[0.25em] text-hazard-yellow/90 mb-3"><?php esc_html_e( 'Follow us', 'athens-groundhopper' ); ?></p>
					<p class="text-body-sm text-zinc-400 mb-4"><?php esc_html_e( 'You can also message us on social media.', 'athens-groundhopper' ); ?></p>
					<?php ag_social_icons( array( 'labels' => true ) ); ?>
				</div>
			<?php endif; ?>
		</div>

		<div id="contact-form" class="ag-card p-6 md:p-8 scroll-mt-28">

			<?php if ( isset( $ag_notices[ $ag_status ] ) ) : ?>
				<div class="bg-black border-l-2 <?php echo esc_attr( $ag_notices[ $ag_status ][0] ); ?> p-4 text-body-sm text-zinc-200 mb-6" role="status">
					<?php echo esc_html( $ag_notices[ $ag_status ][1] ); ?>
				</div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="grid gap-5">
				<input type="hidden" name="action" value="ag_contact">
				<input type="hidden" name="ag_lang" value="<?php echo esc_attr( ag_lang() ); ?>">
				<input type="hidden" name="ag_started" value="<?php echo esc_attr( time() ); ?>">
				<?php wp_nonce_field( 'ag_contact', 'ag_contact_nonce' ); ?>

				<?php /* Honeypot — hidden from people, tempting to bots. */ ?>
				<div class="absolute -left-[9999px]" aria-hidden="true">
					<label for="ag-website">Website</label>
					<input type="text" id="ag-website" name="website" tabindex="-1" autocomplete="off">
				</div>

				<div class="grid gap-5 sm:grid-cols-2">
					<div>
						<label for="ag-name" class="block font-label text-label-sm uppercase text-zinc-300 mb-2"><?php esc_html_e( 'Name', 'athens-groundhopper' ); ?></label>
						<input type="text" id="ag-name" name="ag_name" required maxlength="100" autocomplete="name"
							class="box-border w-full px-3 py-2.5 text-body bg-concrete-dark border border-zinc-700 text-paper-light rounded-sm focus:border-hazard-yellow">
					</div>
					<div>
						<label for="ag-email" class="block font-label text-label-sm uppercase text-zinc-300 mb-2"><?php esc_html_e( 'Email', 'athens-groundhopper' ); ?></label>
						<input type="email" id="ag-email" name="ag_email" required maxlength="150" autocomplete="email"
							class="box-border w-full px-3 py-2.5 text-body bg-concrete-dark border border-zinc-700 text-paper-light rounded-sm focus:border-hazard-yellow">
					</div>
				</div>

				<div>
					<label for="ag-topic" class="block font-label text-label-sm uppercase text-zinc-300 mb-2"><?php esc_html_e( 'Topic', 'athens-groundhopper' ); ?></label>
					<select id="ag-topic" name="ag_topic"
						class="box-border w-full px-3 py-2.5 text-body bg-concrete-dark border border-zinc-700 text-paper-light rounded-sm focus:border-hazard-yellow">
						<?php foreach ( ag_contact_topics() as $ag_val => $ag_label ) : ?>
							<option value="<?php echo esc_attr( $ag_val ); ?>"><?php echo esc_html( $ag_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div>
					<label for="ag-message" class="block font-label text-label-sm uppercase text-zinc-300 mb-2"><?php esc_html_e( 'Message', 'athens-groundhopper' ); ?></label>
					<textarea id="ag-message" name="ag_message" required minlength="10" maxlength="5000" rows="7"
						class="box-border w-full px-3 py-2.5 text-body bg-concrete-dark border border-zinc-700 text-paper-light rounded-sm focus:border-hazard-yellow"></textarea>
				</div>

				<p class="text-caption text-zinc-400">
					<?php esc_html_e( 'We only use your details to reply to this message.', 'athens-groundhopper' ); ?>
					<a href="<?php echo esc_url( ag_legal_page_url( 'privacy' ) ); ?>" class="text-zinc-300 underline underline-offset-2 hover:text-paper-light"><?php esc_html_e( 'Privacy Policy', 'athens-groundhopper' ); ?></a>
				</p>

				<div>
					<button type="submit" class="ag-btn ag-btn-primary"><?php esc_html_e( 'Send message', 'athens-groundhopper' ); ?></button>
				</div>
			</form>
		</div>

	</div>
</main>

<?php get_footer(); ?>
