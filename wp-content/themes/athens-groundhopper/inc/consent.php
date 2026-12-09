<?php
/**
 * Cookie consent banner + consent-gated Google Analytics.
 *
 * How it works ("basic" consent mode — nothing reaches Google before a yes):
 * - Site Kit's own GA4 tag is switched off (googlesitekit_analytics-4_tag_blocked),
 *   so no Google script is ever printed server-side. Site Kit keeps working
 *   for everything else (dashboard, Search Console, reports via the API).
 * - The GA4 measurement ID Site Kit was set up with is handed to
 *   assets/js/consent.js, which loads gtag.js only once the visitor has
 *   clicked "Accept" — now or on an earlier visit (cookie `ag_consent`).
 * - Everything runs in the browser, so it keeps working behind a page cache.
 *
 * The banner is only printed when there is something to ask about: a GA4
 * measurement ID exists. Before GA is connected, admins still see it
 * (preview) so the design can be checked; ordinary visitors don't.
 *
 * Texts: theme .po (el) — see languages/. Policy page: /cookies/.
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Name of the cookie that stores the choice, and how long it lasts.
 * Keep in step with the Cookie Policy table (template-parts/legal/cookies-*.php).
 */
const AG_CONSENT_COOKIE = 'ag_consent';
const AG_CONSENT_DAYS   = 180;

/**
 * GA4 measurement ID (G-XXXXXXX) from Site Kit's settings, or ''.
 * Can be overridden with define( 'AG_GA_MEASUREMENT_ID', 'G-…' ) in wp-config.php.
 */
function ag_ga_measurement_id() {
	if ( defined( 'AG_GA_MEASUREMENT_ID' ) ) {
		return (string) AG_GA_MEASUREMENT_ID;
	}
	$settings = get_option( 'googlesitekit_analytics-4_settings' );
	$id       = is_array( $settings ) && ! empty( $settings['measurementID'] ) ? (string) $settings['measurementID'] : '';
	return preg_match( '/^G-[A-Z0-9]+$/', $id ) ? $id : '';
}

/**
 * Whether to print the banner on this request.
 */
function ag_consent_enabled() {
	if ( is_admin() ) {
		return false;
	}
	return '' !== ag_ga_measurement_id() || current_user_can( 'manage_options' );
}

/**
 * Never let Site Kit print the GA4 tag itself — consent.js loads it.
 */
add_filter( 'googlesitekit_analytics-4_tag_blocked', '__return_true' );

function ag_enqueue_consent() {
	if ( ! ag_consent_enabled() ) {
		return;
	}
	$path = get_theme_file_path( 'assets/js/consent.js' );
	wp_enqueue_script(
		'ag-consent',
		get_theme_file_uri( 'assets/js/consent.js' ),
		array(),
		file_exists( $path ) ? (string) filemtime( $path ) : null,
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);
	wp_localize_script( 'ag-consent', 'agConsent', array(
		'measurementId' => ag_ga_measurement_id(),
		'cookie'        => AG_CONSENT_COOKIE,
		'days'          => AG_CONSENT_DAYS,
	) );
}
add_action( 'wp_enqueue_scripts', 'ag_enqueue_consent' );

/**
 * The banner. Printed hidden; consent.js shows it when no choice has been
 * made yet, or when the visitor clicks "Cookie settings" in the footer.
 * Not a modal: it doesn't trap focus or block the page, and both choices
 * carry equal weight (the Greek DPA expects "reject" to be as easy as
 * "accept").
 */
function ag_render_consent_banner() {
	if ( ! ag_consent_enabled() ) {
		return;
	}
	?>
	<section id="ag-consent" class="ag-consent" aria-labelledby="ag-consent-title" hidden>
		<h2 id="ag-consent-title" class="font-display text-lg font-bold text-paper-light m-0 mb-2"><?php esc_html_e( 'Cookies', 'athens-groundhopper' ); ?></h2>
		<p class="text-body-sm text-zinc-300 m-0 mb-4">
			<?php esc_html_e( 'This site uses cookies to improve your experience. Do you agree?', 'athens-groundhopper' ); ?>
			<a href="<?php echo esc_url( ag_legal_page_url( 'cookies' ) ); ?>" class="text-hazard-yellow underline underline-offset-2 hover:text-paper-light"><?php esc_html_e( 'Cookie Policy', 'athens-groundhopper' ); ?></a>
		</p>
		<div class="flex flex-wrap gap-3">
			<button type="button" class="ag-consent-btn" data-ag-consent="granted"><?php esc_html_e( 'Accept cookies', 'athens-groundhopper' ); ?></button>
			<button type="button" class="ag-consent-btn" data-ag-consent="denied"><?php esc_html_e( 'Reject', 'athens-groundhopper' ); ?></button>
		</div>
		<?php if ( '' === ag_ga_measurement_id() ) : ?>
			<p class="font-mono text-[11px] uppercase tracking-wide text-zinc-400 m-0 mt-3"><?php esc_html_e( 'Admin preview: Google Analytics isn’t connected yet, so visitors don’t see this banner.', 'athens-groundhopper' ); ?></p>
		<?php endif; ?>
	</section>
	<?php
}
add_action( 'wp_footer', 'ag_render_consent_banner', 5 );

/**
 * "Cookie settings" button for the footer (re-opens the banner).
 */
function ag_consent_settings_button() {
	if ( ! ag_consent_enabled() ) {
		return;
	}
	printf(
		'<li><button type="button" data-ag-consent-open class="bg-transparent border-0 p-0 cursor-pointer font-[inherit] text-[length:inherit] uppercase tracking-[inherit] text-zinc-400 hover:text-paper-light">%s</button></li>',
		esc_html__( 'Cookie settings', 'athens-groundhopper' )
	);
}
