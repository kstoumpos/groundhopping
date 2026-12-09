<?php
/**
 * Admin page: Tools → Groundhopping Sync.
 *
 * Lets the site owner keep production in step with the local site without
 * SSH or WP-CLI:
 *
 * - Upload one or more CSVs exported from the local theme's data/ folder
 *   (sl1-fixtures.csv, gamma-fixtures.csv, clubs.csv, …). The type is taken
 *   from the file name and the files run in the safe order (grounds →
 *   clubs → competitions → fixtures → campaigns → logos). Same importer as
 *   `wp ag-import`, so re-uploading a file updates posts by title instead
 *   of duplicating them — local and production post IDs never need to match.
 * - Run the union fixture sync (EPSA / EPS Piraeus / EPSDA …) now, either
 *   here (one union at a time keeps it inside PHP's time limit) or in the
 *   background through WP-Cron.
 * - See the last sync, its warnings and the next scheduled run.
 *
 * coordinates.csv and names-en.csv are refused on purpose: they match by
 * post ID, and IDs on production are not the same as on the local site.
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AG_Admin_Sync {

	const SLUG       = 'ag-sync';
	const CAP        = 'manage_options';
	const RESULT_KEY = 'ag_admin_sync_result_';

	/** File-name keyword => importer method, in the order they must run. */
	const TYPES = array(
		'grounds'      => 'grounds',
		'clubs'        => 'clubs',
		'competitions' => 'competitions',
		'fixtures'     => 'fixtures',
		'campaigns'    => 'campaigns',
		'logos'        => 'logos',
	);

	/** Match by post ID — unsafe to run on a different database. */
	const REFUSED = array( 'coordinates', 'names-en', 'names_en' );

	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_ag_sync_import', array( __CLASS__, 'handle_import' ) );
		add_action( 'admin_post_ag_sync_union', array( __CLASS__, 'handle_union' ) );
	}

	public static function menu() {
		add_management_page( 'Groundhopping Sync', 'Groundhopping Sync', self::CAP, self::SLUG, array( __CLASS__, 'render' ) );
	}

	// -----------------------------------------------------------------
	// Page
	// -----------------------------------------------------------------

	public static function render() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$result = get_transient( self::RESULT_KEY . get_current_user_id() );
		if ( $result ) {
			delete_transient( self::RESULT_KEY . get_current_user_id() );
		}
		$sources = function_exists( 'ag_fixture_sources' ) ? ag_fixture_sources() : array();
		$action  = esc_url( admin_url( 'admin-post.php' ) );
		?>
		<div class="wrap">
			<h1>Groundhopping Sync</h1>

			<?php if ( $result ) : ?>
				<div class="notice notice-<?php echo $result['ok'] ? ( $result['dry_run'] ? 'info' : 'success' ) : 'error'; ?>">
					<p><strong><?php echo esc_html( $result['title'] ); ?></strong></p>
				</div>
				<h2>Αποτέλεσμα</h2>
				<pre style="background:#fff;border:1px solid #c3c4c7;padding:12px;max-height:480px;overflow:auto;white-space:pre-wrap;"><?php
					foreach ( $result['lines'] as $line ) {
						$color = 'warning' === $line[0] ? '#996800' : ( 'error' === $line[0] ? '#b32d2e' : ( 'success' === $line[0] ? '#007017' : '#1d2327' ) );
						echo '<span style="color:' . esc_attr( $color ) . '">' . esc_html( $line[1] ) . "</span>\n";
					}
				?></pre>
			<?php endif; ?>

			<h2>1. Ανέβασμα CSV</h2>
			<p>Ανέβασε τα αρχεία από τον φάκελο <code>wp-content/themes/athens-groundhopper/data/</code> του local site. Ο τύπος βγαίνει από το όνομα του αρχείου (<code>…fixtures.csv</code>, <code>…clubs.csv</code>, <code>…grounds.csv</code>, <code>competitions</code>, <code>campaigns</code>, <code>logos</code>) και εκτελούνται με τη σωστή σειρά. Οι αγώνες ταιριάζουν με τίτλο, οπότε το ξανανέβασμα ενημερώνει χωρίς διπλότυπα.</p>
			<form method="post" action="<?php echo $action; ?>" enctype="multipart/form-data">
				<?php wp_nonce_field( 'ag_sync_import' ); ?>
				<input type="hidden" name="action" value="ag_sync_import">
				<p><input type="file" name="ag_csv[]" accept=".csv,text/csv" multiple required></p>
				<p><label><input type="checkbox" name="dry_run" value="1" checked> Dry run (μόνο προεπισκόπηση, δεν γράφει τίποτα)</label></p>
				<p><label>Κατάσταση: <select name="status"><option value="publish">publish</option><option value="draft">draft</option></select></label></p>
				<?php submit_button( 'Εκτέλεση import', 'primary', 'submit', false ); ?>
			</form>
			<p class="description"><code>coordinates.csv</code> και <code>names-en.csv</code> δεν γίνονται δεκτά εδώ: ταιριάζουν με post ID, που διαφέρει ανάμεσα σε local και production.</p>

			<hr>
			<h2>2. Sync ενώσεων</h2>
			<p>Διαβάζει τα προγράμματα απευθείας από τα sites των ενώσεων (ίδιο με το εβδομαδιαίο WP-Cron). Μία ένωση τη φορά για να μη λήξει το χρονικό όριο του server, ή «στο παρασκήνιο» για όλες.</p>
			<form method="post" action="<?php echo $action; ?>">
				<?php wp_nonce_field( 'ag_sync_union' ); ?>
				<input type="hidden" name="action" value="ag_sync_union">
				<p>
					<label>Ένωση: <select name="union">
						<?php foreach ( $sources as $union => $ids ) : ?>
							<option value="<?php echo esc_attr( $union ); ?>"><?php echo esc_html( ( function_exists( 'ag_union_label' ) ? ag_union_label( $union ) : $union ) . ' (' . count( (array) $ids ) . ' όμιλοι)' ); ?></option>
						<?php endforeach; ?>
					</select></label>
					<label style="margin-left:12px"><input type="checkbox" name="dry_run" value="1"> Dry run</label>
				</p>
				<?php submit_button( 'Sync τώρα', 'secondary', 'run_now', false ); ?>
				<?php submit_button( 'Όλες οι ενώσεις στο παρασκήνιο', 'secondary', 'run_background', false, array( 'style' => 'margin-left:8px' ) ); ?>
			</form>

			<h3>Κατάσταση</h3>
			<?php self::render_status(); ?>
		</div>
		<?php
	}

	private static function render_status() {
		if ( ! class_exists( 'AG_Fixture_Sync' ) ) {
			echo '<p>Το fixture sync δεν είναι φορτωμένο.</p>';
			return;
		}
		$next = wp_next_scheduled( AG_Fixture_Sync::CRON_HOOK );
		$last = get_option( AG_Fixture_Sync::LAST_RUN_OPT );
		echo '<p>Επόμενο αυτόματο sync: <strong>' . esc_html( $next ? wp_date( 'D j M Y H:i', $next ) : 'δεν έχει προγραμματιστεί' ) . '</strong></p>';
		if ( ! $last ) {
			echo '<p>Τελευταίο sync: ποτέ.</p>';
			return;
		}
		$summary = array();
		foreach ( (array) $last['sources'] as $union => $ids ) {
			$summary[] = $union . ' (' . count( (array) $ids ) . ')';
		}
		echo '<p>Τελευταίο sync: <strong>' . esc_html( wp_date( 'D j M Y H:i', $last['time'] ) ) . '</strong> — ' . esc_html( implode( ', ', $summary ) ) . '</p>';
		echo '<table class="widefat striped" style="max-width:420px"><tbody>';
		foreach ( (array) $last['counts'] as $k => $v ) {
			echo '<tr><td>' . esc_html( $k ) . '</td><td>' . esc_html( (string) $v ) . '</td></tr>';
		}
		echo '</tbody></table>';
		if ( ! empty( $last['warnings'] ) ) {
			echo '<h4>Προειδοποιήσεις</h4><ul style="list-style:disc;padding-left:20px">';
			foreach ( $last['warnings'] as $w ) {
				echo '<li>' . esc_html( $w ) . '</li>';
			}
			echo '</ul>';
		}
	}

	// -----------------------------------------------------------------
	// CSV import
	// -----------------------------------------------------------------

	public static function handle_import() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'ag_sync_import' );

		$dry_run = ! empty( $_POST['dry_run'] );
		$status  = ( isset( $_POST['status'] ) && 'draft' === $_POST['status'] ) ? 'draft' : 'publish';
		$log     = new AG_Admin_Sync_Log();

		// Collect uploads, decide each file's type from its name.
		$queue = array_fill_keys( array_keys( self::TYPES ), array() );
		$files = $_FILES['ag_csv'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$count = $files && is_array( $files['name'] ) ? count( $files['name'] ) : 0;
		for ( $i = 0; $i < $count; $i++ ) {
			$name = sanitize_file_name( wp_unslash( $files['name'][ $i ] ) );
			if ( UPLOAD_ERR_OK !== $files['error'][ $i ] || ! is_uploaded_file( $files['tmp_name'][ $i ] ) ) {
				$log->add( 'error', "{$name}: το ανέβασμα απέτυχε." );
				continue;
			}
			if ( '.csv' !== strtolower( substr( $name, -4 ) ) ) {
				$log->add( 'error', "{$name}: δεν είναι .csv — παραλείφθηκε." );
				continue;
			}
			$type = self::type_from_name( $name );
			if ( 'refused' === $type ) {
				$log->add( 'error', "{$name}: ταιριάζει με post ID, δεν εισάγεται σε άλλη βάση — παραλείφθηκε." );
				continue;
			}
			if ( ! $type ) {
				$log->add( 'error', "{$name}: δεν αναγνωρίστηκε ο τύπος από το όνομα — παραλείφθηκε." );
				continue;
			}
			$queue[ $type ][] = array( 'name' => $name, 'path' => $files['tmp_name'][ $i ] );
		}

		$ran = 0;
		$ok  = true;
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		if ( self::load_importer() ) {
			$importer = new Athens_Groundhopper_Import_Command();
			foreach ( $queue as $type => $items ) {
				foreach ( $items as $item ) {
					$log->add( 'log', '' );
					$log->add( 'log', "=== {$item['name']} → {$type}" . ( $dry_run ? ' (dry run)' : '' ) . ' ===' );
					WP_CLI::$sink = $log;
					$assoc        = array( 'status' => $status );
					if ( $dry_run ) {
						$assoc['dry-run'] = true;
					}
					try {
						$importer->{ self::TYPES[ $type ] }( array( $item['path'] ), $assoc );
						$ran++;
					} catch ( AG_Admin_Sync_Halt $e ) {
						$ok = false; // already logged by the shim
					} catch ( Throwable $e ) {
						$ok = false;
						$log->add( 'error', $e->getMessage() );
					}
				}
			}
		} else {
			$ok = false;
			$log->add( 'error', 'Δεν φορτώθηκε ο importer (inc/class-ag-cli-import.php).' );
		}

		self::finish( array(
			'ok'      => $ok && $ran > 0,
			'dry_run' => $dry_run,
			'title'   => sprintf( '%s: %d αρχείο(α) εκτελέστηκαν%s.', $dry_run ? 'Dry run' : 'Import', $ran, $ok ? '' : ', με σφάλματα' ),
			'lines'   => $log->lines,
		) );
	}

	private static function type_from_name( $name ) {
		$base = strtolower( preg_replace( '/\.csv$/i', '', $name ) );
		foreach ( self::REFUSED as $kw ) {
			if ( false !== strpos( $base, $kw ) ) {
				return 'refused';
			}
		}
		foreach ( array_keys( self::TYPES ) as $kw ) {
			if ( false !== strpos( $base, $kw ) ) {
				return $kw;
			}
		}
		return null;
	}

	/**
	 * The importer is written as a WP-CLI command (it calls WP_CLI::log,
	 * ::warning, ::error, ::success). On a web request there is no WP_CLI,
	 * so a tiny stand-in class collects those messages instead. It is only
	 * defined inside this admin-post handler, long after plugins loaded, so
	 * nothing else on the request can mistake it for the real WP-CLI.
	 */
	private static function load_importer() {
		if ( ! class_exists( 'WP_CLI', false ) ) {
			require_once __DIR__ . '/class-ag-admin-sync-cli-shim.php';
		} elseif ( ! property_exists( 'WP_CLI', 'sink' ) ) {
			return false; // real WP-CLI present — use `wp ag-import` instead
		}
		if ( ! defined( 'AG_ADMIN_IMPORT' ) ) {
			define( 'AG_ADMIN_IMPORT', true );
		}
		require_once get_theme_file_path( 'inc/class-ag-cli-import.php' );
		return class_exists( 'Athens_Groundhopper_Import_Command' );
	}

	// -----------------------------------------------------------------
	// Union sync
	// -----------------------------------------------------------------

	public static function handle_union() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'ag_sync_union' );

		if ( ! empty( $_POST['run_background'] ) ) {
			wp_schedule_single_event( time(), AG_Fixture_Sync::CRON_HOOK );
			spawn_cron();
			self::finish( array(
				'ok'      => true,
				'dry_run' => false,
				'title'   => 'Το sync όλων των ενώσεων ξεκίνησε στο παρασκήνιο. Ανανέωσε τη σελίδα σε λίγα λεπτά για την κατάσταση.',
				'lines'   => array(),
			) );
		}

		$sources = ag_fixture_sources();
		$union   = isset( $_POST['union'] ) ? sanitize_key( wp_unslash( $_POST['union'] ) ) : '';
		$dry_run = ! empty( $_POST['dry_run'] );
		$log     = new AG_Admin_Sync_Log();

		if ( ! isset( $sources[ $union ] ) ) {
			self::finish( array( 'ok' => false, 'dry_run' => $dry_run, 'title' => 'Άγνωστη ένωση.', 'lines' => array() ) );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}

		$sync   = new AG_Fixture_Sync();
		$counts = $sync->run( array( $union => $sources[ $union ] ), array(
			'dry_run' => $dry_run,
			'logger'  => static function ( $msg ) use ( $log ) {
				$log->add( 0 === strpos( $msg, 'Warning:' ) ? 'warning' : 'log', $msg );
			},
		) );

		self::finish( array(
			'ok'      => 0 === (int) $counts['errors'],
			'dry_run' => $dry_run,
			'title'   => sprintf(
				'%s%s: %d νέοι, %d ενημερώθηκαν, %d αμετάβλητοι, %d αναβολές, %d χωρίς ημερομηνία, %d νέοι σύλλογοι, %d σφάλματα.',
				$dry_run ? 'Dry run — ' : '',
				function_exists( 'ag_union_label' ) ? ag_union_label( $union ) : $union,
				$counts['created'], $counts['updated'], $counts['unchanged'], $counts['postponed'],
				$counts['undated'], $counts['clubs_created'], $counts['errors']
			),
			'lines'   => $log->lines,
		) );
	}

	// -----------------------------------------------------------------

	private static function finish( $result ) {
		// Keep the log readable but bounded (transients live in wp_options).
		if ( count( $result['lines'] ) > 2000 ) {
			$result['lines']   = array_slice( $result['lines'], 0, 2000 );
			$result['lines'][] = array( 'warning', '… (το log κόπηκε στις 2000 γραμμές)' );
		}
		set_transient( self::RESULT_KEY . get_current_user_id(), $result, 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'tools.php?page=' . self::SLUG ) );
		exit;
	}
}

/** Collects importer/sync output for display on the admin page. */
class AG_Admin_Sync_Log {
	/** @var array<int, array{0:string,1:string}> */
	public $lines = array();

	public function add( $level, $msg ) {
		$this->lines[] = array( $level, (string) $msg );
	}
}

/** Thrown by the WP_CLI stand-in's error(), which in real WP-CLI exits. */
class AG_Admin_Sync_Halt extends RuntimeException {}

AG_Admin_Sync::boot();
