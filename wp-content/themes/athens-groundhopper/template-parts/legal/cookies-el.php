<?php
/**
 * Πολιτική cookies — Ελληνικά. Κράτα το συγχρονισμένο με cookies-en.php.
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p>Τα cookies είναι μικρά αρχεία κειμένου που αποθηκεύει μια ιστοσελίδα στον browser σου. Το «local storage» λειτουργεί με παρόμοιο τρόπο. Εδώ θα βρεις όλα όσα αποθηκεύει το Groundhopping.gr στη συσκευή σου και τον λόγο. Για το πώς χειριζόμαστε γενικά τα προσωπικά δεδομένα, δες την <a href="<?php echo esc_url( ag_legal_page_url( 'privacy' ) ); ?>">Πολιτική απορρήτου</a>.</p>

<h2>Απαραίτητα (πάντα ενεργά)</h2>
<p>Αυτά χρειάζονται για να δουλεύουν λειτουργίες που χρησιμοποιείς. Δεν σε παρακολουθούν και δεν χρειάζονται τη συγκατάθεσή σου.</p>
<table>
	<thead>
		<tr><th scope="col">Όνομα</th><th scope="col">Τύπος</th><th scope="col">Τι κάνει</th><th scope="col">Διάρκεια</th></tr>
	</thead>
	<tbody>
<?php if ( ! ag_aed_paused() ) : // AED campaign paused (functions.php) — this part returns with it ?>
		<tr><td><code>ag_voted_ground_&lt;id&gt;</code></td><td>Local storage</td><td>Θυμάται σε ποια γήπεδα ψήφισες στην καμπάνια για τους απινιδωτές, για να μην ψηφίσεις κατά λάθος δεύτερη φορά.</td><td>Μέχρι να καθαρίσεις τα δεδομένα του browser</td></tr>
<?php endif; ?>
		<tr><td>Ρυθμίσεις προσβασιμότητας</td><td>Local storage</td><td>Θυμάται τις επιλογές σου στο μενού προσβασιμότητας (μέγεθος γραμμάτων, αντίθεση κ.λπ.).</td><td>Μέχρι να τις επαναφέρεις ή να καθαρίσεις τα δεδομένα του browser</td></tr>
		<tr><td><code>ag_consent</code></td><td>Cookie</td><td>Θυμάται αν αποδέχτηκες ή απέρριψες τα cookies στατιστικών, για να μη σε ρωτάμε σε κάθε σελίδα.</td><td>6 μήνες</td></tr>
		<tr><td><code>wordpress_*</code>, <code>wp-settings-*</code></td><td>Cookies</td><td>Μόνο για όσους διαχειρίζονται το site, όταν συνδέονται. Οι απλοί επισκέπτες δεν τα παίρνουν ποτέ.</td><td>Μέχρι να κλείσει ο browser ή έως 1 χρόνο</td></tr>
	</tbody>
</table>

<h2>Στατιστικά (μόνο με τη συγκατάθεσή σου)</h2>
<p>Αν αποδεχτείς τα cookies στατιστικών στο banner, το Google Analytics αποθηκεύει τα παρακάτω cookies, ώστε να μετράμε τις επισκέψεις και να βλέπουμε ποιες σελίδες διαβάζονται. Αν τα απορρίψεις, δεν αποθηκεύονται ποτέ.</p>
<table>
	<thead>
		<tr><th scope="col">Όνομα</th><th scope="col">Πάροχος</th><th scope="col">Τι κάνει</th><th scope="col">Διάρκεια</th></tr>
	</thead>
	<tbody>
		<tr><td><code>_ga</code></td><td>Google</td><td>Ξεχωρίζει τις επισκέψεις από διαφορετικούς browsers, χωρίς να σε αναγνωρίζει ονομαστικά.</td><td>2 χρόνια</td></tr>
		<tr><td><code>_ga_&lt;ID&gt;</code></td><td>Google</td><td>Καταγράφει την τρέχουσα επίσκεψη.</td><td>2 χρόνια</td></tr>
	</tbody>
</table>

<h2>Cookies άλλων ιστοσελίδων</h2>
<?php if ( ! ag_aed_paused() ) : // AED campaign paused (functions.php) — this part returns with it ?>
<p>Οι σελίδες των καμπανιών για απινιδωτές μπορεί να δείχνουν widget της πλατφόρμας crowdfunding που τρέχει την καμπάνια. Η πλατφόρμα αυτή μπορεί να αποθηκεύει δικά της cookies, σύμφωνα με τη δική της πολιτική. Δεν τα ελέγχουμε εμείς.</p>
<?php endif; ?>
<p>Το site δεν έχει διαφημιστικά cookies ούτε tracking pixels από social media.</p>

<h2>Πώς αλλάζεις την επιλογή σου</h2>
<p>Μπορείς να αλλάξεις γνώμη για τα cookies στατιστικών όποτε θέλεις, από το «Ρυθμίσεις cookies» στο κάτω μέρος κάθε σελίδας. Μπορείς επίσης να σβήσεις ή να μπλοκάρεις cookies και local storage από τις ρυθμίσεις του browser σου. Αν μπλοκάρεις τα απαραίτητα, κάποιες λειτουργίες δεν θα θυμούνται τις επιλογές σου.</p>
