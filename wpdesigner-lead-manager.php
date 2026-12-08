<?php
/**
 * Plugin Name:       WPDesigner Lead Manager
 * Plugin URI:        https://wpdesigner.in/
 * Description:       A lightweight CRM for WordPress: collect enquiries, manage leads, notes, follow-ups, activity history, reports and CSV export.
 * Version:           1.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.2
 * Author:            WPDesigner
 * Author URI:        https://wpdesigner.in/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wpdesigner-lead-manager
 * Domain Path:       /languages
 *
 * @package WPDesigner\LeadManager
 */

defined( 'ABSPATH' ) || exit;

define( 'WDLM_VERSION', '1.1.0' );
define( 'WDLM_DB_VERSION', '1.1.0' );
define( 'WDLM_MIN_PHP', '8.2' );
define( 'WDLM_MIN_WP', '6.4' );
define( 'WDLM_FILE', __FILE__ );
define( 'WDLM_PATH', plugin_dir_path( __FILE__ ) );
define( 'WDLM_URL', plugin_dir_url( __FILE__ ) );
define( 'WDLM_BASENAME', plugin_basename( __FILE__ ) );

/*
 * Bail out early (without fatal errors) on unsupported PHP versions.
 */
if ( version_compare( PHP_VERSION, WDLM_MIN_PHP, '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>';
			echo esc_html(
				sprintf(
					/* translators: 1: required PHP version, 2: current PHP version. */
					__( 'WPDesigner Lead Manager requires PHP %1$s or newer. Your server runs PHP %2$s. The plugin has not been loaded.', 'wpdesigner-lead-manager' ),
					WDLM_MIN_PHP,
					PHP_VERSION
				)
			);
			echo '</p></div>';
		}
	);
	return;
}

/*
 * Class map autoloader for the WPDesigner\LeadManager namespace.
 */
spl_autoload_register(
	static function ( $class ) {
		static $map = array(
			'Plugin'              => 'includes/class-plugin.php',
			'Activator'           => 'includes/class-activator.php',
			'Deactivator'         => 'includes/class-deactivator.php',
			'Database'            => 'includes/class-database.php',
			'Leads'               => 'includes/class-leads.php',
			'Notes'               => 'includes/class-notes.php',
			'Activities'          => 'includes/class-activities.php',
			'Followups'           => 'includes/class-followups.php',
			'Notifications'       => 'includes/class-notifications.php',
			'Security'            => 'includes/class-security.php',
			'Rest_Api'            => 'includes/class-rest-api.php',
			'Csv_Export'          => 'includes/class-csv-export.php',
			'Settings'            => 'includes/class-settings.php',
			'Form_Fields'         => 'includes/class-form-fields.php',
			'Form_Style'          => 'includes/class-form-style.php',
			'Block'               => 'includes/class-block.php',
			'Privacy'             => 'includes/class-privacy.php',
			'Stats'               => 'includes/class-stats.php',
			'Admin\\Admin'        => 'admin/class-admin.php',
			'Front\\Frontend'     => 'public/class-public.php',
			'Front\\Shortcode'    => 'public/class-shortcode.php',
			'Front\\Form_Handler' => 'public/class-form-handler.php',
		);
		$prefix     = 'WPDesigner\\LeadManager\\';
		if ( ! str_starts_with( $class, $prefix ) ) {
			return;
		}
		$relative = substr( $class, strlen( $prefix ) );
		if ( isset( $map[ $relative ] ) ) {
			require_once WDLM_PATH . $map[ $relative ];
		}
	}
);

register_activation_hook( __FILE__, array( 'WPDesigner\\LeadManager\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WPDesigner\\LeadManager\\Deactivator', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		\WPDesigner\LeadManager\Plugin::instance()->boot();
	}
);
