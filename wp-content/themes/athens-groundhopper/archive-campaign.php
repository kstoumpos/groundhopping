<?php
/**
 * AED Campaigns archive — the public "Support" hub.
 *
 * Lives at /support/ because the `campaign` CPT is registered with
 * rewrite => array( 'slug' => 'support' ) and has_archive => true (see
 * ag_register_campaign_cpt() in functions.php), so this IS the /support/
 * page — there's no separate WordPress Page behind that URL.
 *
 * Single-active-campaign model: the site runs ONE campaign at a time
 * (ag_get_active_campaign()), shown big at the top with its third-party
 * widget, instead of several campaigns running in parallel. Which ground
 * gets the next one is picked directly by whoever runs the site, not by a
 * visitor-facing vote — an earlier version had on-site voting, but the
 * ag_aed_status data behind it (which grounds already have an AED) wasn't
 * reliable enough yet to show safely. A short "previously funded" list
 * closes out the transparency pitch with a track record, not just the
 * live widget.
 *
 * @package Athens_Groundhopper
 */

get_header();

$ag_active_campaign = ag_get_active_campaign();
?>

<main id="main-content" tabindex="-1" class="bg-concrete-dark min-h-screen">

	<!-- ============ INTRO ============ -->
	<section class="max-w-[1200px] mx-auto w-full px-8 pt-12 pb-10">
		<h1 class="font-display font-normal text-h1 text-paper-light mb-6"><?php esc_html_e( 'Support the AED Fund', 'athens-groundhopper' ); ?></h1>

		<div class="max-w-2xl space-y-4 text-body text-zinc-400">
			<p><?php esc_html_e( 'Most amateur grounds in Athens don’t have a confirmed AED.', 'athens-groundhopper' ); ?></p>
			<p>
				<?php esc_html_e( 'Greek law only requires a permanently installed defibrillator at large, professional-level venues. Everywhere below that — EPSA and EPSP pitches, historic refugee clubs, women’s league grounds — is left to arrange its own. Most haven’t been able to.', 'athens-groundhopper' ); ?>
			</p>
			<p>
				<?php echo wp_kses( __( 'We run <strong class="text-paper-light">one campaign at a time</strong>, for one ground. Every donation happens on a third-party platform, not through us, so the running total below is never a number we typed in ourselves.', 'athens-groundhopper' ), array( 'strong' => array( 'class' => true ) ) ); ?>
			</p>
		</div>
	</section>

	<!-- ============ CURRENT CAMPAIGN ============ -->
	<section class="bg-card-dark border-y-2 border-paper-light">
		<div class="max-w-[1200px] mx-auto w-full px-8 py-10">

			<?php if ( $ag_active_campaign ) : ?>
				<?php
				$ag_active_id       = $ag_active_campaign->ID;
				$ag_active_ground_id = (int) get_post_meta( $ag_active_id, 'ag_ground_id', true );
				?>
				<p class="font-label text-label-sm uppercase tracking-[0.4px] text-hazard-yellow mb-2"><?php esc_html_e( 'Current campaign', 'athens-groundhopper' ); ?></p>
				<div class="grid gap-8 md:grid-cols-[1fr_360px] items-start">
					<div>
						<h2 class="font-display text-2xl md:text-3xl font-bold text-paper-light mb-3">
							<?php echo esc_html( get_the_title( $ag_active_id ) ); ?>
						</h2>
						<?php if ( $ag_active_ground_id && get_post( $ag_active_ground_id ) ) : ?>
							<p class="text-body text-zinc-400 mb-3">
								<?php esc_html_e( 'For', 'athens-groundhopper' ); ?> <a class="text-paper-light hover:text-hazard-yellow transition" href="<?php echo esc_url( get_permalink( $ag_active_ground_id ) ); ?>">
									<?php echo esc_html( ag_display_name( $ag_active_ground_id ) ); ?>
								</a>
							</p>
						<?php endif; ?>
						<?php if ( has_excerpt( $ag_active_id ) || get_post_field( 'post_content', $ag_active_id ) ) : ?>
							<div class="text-body text-zinc-400"><?php echo esc_html( get_the_excerpt( $ag_active_id ) ); ?></div>
						<?php endif; ?>
					</div>
					<div class="ag-card p-6">
						<?php get_template_part( 'template-parts/campaign-progress', null, array( 'post_id' => $ag_active_id ) ); ?>
					</div>
				</div>
			<?php else : ?>
				<p class="font-label text-label-sm uppercase tracking-[0.4px] text-hazard-yellow mb-2"><?php esc_html_e( 'Current campaign', 'athens-groundhopper' ); ?></p>
				<h2 class="font-display text-2xl md:text-3xl font-bold text-paper-light mb-2"><?php esc_html_e( 'No campaign running right now.', 'athens-groundhopper' ); ?></h2>
				<p class="text-body text-zinc-400 max-w-xl">
					<?php esc_html_e( 'Check back soon — we’ll open the next one for whichever ground needs it most.', 'athens-groundhopper' ); ?>
				</p>
			<?php endif; ?>

		</div>
	</section>

	<!-- ============ PREVIOUSLY FUNDED ============ -->
	<?php $ag_completed = ag_get_completed_campaigns( 6 ); ?>
	<?php if ( $ag_completed ) : ?>
		<section class="bg-concrete-dark text-paper-light border-t border-zinc-800">
			<div class="max-w-[1200px] mx-auto w-full px-8 py-12">
				<h2 class="font-display text-xl uppercase tracking-wide text-paper-light mb-6"><?php esc_html_e( 'Previously funded', 'athens-groundhopper' ); ?></h2>
				<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
					<?php foreach ( $ag_completed as $ag_campaign ) : ?>
						<?php
						$ag_past_ground_id = (int) get_post_meta( $ag_campaign->ID, 'ag_ground_id', true );
						$ag_past_status    = get_post_meta( $ag_campaign->ID, 'ag_status', true );
						?>
						<div class="ag-card p-4">
							<p class="font-label font-semibold text-body text-paper-light">
								<?php echo esc_html( get_the_title( $ag_campaign->ID ) ); ?>
							</p>
							<?php if ( $ag_past_ground_id && get_post( $ag_past_ground_id ) ) : ?>
								<p class="text-caption text-zinc-400 mt-0.5">
									<?php echo esc_html( ag_display_name( $ag_past_ground_id ) ); ?>
								</p>
							<?php endif; ?>
							<span class="ag-pill inline-block font-label font-semibold text-label-sm uppercase tracking-[0.4px] text-white bg-amf-red-deep px-2 py-0.5 mt-2">
								<?php echo esc_html( 'installed' === $ag_past_status ? __( 'AED installed', 'athens-groundhopper' ) : __( 'Fully funded', 'athens-groundhopper' ) ); ?>
							</span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- ============ OTHER WAYS TO HELP ============ -->
	<section class="bg-paper-light text-black border-y-2 border-black">
		<div class="max-w-[1200px] mx-auto w-full px-8 py-14">
			<h2 class="font-display text-2xl md:text-3xl font-bold mb-8"><?php esc_html_e( 'Other ways to help', 'athens-groundhopper' ); ?></h2>
			<div class="grid gap-6 md:grid-cols-3">

				<div class="ag-card bg-white border border-black p-5">
					<h3 class="font-display text-sm uppercase tracking-wide text-amf-red-deep mb-2"><?php esc_html_e( 'Spread the word', 'athens-groundhopper' ); ?></h3>
					<p class="text-sm text-zinc-700">
						<?php esc_html_e( 'Most grounds get funded by groundhoppers and supporters who’ve actually stood on that terrace. Tell your club or local group about the current campaign.', 'athens-groundhopper' ); ?>
					</p>
				</div>

				<div class="ag-card bg-white border border-black p-5">
					<h3 class="font-display text-sm uppercase tracking-wide text-amf-red-deep mb-2"><?php esc_html_e( 'Flag a ground', 'athens-groundhopper' ); ?></h3>
					<p class="text-sm text-zinc-700">
						<?php esc_html_e( 'Run or volunteer at a ground without an AED? Get in touch and we’ll get it in line for a future campaign.', 'athens-groundhopper' ); ?>
					</p>
				</div>

				<div class="ag-card bg-white border border-black p-5">
					<h3 class="font-display text-sm uppercase tracking-wide text-amf-red-deep mb-2"><?php esc_html_e( 'Already covered?', 'athens-groundhopper' ); ?></h3>
					<p class="text-sm text-zinc-700">
						<?php esc_html_e( 'If a ground already has a working AED, let us know so we can mark it confirmed on the site.', 'athens-groundhopper' ); ?>
					</p>
				</div>

			</div>
		</div>
	</section>

	<!-- ============ FAQ ============ -->
	<section class="bg-concrete-dark text-paper-light">
		<div class="max-w-[1200px] mx-auto w-full px-8 py-14">
			<h2 class="font-display text-2xl md:text-3xl font-bold mb-8"><?php esc_html_e( 'Questions', 'athens-groundhopper' ); ?></h2>
			<div class="max-w-2xl space-y-6">
				<div>
					<h3 class="font-label font-semibold text-h3 text-paper-light mb-1"><?php esc_html_e( 'Why only one campaign at a time?', 'athens-groundhopper' ); ?></h3>
					<p class="text-body text-zinc-400">
						<?php esc_html_e( 'So attention and donations go to one ground until it’s actually funded, instead of being split thin across several at once.', 'athens-groundhopper' ); ?>
					</p>
				</div>
				<div>
					<h3 class="font-label font-semibold text-h3 text-paper-light mb-1"><?php esc_html_e( 'How is the next ground chosen?', 'athens-groundhopper' ); ?></h3>
					<p class="text-body text-zinc-400">
						<?php esc_html_e( 'We pick it directly, prioritizing grounds that don’t yet have a confirmed AED and see frequent matchday use. Know a ground that should be next? Get in touch.', 'athens-groundhopper' ); ?>
					</p>
				</div>
				<div>
					<h3 class="font-label font-semibold text-h3 text-paper-light mb-1"><?php esc_html_e( 'Where does the money actually go?', 'athens-groundhopper' ); ?></h3>
					<p class="text-body text-zinc-400">
						<?php esc_html_e( 'Directly to the AED unit, its installation, and a basic training session for the host club — nothing else. The donation and the running total both happen on the third-party platform linked above, not on this site.', 'athens-groundhopper' ); ?>
					</p>
				</div>
				<?php /*
				Add further Q&As here once decided — e.g. registered-charity /
				legal status, and any donation method besides the platform's
				own page (bank transfer, etc). Left out deliberately rather
				than publishing placeholder answers.
				*/ ?>
			</div>
		</div>
	</section>

</main>

<?php get_footer(); ?>
