<?php
/**
 * Union fixture sync (EPSA Athens, EPS Piraeus, EPSDA West Attica).
 *
 * All three unions run the same results software, so one parser covers
 * them: one page per league group, e.g.
 *   https://www.epsath.gr/results/display_schedule.php?league_id=1534
 * The groups to sync are listed in ag_fixture_sources() below. Fixtures
 * are created/updated weekly through WP-Cron, and on demand via WP-CLI:
 *
 *   wp ag-sync fixtures --dry-run           # preview, writes nothing
 *   wp ag-sync fixtures                     # every source
 *   wp ag-sync fixtures --union=epspeir     # one union only
 *   wp ag-sync fixtures --union=epsa --league=1534
 *   wp ag-sync status                       # last run + next scheduled run
 *
 * How a row becomes a fixture:
 * - Identity is "union + league + matchday + home + away" (stored in
 *   ag_external_id), so re-running updates the same post: dates, grounds
 *   and scores fill in week by week as the union publishes them.
 * - Rows with no date yet (later matchdays) are skipped. They are picked
 *   up by a later run once the union gives them a date.
 * - A fixture that HAD a date but has since lost it on the union's page is
 *   marked `postponed`, so it drops off "upcoming" lists instead of
 *   showing a stale kickoff.
 * - Clubs and grounds are matched to existing posts with the same
 *   accent/case-insensitive normalisation the CSV importer uses, limited to
 *   that union (two unions can both have a "ΗΦΑΙΣΤΟΣ" or a "ΜΟΣΧΑΤΟΥ"). A club that isn't found is created (title + union only);
 *   a ground that isn't found is left blank and reported.
 * - Each fixture (and both its clubs) is tagged with the competition term
 *   "<union label>" > "<division>", e.g. "EPSA Athens" > "Α Κατηγορία 1ος Όμιλος".
 * - Editorial fields (door price, vibe note, transit note) are never touched.
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * League groups to sync, as union code => league_id list. Each season the
 * unions issue new league_id values — update this list (or use the
 * `ag_fixture_sources` filter) when the new season's pages go up.
 */
function ag_fixture_sources() {
	$sources = array(
		'epsa'    => array(
			1534, 1535,             // Α Κατηγορία 1ος, 2ος Όμιλος
			1537, 1538, 1539,       // Β Κατηγορία 1ος–3ος Όμιλος
			1541, 1542, 1543, 1544, // Γ Κατηγορία 1ος–4ος Όμιλος
		),
		'epspeir' => array(
			726, 727,               // Α Κατηγορία 1ος, 2ος Όμιλος
			738, 729,               // Β Κατηγορία 1ος, 2ος Όμιλος
			735, 736,               // Γ Κατηγορία 1ος, 2ος Όμιλος
		),
		'epsda'   => array(
			278,                    // Α Κατηγορία
			279,                    // Β Κατηγορία
		),
	);
	return (array) apply_filters( 'ag_fixture_sources', $sources );
}

class AG_Fixture_Sync {

	/** Union code => site. All three use the same /results/ pages. */
	const HOSTS = array(
		'epsa'    => 'https://www.epsath.gr',
		'epspeir' => 'https://www.epspeir.gr',
		'epsda'   => 'https://www.epsda.gr',
	);
	const SCHEDULE_PATH = '/results/display_schedule.php?league_id=';
	const CRON_HOOK     = 'ag_fixture_sync';
	const LAST_RUN_OPT  = 'ag_fixture_last_sync';
	const LOCK          = 'ag_fixture_sync_lock';

	/** @var bool */
	private $dry_run = false;

	/** @var callable */
	private $logger;

	/** @var array union => [ normalized club title => post ID ] */
	private $club_map = array();

	/** @var array union => [ normalized ground title => post ID ] */
	private $ground_map = array();

	/** @var array union => [ union's field_id => ground post ID ] */
	private $ground_by_field = array();

	/** @var string union code of the source being synced */
	private $union = '';

	/** @var array */
	private $counts = array();

	/** @var string[] */
	private $warnings = array();

	// -----------------------------------------------------------------
	// Bootstrapping: meta, cron, keeping future fixtures visible
	// -----------------------------------------------------------------

	public static function boot() {
		add_action( 'init', array( __CLASS__, 'register_meta' ), 20 );
		add_action( 'init', array( __CLASS__, 'maybe_schedule' ), 30 );
		add_action( self::CRON_HOOK, array( __CLASS__, 'run_from_cron' ) );
		add_action( 'switch_theme', array( __CLASS__, 'unschedule' ) );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'keep_fixtures_published' ), 10, 2 );
	}

	public static function register_meta() {
		$fixture_meta = array(
			'ag_external_id'  => 'string',  // "<union>:<league>:<round>:<home>:<away>" — the sync's identity key
			'ag_union_game_id' => 'integer', // the union's game_id, once it publishes a match page
			'ag_round'        => 'integer', // matchday number
			'ag_sync_hash'    => 'string',  // fingerprint of the last synced row, to skip unchanged posts
		);
		foreach ( $fixture_meta as $key => $type ) {
			register_post_meta( 'fixture', $key, array(
				'show_in_rest' => true,
				'single'       => true,
				'type'         => $type,
			) );
		}
		register_post_meta( 'ground', 'ag_union_field_id', array(
			'show_in_rest' => true,
			'single'       => true,
			'type'         => 'integer', // the union's field_id, remembered after the first name match
		) );
	}

	/**
	 * Weekly, on Thursday at 12:00 Athens time by default: late enough for
	 * the weekend's and any Wednesday's results to be posted, and the unions
	 * normally publish the coming weekend's dates and grounds by then.
	 * Change with the `ag_fixture_sync_first_run` filter (any strtotime
	 * string) and run `wp cron event delete ag_fixture_sync` to re-schedule.
	 */
	public static function maybe_schedule() {
		if ( wp_next_scheduled( self::CRON_HOOK ) ) {
			return;
		}
		$when = apply_filters( 'ag_fixture_sync_first_run', 'next thursday 12:00' );
		$dt   = new DateTime( $when, wp_timezone() );
		wp_schedule_event( $dt->getTimestamp(), 'weekly', self::CRON_HOOK );
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * The theme's convention is "a fixture's post_date IS its kickoff". WP
	 * turns any published post with a future date into status `future`,
	 * which normal queries (including ag_upcoming_fixtures_args) don't
	 * return — so every upcoming fixture would be invisible. Keep fixtures
	 * `publish` whatever their date.
	 */
	public static function keep_fixtures_published( $data, $postarr ) {
		if ( 'fixture' === $data['post_type'] && 'future' === $data['post_status'] ) {
			$data['post_status'] = 'publish';
		}
		return $data;
	}

	public static function run_from_cron() {
		$sync = new self();
		$sync->run( ag_fixture_sources(), array(
			'logger' => static function ( $msg ) {
				if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
					error_log( '[ag-fixture-sync] ' . $msg ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
				}
			},
		) );
	}

	// -----------------------------------------------------------------
	// Run
	// -----------------------------------------------------------------

	/**
	 * @param array $sources union code => int[] league_ids
	 * @param array $opts    dry_run (bool), logger (callable)
	 * @return array counts
	 */
	public function run( $sources, $opts = array() ) {
		$this->dry_run  = ! empty( $opts['dry_run'] );
		$this->logger   = $opts['logger'] ?? static function () {};
		$this->counts   = array_fill_keys( array( 'created', 'updated', 'unchanged', 'postponed', 'undated', 'clubs_created', 'errors' ), 0 );
		$this->warnings = array();

		if ( ! $this->dry_run ) {
			if ( get_transient( self::LOCK ) ) {
				$this->log( 'Another sync is already running — stopping.' );
				return $this->counts;
			}
			set_transient( self::LOCK, 1, 15 * MINUTE_IN_SECONDS );
		}

		$this->load_lookup_maps();

		$first = true;
		foreach ( $sources as $union => $league_ids ) {
			if ( ! isset( self::HOSTS[ $union ] ) ) {
				$this->warn( "Unknown union \"{$union}\" in ag_fixture_sources() — skipped." );
				continue;
			}
			$this->union = $union;
			foreach ( (array) $league_ids as $league_id ) {
				if ( ! $first ) {
					sleep( 2 ); // be gentle with the unions' servers
				}
				$first = false;
				$this->sync_league( (int) $league_id );
			}
		}

		if ( ! $this->dry_run ) {
			delete_transient( self::LOCK );
			update_option( self::LAST_RUN_OPT, array(
				'time'     => time(),
				'sources'  => $sources,
				'counts'   => $this->counts,
				'warnings' => array_slice( array_values( array_unique( $this->warnings ) ), 0, 50 ),
			), false );
		}

		return $this->counts;
	}

	public function warnings() {
		return array_values( array_unique( $this->warnings ) );
	}

	private function sync_league( $league_id ) {
		$url      = self::HOSTS[ $this->union ] . self::SCHEDULE_PATH . $league_id;
		$tag      = "{$this->union} {$league_id}";
		$response = wp_remote_get( $url, array(
			'timeout'    => 30,
			'user-agent' => 'groundhopping.gr fixture sync (+https://groundhopping.gr)',
		) );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			$why = is_wp_error( $response ) ? $response->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code( $response );
			$this->warn( "{$tag}: couldn't fetch {$url} ({$why}) — skipped." );
			++$this->counts['errors'];
			return;
		}

		$page = self::parse( wp_remote_retrieve_body( $response ) );
		if ( ! $page['division'] || ! $page['rounds'] ) {
			$this->warn( "{$tag}: page didn't look like a fixture list (layout changed?) — skipped." );
			++$this->counts['errors'];
			return;
		}

		// Names we can trust for splitting "A - B - C": byes, clubs already in
		// the database, and both sides of every row with a single " - ".
		$known = array_merge( $page['byes'], array_keys( $this->club_map[ $this->union ] ?? array() ) );
		foreach ( $page['rounds'] as $rows ) {
			foreach ( $rows as $row ) {
				$parts = preg_split( '/\s+-\s+/u', $row['teams'] );
				if ( 2 === count( $parts ) ) {
					$known[] = self::normalize( $parts[0] );
					$known[] = self::normalize( $parts[1] );
				}
			}
		}

		$this->log( "{$tag}: {$page['division']} ({$page['season']}) — " . count( $page['rounds'] ) . ' matchdays.' );
		$term_id  = $this->ensure_division_term( $page['division'] );
		$club_ids = array();

		foreach ( $page['rounds'] as $round => $rows ) {
			foreach ( $rows as $row ) {
				$teams = self::split_teams( $row['teams'], $known );
				if ( ! $teams ) {
					$this->warn( "{$tag} md{$round}: couldn't tell the two teams apart in \"{$row['teams']}\" — skipped." );
					++$this->counts['errors'];
					continue;
				}
				$home_id = $this->club_id( $teams[0] );
				$away_id = $this->club_id( $teams[1] );
				$club_ids[ $home_id ] = true;
				$club_ids[ $away_id ] = true;

				$this->sync_row( $league_id, $round, $row, $teams, $home_id, $away_id, $term_id );
			}
		}

		// Tag every club in this group with the division (replaces the
		// previous one, so promotion/relegation is handled next season).
		if ( ! $this->dry_run && $term_id ) {
			foreach ( array_keys( $club_ids ) as $club_id ) {
				if ( $club_id > 0 ) {
					wp_set_object_terms( $club_id, array( $term_id ), 'competition', false );
				}
			}
		}
	}

	private function sync_row( $league_id, $round, $row, $teams, $home_id, $away_id, $term_id ) {
		$external_id = sprintf( '%s:%d:%d:%s:%s', $this->union, $league_id, $round, self::normalize( $teams[0] ), self::normalize( $teams[1] ) );
		$existing_id = $this->find_fixture( $external_id );
		$label       = "md{$round} {$teams[0]} - {$teams[1]}";

		$kickoff = null;
		if ( $row['date'] && $row['time'] ) {
			$kickoff = DateTime::createFromFormat( '!d/m/y H:i', $row['date'] . ' ' . $row['time'], wp_timezone() );
		}

		if ( ! $kickoff ) {
			// Previously dated but now blank on the union's page = moved/postponed.
			if ( $existing_id && 'postponed' !== get_post_meta( $existing_id, 'ag_status', true ) ) {
				if ( ! $this->dry_run ) {
					update_post_meta( $existing_id, 'ag_status', 'postponed' );
					update_post_meta( $existing_id, 'ag_sync_hash', '' );
				}
				$this->log( ( $this->dry_run ? '[dry-run] ' : '' ) . "Postponed (date removed by the union): {$label}" );
				++$this->counts['postponed'];
			} else {
				++$this->counts['undated'];
			}
			return;
		}

		$ground_id = $this->ground_id( $row['ground'], $row['field_id'] );

		$home_score = $away_score = '';
		if ( preg_match( '/^(\d+)\s*-\s*(\d+)$/', $row['result'], $m ) ) {
			$home_score = (int) $m[1];
			$away_score = (int) $m[2];
		} elseif ( '' !== $row['result'] ) {
			$this->warn( "{$label}: unrecognised result \"{$row['result']}\" — score left blank." );
		}

		$status = '' !== $home_score ? 'finished' : 'scheduled';
		if ( 'scheduled' === $status && $existing_id ) {
			$current = get_post_meta( $existing_id, 'ag_status', true );
			if ( 'live' === $current ) {
				$status = $current; // set by hand on matchday — don't overwrite
			}
		}

		$post_date = $kickoff->format( 'Y-m-d H:i:s' );
		$title     = $this->club_title( $home_id, $teams[0] ) . ' vs ' . $this->club_title( $away_id, $teams[1] );
		$meta      = array(
			'ag_kickoff'      => $kickoff->format( 'c' ),
			'ag_home_club_id' => $home_id > 0 ? $home_id : '',
			'ag_away_club_id' => $away_id > 0 ? $away_id : '',
			'ag_ground_id'    => $ground_id ?: '',
			'ag_home_score'   => $home_score,
			'ag_away_score'   => $away_score,
			'ag_status'       => $status,
			'ag_source'       => wp_parse_url( self::HOSTS[ $this->union ], PHP_URL_HOST ) . ' league_id=' . $league_id,
			'ag_external_id'  => $external_id,
			'ag_round'        => (int) $round,
			'ag_union_game_id' => $row['game_id'] ? (int) $row['game_id'] : '',
		);
		$hash = md5( wp_json_encode( array( $title, $post_date, $meta, $term_id ) ) );

		if ( $existing_id && get_post_meta( $existing_id, 'ag_sync_hash', true ) === $hash ) {
			++$this->counts['unchanged'];
			return;
		}

		$verb = $existing_id ? 'Updated' : 'Created';
		$this->log( ( $this->dry_run ? '[dry-run] ' : '' ) . "{$verb}: {$label} — {$post_date}" . ( '' !== $home_score ? " ({$home_score}-{$away_score})" : '' ) );
		++$this->counts[ $existing_id ? 'updated' : 'created' ];

		if ( $this->dry_run ) {
			return;
		}

		$postarr = array(
			'post_type'     => 'fixture',
			'post_title'    => $title,
			'post_status'   => 'publish',
			'post_date'     => $post_date,
			'post_date_gmt' => get_gmt_from_date( $post_date ),
		);
		if ( $existing_id ) {
			$postarr['ID'] = $existing_id;
			$post_id       = wp_update_post( $postarr, true );
		} else {
			$post_id = wp_insert_post( $postarr, true );
		}
		if ( is_wp_error( $post_id ) ) {
			$this->warn( "{$label}: couldn't save — " . $post_id->get_error_message() );
			++$this->counts['errors'];
			return;
		}

		foreach ( $meta as $key => $value ) {
			if ( '' === $value ) {
				delete_post_meta( $post_id, $key ); // e.g. a score the union removed again
			} else {
				update_post_meta( $post_id, $key, $value );
			}
		}
		update_post_meta( $post_id, 'ag_sync_hash', $hash );

		if ( $term_id ) {
			wp_set_object_terms( $post_id, array( $term_id ), 'competition', false );
		}
	}

	// -----------------------------------------------------------------
	// Parsing (pure PHP, no WordPress calls — testable on its own)
	// -----------------------------------------------------------------

	/**
	 * @return array{division:string, season:string, rounds:array<int, array>, byes:string[]}
	 */
	public static function parse( $html ) {
		$out = array( 'division' => '', 'season' => '', 'rounds' => array(), 'byes' => array() );

		$doc  = new DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="utf-8"?>' . $html );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$xp = new DOMXPath( $doc );

		// <title>ΕΠΣ Αθηνών: Πρόγραμμα Αγώνων: Α Κατηγορία 1ος Όμιλος, 2026 2027</title>
		// (Piraeus writes "2026-2027", West Attica "2026-27".)
		$title_node = $xp->query( '//title' )->item( 0 );
		if ( $title_node ) {
			$parts = explode( ':', self::clean( $title_node->textContent ) );
			$tail  = trim( end( $parts ) );
			if ( preg_match( '/^(.*?),\s*(\d{4})\s*[-\/ ]?\s*(\d{2,4})$/u', $tail, $m ) ) {
				$out['division'] = trim( $m[1] );
				$out['season']   = $m[2] . '-' . ( 2 === strlen( $m[3] ) ? substr( $m[2], 0, 2 ) . $m[3] : $m[3] );
			} else {
				$out['division'] = $tail;
			}
		}

		foreach ( $xp->query( '//h2' ) as $h2 ) {
			if ( ! preg_match( '/(\d+)\s*η\s+Αγωνιστική/u', $h2->textContent, $m ) ) {
				continue;
			}
			$round = (int) $m[1];
			$rows  = array();

			// Walk the siblings up to the next <h2>: the table, then "Ρεπό: X".
			for ( $n = $h2->nextSibling; $n && 'h2' !== strtolower( $n->nodeName ); $n = $n->nextSibling ) {
				if ( 'table' === strtolower( $n->nodeName ) ) {
					foreach ( $xp->query( './/tr[td]', $n ) as $tr ) {
						$rows[] = self::parse_row( $xp, $tr );
					}
				} elseif ( 'b' === strtolower( $n->nodeName ) && false !== mb_strpos( $n->textContent, 'Ρεπό' ) ) {
					$bye = $n->nextSibling ? self::clean( $n->nextSibling->textContent ) : '';
					if ( '' !== $bye ) {
						$out['byes'][] = self::normalize( $bye );
					}
				}
			}
			$out['rounds'][ $round ] = array_values( array_filter( $rows, static function ( $r ) {
				return '' !== $r['teams'];
			} ) );
		}

		$out['byes'] = array_values( array_unique( $out['byes'] ) );
		return $out;
	}

	private static function parse_row( DOMXPath $xp, DOMElement $tr ) {
		$cells = array();
		foreach ( $xp->query( './td', $tr ) as $td ) {
			$cells[] = $td;
		}
		$text = static function ( $i ) use ( $cells ) {
			return isset( $cells[ $i ] ) ? self::clean( $cells[ $i ]->textContent ) : '';
		};

		$game_id = '';
		$game    = $xp->query( './/a[contains(@href, "game_id=")]', $tr )->item( 0 );
		if ( $game && preg_match( '/game_id=(\d+)/', $game->getAttribute( 'href' ), $m ) ) {
			$game_id = $m[1];
		}
		$field_id = '';
		if ( isset( $cells[1] ) ) {
			$field = $xp->query( './/a[contains(@href, "field_id=")]', $cells[1] )->item( 0 );
			if ( $field && preg_match( '/field_id=(\d+)/', $field->getAttribute( 'href' ), $m ) ) {
				$field_id = $m[1];
			}
		}

		return array(
			'teams'    => $text( 0 ),
			'ground'   => $text( 1 ),
			'date'     => $text( 3 ),
			'time'     => $text( 4 ),
			'result'   => $text( 6 ),
			'game_id'  => $game_id,
			'field_id' => $field_id,
		);
	}

	/**
	 * Split "HOME - AWAY" into two names. A plain explode won't do: some
	 * club names contain " - " themselves (e.g. "ΑΠΟΛΛΩΝ ΑΘΗΝΩΝ - ΔΑΦΝΗ").
	 * Try every " - " position and keep the split where the most sides are
	 * recognised club names; a tie between candidates is treated as unsafe.
	 *
	 * @param string   $text
	 * @param string[] $known normalized club names
	 * @return string[]|null [home, away]
	 */
	public static function split_teams( $text, $known ) {
		$parts = preg_split( '/\s+-\s+/u', trim( $text ) );
		if ( count( $parts ) < 2 ) {
			return null;
		}
		if ( 2 === count( $parts ) ) {
			return array( trim( $parts[0] ), trim( $parts[1] ) );
		}

		$known_set  = array_flip( $known );
		$best       = null;
		$best_score = -1;
		$tie        = false;
		for ( $i = 1; $i < count( $parts ); $i++ ) {
			$home  = trim( implode( ' - ', array_slice( $parts, 0, $i ) ) );
			$away  = trim( implode( ' - ', array_slice( $parts, $i ) ) );
			$score = (int) isset( $known_set[ self::normalize( $home ) ] ) + (int) isset( $known_set[ self::normalize( $away ) ] );
			if ( $score > $best_score ) {
				$best       = array( $home, $away );
				$best_score = $score;
				$tie        = false;
			} elseif ( $score === $best_score ) {
				$tie = true;
			}
		}
		return ( $best_score > 0 && ! $tie ) ? $best : null;
	}

	/** Same normalisation as the CSV importer: no accents, upper case, single spaces. */
	public static function normalize( $str ) {
		static $map = array(
			'Ά' => 'Α', 'Έ' => 'Ε', 'Ή' => 'Η', 'Ί' => 'Ι', 'Ό' => 'Ο', 'Ύ' => 'Υ', 'Ώ' => 'Ω',
			'ά' => 'α', 'έ' => 'ε', 'ή' => 'η', 'ί' => 'ι', 'ό' => 'ο', 'ύ' => 'υ', 'ώ' => 'ω',
			'ϊ' => 'ι', 'ϋ' => 'υ', 'ΐ' => 'ι', 'ΰ' => 'υ', 'Ϊ' => 'Ι', 'Ϋ' => 'Υ',
		);
		$str = strtr( trim( (string) $str ), $map );
		$str = mb_strtoupper( $str, 'UTF-8' );
		return trim( preg_replace( '/\s+/u', ' ', $str ) );
	}

	private static function clean( $str ) {
		$str = str_replace( "\xC2\xA0", ' ', (string) $str ); // &nbsp;
		return trim( preg_replace( '/\s+/u', ' ', $str ) );
	}

	// -----------------------------------------------------------------
	// Lookups
	// -----------------------------------------------------------------

	private function load_lookup_maps() {
		$clubs = get_posts( array(
			'post_type'      => 'club',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
		) );
		foreach ( $clubs as $club ) {
			$union = (string) get_post_meta( $club->ID, 'ag_union', true );
			$this->club_map[ $union ][ self::normalize( $club->post_title ) ] = $club->ID;
		}

		$grounds = get_posts( array(
			'post_type'      => 'ground',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
		) );
		foreach ( $grounds as $ground ) {
			$union = (string) get_post_meta( $ground->ID, 'ag_union', true );
			$this->ground_map[ $union ][ self::normalize( $ground->post_title ) ] = $ground->ID;
			$field_id = (int) get_post_meta( $ground->ID, 'ag_union_field_id', true );
			if ( $field_id ) {
				$this->ground_by_field[ $union ][ $field_id ] = $ground->ID;
			}
		}
	}

	/** @return int post ID; negative placeholder in dry runs for clubs that would be created */
	private function club_id( $name ) {
		$norm = self::normalize( $name );
		$u    = $this->union;
		if ( isset( $this->club_map[ $u ][ $norm ] ) ) {
			return $this->club_map[ $u ][ $norm ];
		}

		$this->log( ( $this->dry_run ? '[dry-run] ' : '' ) . "New club (not in clubs list yet): {$name}" );
		++$this->counts['clubs_created'];

		if ( $this->dry_run ) {
			$this->club_map[ $u ][ $norm ] = -1 - count( $this->club_map[ $u ] ?? array() );
			return $this->club_map[ $u ][ $norm ];
		}

		$id = wp_insert_post( array(
			'post_type'   => 'club',
			'post_title'  => $name,
			'post_status' => 'publish',
		), true );
		if ( is_wp_error( $id ) ) {
			$this->warn( "Couldn't create club {$name}: " . $id->get_error_message() );
			return 0;
		}
		update_post_meta( $id, 'ag_union', $u );
		$this->club_map[ $u ][ $norm ] = $id;
		return $id;
	}

	private function club_title( $club_id, $fallback ) {
		return $club_id > 0 ? get_the_title( $club_id ) : $fallback;
	}

	private function ground_id( $name, $field_id ) {
		$field_id = (int) $field_id;
		$u        = $this->union;
		if ( $field_id && isset( $this->ground_by_field[ $u ][ $field_id ] ) ) {
			return $this->ground_by_field[ $u ][ $field_id ];
		}
		if ( '' === $name ) {
			return 0;
		}
		$norm = self::normalize( $name );
		if ( isset( $this->ground_map[ $u ][ $norm ] ) ) {
			$id = $this->ground_map[ $u ][ $norm ];
			if ( $field_id ) {
				$this->ground_by_field[ $u ][ $field_id ] = $id;
				if ( ! $this->dry_run ) {
					update_post_meta( $id, 'ag_union_field_id', $field_id );
				}
			}
			return $id;
		}
		$this->warn( "{$u}: ground \"{$name}\" (field_id {$field_id}) isn't in the grounds list — fixture saved without a ground." );
		return 0;
	}

	private function find_fixture( $external_id ) {
		$ids = get_posts( array(
			'post_type'      => 'fixture',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_key'       => 'ag_external_id', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $external_id, // phpcs:ignore WordPress.DB.SlowDBQuery
		) );
		return $ids ? (int) $ids[0] : 0;
	}

	/** "<union label>" > "<division>", matching what `wp ag-import competitions` builds. */
	private function ensure_division_term( $division ) {
		$parent_name = function_exists( 'ag_union_label' ) ? ag_union_label( $this->union ) : strtoupper( $this->union );
		$parent      = term_exists( $parent_name, 'competition', 0 );
		if ( ! $parent ) {
			if ( $this->dry_run ) {
				return 0;
			}
			$parent = wp_insert_term( $parent_name, 'competition', array( 'slug' => $this->union ) );
			if ( is_wp_error( $parent ) ) {
				$this->warn( "Couldn't create competition term {$parent_name}: " . $parent->get_error_message() );
				return 0;
			}
		}
		$parent_id = (int) ( is_array( $parent ) ? $parent['term_id'] : $parent );

		$child = term_exists( $division, 'competition', $parent_id );
		if ( ! $child ) {
			if ( $this->dry_run ) {
				return 0;
			}
			$child = wp_insert_term( $division, 'competition', array( 'parent' => $parent_id ) );
			if ( is_wp_error( $child ) ) {
				$this->warn( "Couldn't create competition term {$division}: " . $child->get_error_message() );
				return 0;
			}
		}
		return (int) ( is_array( $child ) ? $child['term_id'] : $child );
	}

	private function log( $msg ) {
		call_user_func( $this->logger, $msg );
	}

	private function warn( $msg ) {
		$this->warnings[] = $msg;
		$this->log( 'Warning: ' . $msg );
	}
}

AG_Fixture_Sync::boot();

// ---------------------------------------------------------------------
// WP-CLI
// ---------------------------------------------------------------------

if ( defined( 'WP_CLI' ) && WP_CLI ) {

	/**
	 * Sync union fixtures (EPSA, EPS Piraeus, EPSDA).
	 *
	 * ## OPTIONS
	 *
	 * [--union=<code>]
	 * : Only this union: epsa, epspeir or epsda. Default: all in ag_fixture_sources().
	 *
	 * [--league=<ids>]
	 * : Comma-separated league_id values (needs --union).
	 *
	 * [--dry-run]
	 * : Fetch and match everything, write nothing.
	 *
	 * ## EXAMPLES
	 *
	 *     wp ag-sync fixtures --dry-run
	 *     wp ag-sync fixtures --union=epspeir
	 *     wp ag-sync fixtures --union=epsa --league=1534
	 *
	 * @when after_wp_load
	 */
	WP_CLI::add_command( 'ag-sync fixtures', static function ( $args, $assoc_args ) {
		$sources = ag_fixture_sources();
		if ( isset( $assoc_args['union'] ) ) {
			$union = strtolower( $assoc_args['union'] );
			if ( ! isset( $sources[ $union ] ) ) {
				WP_CLI::error( "No sources for union \"{$union}\". Known: " . implode( ', ', array_keys( $sources ) ) );
			}
			$leagues = isset( $assoc_args['league'] )
				? array_filter( array_map( 'intval', explode( ',', $assoc_args['league'] ) ) )
				: $sources[ $union ];
			$sources = array( $union => $leagues );
		} elseif ( isset( $assoc_args['league'] ) ) {
			WP_CLI::error( '--league needs --union too (league_id values overlap between unions).' );
		}

		$sync   = new AG_Fixture_Sync();
		$counts = $sync->run( $sources, array(
			'dry_run' => isset( $assoc_args['dry-run'] ),
			'logger'  => static function ( $msg ) {
				WP_CLI::log( $msg );
			},
		) );

		WP_CLI::success( sprintf(
			'%d created, %d updated, %d unchanged, %d postponed, %d not dated yet, %d new club(s), %d error(s)%s.',
			$counts['created'], $counts['updated'], $counts['unchanged'], $counts['postponed'],
			$counts['undated'], $counts['clubs_created'], $counts['errors'],
			isset( $assoc_args['dry-run'] ) ? ' (dry run)' : ''
		) );
	} );

	/**
	 * Show the last fixture sync and when the next one is due.
	 *
	 * @when after_wp_load
	 */
	WP_CLI::add_command( 'ag-sync status', static function () {
		$next = wp_next_scheduled( AG_Fixture_Sync::CRON_HOOK );
		WP_CLI::log( 'Next run: ' . ( $next ? wp_date( 'D j M Y H:i', $next ) : 'not scheduled' ) );

		$last = get_option( AG_Fixture_Sync::LAST_RUN_OPT );
		if ( ! $last ) {
			WP_CLI::log( 'Last run: never' );
			return;
		}
		$summary = array();
		foreach ( $last['sources'] as $union => $ids ) {
			$summary[] = $union . ' (' . count( $ids ) . ' groups)';
		}
		WP_CLI::log( 'Last run: ' . wp_date( 'D j M Y H:i', $last['time'] ) . ' — ' . implode( ', ', $summary ) );
		foreach ( $last['counts'] as $k => $v ) {
			WP_CLI::log( "  {$k}: {$v}" );
		}
		foreach ( $last['warnings'] as $w ) {
			WP_CLI::warning( $w );
		}
	} );
}
