<?php
/**
 * Uninstall routine.
 *
 * Data is removed ONLY when the administrator enabled
 * Settings → Privacy → "Delete all data on uninstall". Otherwise leads,
 * notes, activities, follow-ups and settings are kept so the plugin can be
 * reinstalled without data loss. Scheduled events are always cleared.
 *
 * @package WPDesigner\LeadManager
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! defined( 'WDLM_PATH' ) ) {
	define( 'WDLM_PATH', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'WDLM_DB_VERSION' ) ) {
	define( 'WDLM_DB_VERSION', '1.0.0' );
}
require_once WDLM_PATH . 'includes/class-database.php';
require_once WDLM_PATH . 'includes/class-security.php';

/**
 * Uninstall a single site.
 */
function wdlm_uninstall_site(): void {
	wp_clear_scheduled_hook( 'wdlm_process_reminders' );
	wp_clear_scheduled_hook( 'wdlm_daily_maintenance' );

	$settings = get_option( 'wdlm_settings', array() );
	if ( ! is_array( $settings ) || empty( $settings['delete_on_uninstall'] ) ) {
		return; // Keep all data (default).
	}

	\WPDesigner\LeadManager\Database::drop_tables();
	\WPDesigner\LeadManager\Security::remove_capabilities();

	foreach ( array( 'wdlm_settings', 'wdlm_db_version', 'wdlm_cache_version', 'wdlm_mail_log', 'wdlm_last_reminder_run', 'wdlm_last_retention' ) as $option ) {
		delete_option( $option );
	}

	global $wpdb;
	// Remove plugin transients (statistics cache and rate-limit counters).
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_wdlm\\_%' OR option_name LIKE '\\_transient\\_timeout\\_wdlm\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

if ( is_multisite() ) {
	$wdlm_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $wdlm_site_ids as $wdlm_site_id ) {
		switch_to_blog( (int) $wdlm_site_id );
		wdlm_uninstall_site();
		restore_current_blog();
	}
} else {
	wdlm_uninstall_site();
}
