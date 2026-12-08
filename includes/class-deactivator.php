<?php
/**
 * Deactivation routine.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

defined( 'ABSPATH' ) || exit;

/**
 * Clears scheduled events. Data and settings are kept.
 */
class Deactivator {

	/**
	 * Deactivation hook callback.
	 *
	 * @param bool $network_wide Whether deactivated network-wide.
	 */
	public static function deactivate( $network_wide = false ): void {
		if ( is_multisite() && $network_wide ) {
			$site_ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			);
			foreach ( $site_ids as $site_id ) {
				switch_to_blog( (int) $site_id );
				Plugin::clear_events();
				restore_current_blog();
			}
			return;
		}
		Plugin::clear_events();
	}
}
