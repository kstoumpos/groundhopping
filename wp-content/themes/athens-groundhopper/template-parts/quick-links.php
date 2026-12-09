<?php
/**
 * Quick links to the three main archives. Used on 404.php and on
 * search.php's empty-results state, so a dead end still points somewhere
 * useful rather than leaving the visitor stuck.
 *
 * @package Athens_Groundhopper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="flex flex-wrap gap-3">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="ag-btn-outline text-xs"><?php esc_html_e( 'Home', 'athens-groundhopper' ); ?></a>
	<a href="<?php echo esc_url( get_post_type_archive_link( 'fixture' ) ); ?>" class="ag-btn-outline text-xs"><?php esc_html_e( 'Fixtures', 'athens-groundhopper' ); ?></a>
	<a href="<?php echo esc_url( get_post_type_archive_link( 'club' ) ); ?>" class="ag-btn-outline text-xs"><?php esc_html_e( 'Clubs', 'athens-groundhopper' ); ?></a>
	<a href="<?php echo esc_url( get_post_type_archive_link( 'ground' ) ); ?>" class="ag-btn-outline text-xs"><?php esc_html_e( 'Grounds', 'athens-groundhopper' ); ?></a>
</div>
