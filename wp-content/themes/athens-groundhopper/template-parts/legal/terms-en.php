<?php
/**
 * Terms of Use — English. Keep in step with terms-el.php.
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p>Welcome to Groundhopping.gr. By using the site you agree to these terms. They’re short and written in plain language; if something isn’t clear, <a href="<?php echo esc_url( ag_contact_page_url() ); ?>">ask us</a>.</p>

<h2>What this site is</h2>
<p>Groundhopping.gr is an independent, non-commercial, fan-run guide to football in Athens and Attica: fixtures, grounds, clubs, matchday information and stories. It is run by a private individual. We are <strong>not</strong> affiliated with, endorsed by or speaking for any club, league, federation (including the HFF, EPSA, EPSP and Super League) or ticketing company.</p>

<h2>Fixtures and matchday information</h2>
<p>We work hard to keep fixtures, kick-off times, venues, prices and ticket rules accurate, but in grassroots football they change often and at short notice, and much of what we publish comes from public sources we don’t control. The information is provided <strong>as is</strong>, for general guidance:</p>
<ul>
	<li>Always confirm with the club or the league before you travel, especially for lower-league and women’s matches.</li>
	<li>Our summaries of ticket and stadium rules (ID, fan registration, away-fan bans and so on) are not legal advice. The law, the police and the stadium staff on the day have the final word.</li>
	<li>Look after yourself at matches and on public transport. Follow the instructions of stewards and the police.</li>
</ul>
<p>If you spot a mistake, please <a href="<?php echo esc_url( ag_contact_page_url() ); ?>">tell us</a> and we’ll fix it.</p>

<?php if ( ! ag_aed_paused() ) : // AED campaign paused (functions.php) — this part returns with it ?>
<h2>Defibrillator campaigns and donations</h2>
<p>We highlight fundraising campaigns to put defibrillators (AEDs) at grounds. <strong>We do not collect or hold any money.</strong> Every donation is made directly on a third-party crowdfunding platform, under that platform’s terms, refund rules and privacy policy. Any question about a payment or refund goes to the platform or the campaign organiser.</p>
<p>The progress figures on our pages come from the platform and may be delayed. Votes for the next ground are an informal way to hear from supporters; they don’t create any obligation for us, the clubs or the campaign organisers.</p>

<?php endif; ?>
<h2>Using the site fairly</h2>
<p>You may browse, share links to and quote short parts of the site with a link back. Please don’t:</p>
<ul>
	<li>copy large parts of the site, or scrape its fixture and ground data in bulk, without our permission;</li>
	<li>use the contact form or the newsletter sign-up to send spam, abuse or threats, or to impersonate someone else;</li>
	<li>try to break, overload or get unauthorised access to the site.</li>
</ul>
<p>We may block access, or delete messages, that break these rules.</p>

<h2>Content and trademarks</h2>
<p>The texts, design and our own photos on Groundhopping.gr belong to us unless stated otherwise. Club names, crests and league logos belong to their owners and are used only to identify the clubs and competitions we write about. Photos by others are credited where they appear. If you own something shown here and want it credited differently or removed, <a href="<?php echo esc_url( ag_contact_page_url() ); ?>">contact us</a> and we’ll deal with it promptly.</p>

<h2>Links to other websites</h2>
<p>We link to clubs, leagues, maps, transport operators, donation platforms and other sites we find useful. We are not responsible for their content, availability or how they handle your data.</p>

<h2>Liability</h2>
<p>To the extent the law allows, we are not liable for loss or inconvenience arising from using the site or relying on its information, for example a match that was moved, postponed or played behind closed doors, or a ticket rule that changed. Nothing in these terms limits liability that cannot be limited by law, or your rights as a consumer.</p>

<h2>Privacy and cookies</h2>
<p>How we handle personal data is explained in the <a href="<?php echo esc_url( ag_legal_page_url( 'privacy' ) ); ?>">Privacy Policy</a>, and what we store in your browser in the <a href="<?php echo esc_url( ag_legal_page_url( 'cookies' ) ); ?>">Cookie Policy</a>.</p>

<h2>Changes and governing law</h2>
<p>We may update these terms from time to time; the date at the top shows the latest version. These terms are governed by Greek law, and the courts of Athens have jurisdiction, without prejudice to any mandatory consumer protection rules that apply to you.</p>

<h2>Contact</h2>
<p>Questions about these terms: <?php echo ag_legal_email_link(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper ?>.</p>
