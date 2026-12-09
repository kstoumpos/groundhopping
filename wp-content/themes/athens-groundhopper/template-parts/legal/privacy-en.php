<?php
/**
 * Privacy Policy — English. Keep in step with privacy-el.php.
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p>Groundhopping.gr is an independent, non-commercial guide to football in Athens and Attica. This page explains what personal data the site collects, why, how long we keep it and what rights you have. We collect as little as we can: you can read every page of the site without telling us who you are.</p>

<h2>Who is responsible for your data</h2>
<p>The site is run by a private individual based in Athens, Greece, who is the data controller for the processing described here (“we”, “us”). For anything about your data, write to <?php echo ag_legal_email_link(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper ?>. We are not a company and we do not sell, rent or trade personal data.</p>

<h2>What we collect and why</h2>

<h3>Contact form</h3>
<p>When you send a message through the <a href="<?php echo esc_url( ag_contact_page_url() ); ?>">contact page</a> we receive your name, email address, the topic you picked, your message and the language of the page you used. The message is stored in the site’s database and forwarded to our email inbox so we can reply.</p>
<p><strong>Legal basis:</strong> our legitimate interest in answering the people who write to us (Article 6(1)(f) GDPR), or steps you asked us to take (Article 6(1)(b)). <strong>Kept:</strong> until the conversation is over and for no longer than 12 months after it, unless you ask us to delete it sooner.</p>

<h3>Newsletter</h3>
<p>If you sign up, we store your email address, the language you signed up in, the date and time you gave your consent and where on the site you signed up. We use it only to send you the Groundhopping.gr newsletter.</p>
<p><strong>Legal basis:</strong> your consent (Article 6(1)(a) GDPR), which you can withdraw at any time by using the unsubscribe link in any newsletter or by emailing us. <strong>Kept:</strong> until you unsubscribe.</p>

<h3>Spam and abuse protection</h3>
<p>To stop the forms from being flooded, the site counts how many times a form is sent from the same connection. It does this with a one-way scrambled (hashed) version of your IP address, never the address itself, kept for one hour and never stored with your message or subscription.</p>
<p><strong>Legal basis:</strong> our legitimate interest in keeping the site secure (Article 6(1)(f) GDPR).</p>

<?php if ( ! ag_aed_paused() ) : // AED campaign paused (functions.php) — this part returns with it ?>
<h3>“Vote for the next ground”</h3>
<p>Votes in the defibrillator campaign are anonymous: the site adds one to the ground’s count and stores nothing about you. To stop double voting, your own browser remembers which grounds you voted for (see the <a href="<?php echo esc_url( ag_legal_page_url( 'cookies' ) ); ?>">Cookie Policy</a>).</p>

<?php endif; ?>
<h3>Server logs</h3>
<p>Like every website, the server that hosts the site automatically records technical information about each visit, such as IP address, date and time, the page requested and browser type. Our hosting provider keeps these logs for a limited time to run the service and to detect attacks.</p>
<p><strong>Legal basis:</strong> legitimate interest in running a secure website (Article 6(1)(f) GDPR).</p>

<h3>Visitor statistics (Google Analytics)</h3>
<p>We may use Google Analytics to understand how many people visit the site and which pages they read. It runs <strong>only if you accept statistics cookies</strong> in the cookie banner, and you can change your mind at any time. Google receives information about your visit, such as pages viewed, device type and approximate location derived from your IP address. We do not use it for advertising and we do not combine it with anything else we know about you.</p>
<p><strong>Legal basis:</strong> your consent (Article 6(1)(a) GDPR). <strong>Kept:</strong> statistics data for up to 14 months; the cookies themselves are described in the <a href="<?php echo esc_url( ag_legal_page_url( 'cookies' ) ); ?>">Cookie Policy</a>.</p>

<h2>Services that load when you view a page</h2>
<p>Some parts of a page are loaded from other companies’ servers. When that happens your browser connects to them directly, so they receive your IP address and basic browser information:</p>
<ul>
	<li><strong>cdnjs</strong> (Cloudflare, Inc.): the code that draws the maps.</li>
	<li><strong>OpenStreetMap</strong> (OpenStreetMap Foundation): the map tiles on ground pages and the weekend radar.</li>
<?php if ( ! ag_aed_paused() ) : // AED campaign paused (functions.php) — this part returns with it ?>
	<li><strong>Donation platforms</strong>: defibrillator campaign pages show a widget or link from the crowdfunding platform that runs each campaign. Donations are made on that platform, under its own terms and privacy policy. We never see your payment details.</li>
<?php endif; ?>
</ul>
<p>Links to our social media accounts are plain links: nothing is loaded from those networks until you click.</p>

<h2>Who else receives your data</h2>
<p>We share personal data only with the providers we need to run the site: our hosting provider, our email provider and, for statistics, Google. They act on our instructions. Some of them, for example Google and Cloudflare, may process data outside the European Economic Area. In that case the transfer is covered by the EU–US Data Privacy Framework or the European Commission’s standard contractual clauses.</p>
<p>We do not sell personal data, we do not use it for advertising and we do not make automated decisions about you.</p>

<h2>Your rights</h2>
<p>Under the GDPR you can ask us to:</p>
<ul>
	<li>tell you what data we hold about you and give you a copy (access);</li>
	<li>correct data that is wrong (rectification);</li>
	<li>delete your data (erasure);</li>
	<li>limit how we use it (restriction), or object to processing based on our legitimate interest;</li>
	<li>send you your data in a commonly used format (portability).</li>
</ul>
<p>Where we rely on your consent, you can withdraw it at any time; this does not affect anything done before. To use any of these rights, email <?php echo ag_legal_email_link(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in helper ?>. We reply within one month.</p>
<p>You also have the right to complain to the Hellenic Data Protection Authority (Αρχή Προστασίας Δεδομένων Προσωπικού Χαρακτήρα), <a href="https://www.dpa.gr" rel="noopener">www.dpa.gr</a>.</p>

<h2>Children</h2>
<p>The site is for a general audience. The newsletter is for people aged 15 and over. If you are younger, please ask a parent or guardian before signing up.</p>

<h2>Changes to this policy</h2>
<p>If we change how we handle personal data we will update this page and the date at the top. If a change affects newsletter subscribers in a significant way, we will tell them by email.</p>
