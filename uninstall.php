<?php
// Rimuove impostazioni, registro dei consensi e attività pianificate. Le pagine create restano.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
global $wpdb;
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'pck_consents' ); // phpcs:ignore WordPress.DB
foreach ( array( 'pck_settings', 'pck_scan', 'pck_db_version' ) as $o ) {
	delete_option( $o );
}
delete_site_transient( 'pck_github_release' );
wp_clear_scheduled_hook( 'pck_weekly_scan' );
wp_clear_scheduled_hook( 'pck_purge_consents' );
