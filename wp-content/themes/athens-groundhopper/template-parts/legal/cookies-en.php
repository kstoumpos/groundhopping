<?php
/**
 * Cookie Policy — English. Keep in step with cookies-el.php.
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p>Cookies are small text files a website stores in your browser. “Local storage” works in a similar way. This page lists everything Groundhopping.gr stores on your device, and why. For how we handle personal data in general, see the <a href="<?php echo esc_url( ag_legal_page_url( 'privacy' ) ); ?>">Privacy Policy</a>.</p>

<h2>Necessary storage (always on)</h2>
<p>These make features you use work. They don’t track you and they don’t need your consent.</p>
<table>
	<thead>
		<tr><th scope="col">Name</th><th scope="col">Type</th><th scope="col">What it does</th><th scope="col">How long</th></tr>
	</thead>
	<tbody>
<?php if ( ! ag_aed_paused() ) : // AED campaign paused (functions.php) — this part returns with it ?>
		<tr><td><code>ag_voted_ground_&lt;id&gt;</code></td><td>Local storage</td><td>Remembers which grounds you voted for in the defibrillator campaign, so you can’t vote twice by accident.</td><td>Until you clear your browser data</td></tr>
<?php endif; ?>
		<tr><td>Accessibility settings</td><td>Local storage</td><td>Remembers the options you picked in the accessibility menu (text size, contrast and so on).</td><td>Until you reset them or clear your browser data</td></tr>
		<tr><td><code>ag_consent</code></td><td>Cookie</td><td>Remembers whether you accepted or rejected statistics cookies, so we don’t ask again on every page.</td><td>6 months</td></tr>
		<tr><td><code>wordpress_*</code>, <code>wp-settings-*</code></td><td>Cookies</td><td>Only for the site’s editors when they log in. Ordinary visitors never get them.</td><td>Session or up to 1 year</td></tr>
	</tbody>
</table>

<h2>Statistics (only with your consent)</h2>
<p>If you accept statistics cookies in the banner, Google Analytics sets these cookies so we can count visits and see which pages are read. If you decline, they are never set.</p>
<table>
	<thead>
		<tr><th scope="col">Name</th><th scope="col">Provider</th><th scope="col">What it does</th><th scope="col">How long</th></tr>
	</thead>
	<tbody>
		<tr><td><code>_ga</code></td><td>Google</td><td>Tells visits from different browsers apart, without identifying you by name.</td><td>2 years</td></tr>
		<tr><td><code>_ga_&lt;ID&gt;</code></td><td>Google</td><td>Keeps track of the current visit.</td><td>2 years</td></tr>
	</tbody>
</table>

<h2>Other websites’ cookies</h2>
<?php if ( ! ag_aed_paused() ) : // AED campaign paused (functions.php) — this part returns with it ?>
<p>Defibrillator campaign pages can show a widget from the crowdfunding platform that runs the campaign. That platform may set its own cookies, under its own cookie policy. We have no control over them.</p>
<?php endif; ?>
<p>The site has no advertising cookies and no social media tracking pixels.</p>

<h2>Changing your choice</h2>
<p>You can change your mind about statistics cookies at any time from the “Cookie settings” link at the bottom of every page. You can also delete or block cookies and local storage in your browser settings. Blocking necessary storage may stop some features from remembering your choices.</p>
