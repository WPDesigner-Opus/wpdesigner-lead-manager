<?php
/**
 * Activation routine.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

defined( 'ABSPATH' ) || exit;

/**
 * Creates tables, capabilities, default options and cron events.
 */
class Activator {

	/**
	 * Activation hook callback.
	 *
	 * @param bool $network_wide Whether activated network-wide on multisite.
	 */
	public static function activate( $network_wide = false ): void {
		if ( is_multisite() && $network_wide ) {
			$site_ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			);
			foreach ( $site_ids as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::activate_site();
				restore_current_blog();
			}
			return;
		}
		self::activate_site();
	}

	/**
	 * Set up a single site.
	 */
	public static function activate_site(): void {
		Database::install();
		Security::add_capabilities();
		self::ensure_options();
		Plugin::schedule_events();
		Stats::flush_cache();
	}

	/**
	 * Make sure the settings option exists so the Settings API never runs
	 * add_option() (which would sanitize twice) on first save.
	 */
	public static function ensure_options(): void {
		if ( false === get_option( Settings::OPTION, false ) ) {
			add_option( Settings::OPTION, array(), '', false );
		}
	}
}
