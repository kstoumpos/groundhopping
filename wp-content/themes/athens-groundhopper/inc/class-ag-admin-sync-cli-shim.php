<?php
/**
 * Minimal stand-in for WP-CLI's static API, used only when the importer
 * runs from Tools → Groundhopping Sync (see class-ag-admin-sync.php).
 * Required on demand inside that admin-post handler — never on a normal
 * request and never when the real WP-CLI is loaded.
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) || class_exists( 'WP_CLI', false ) ) {
	return;
}

// phpcs:ignore Generic.Files.OneObjectStructurePerFile, PEAR.NamingConventions.ValidClassName
class WP_CLI {

	/** @var AG_Admin_Sync_Log|null */
	public static $sink = null;

	private static function out( $level, $msg ) {
		if ( self::$sink ) {
			self::$sink->add( $level, $msg );
		}
	}

	public static function log( $msg ) {
		self::out( 'log', $msg );
	}

	public static function line( $msg = '' ) {
		self::out( 'log', $msg );
	}

	public static function warning( $msg ) {
		self::out( 'warning', 'Warning: ' . $msg );
	}

	public static function success( $msg ) {
		self::out( 'success', 'Success: ' . $msg );
	}

	/** Real WP-CLI exits here; stop the current file instead. */
	public static function error( $msg, $exit = true ) {
		self::out( 'error', 'Error: ' . ( is_wp_error( $msg ) ? $msg->get_error_message() : $msg ) );
		if ( false !== $exit ) {
			throw new AG_Admin_Sync_Halt( is_string( $msg ) ? $msg : 'error' );
		}
	}

	/** The importer file registers itself at the bottom; nothing to do here. */
	public static function add_command( $name, $callable, $args = array() ) {
		return true;
	}
}
