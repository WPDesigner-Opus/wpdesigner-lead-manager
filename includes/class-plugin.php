<?php
/**
 * Main plugin bootstrap.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

use WPDesigner\LeadManager\Admin\Admin;
use WPDesigner\LeadManager\Front\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Wires every component to WordPress hooks.
 */
final class Plugin {

	public const CRON_REMINDERS   = 'wdlm_process_reminders';
	public const CRON_MAINTENANCE = 'wdlm_daily_maintenance';
	public const CRON_SCHEDULE    = 'wdlm_five_minutes';

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private bool $booted = false;

	/**
	 * Get instance.
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register hooks.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		if ( version_compare( get_bloginfo( 'version' ), WDLM_MIN_WP, '<' ) ) {
			add_action( 'admin_notices', array( $this, 'wp_version_notice' ) );
			return;
		}

		// Safe, non-destructive schema upgrade when the code is newer than the DB.
		Database::maybe_upgrade();

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_filter( 'cron_schedules', array( __CLASS__, 'cron_schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval
		add_action( self::CRON_REMINDERS, array( Followups::class, 'process_due_reminders' ) );
		add_action( self::CRON_MAINTENANCE, array( Privacy::class, 'run_maintenance' ) );
		add_action( 'init', array( __CLASS__, 'ensure_events' ) );

		$settings = new Settings();
		add_action( 'admin_init', array( $settings, 'register' ) );
		add_action( 'rest_api_init', array( new Rest_Api(), 'register_routes' ) );

		Notifications::init();
		Privacy::init();
		( new Frontend() )->init();
		( new Block() )->init();

		if ( is_admin() ) {
			( new Admin() )->init();
			( new Csv_Export() )->init();
		}

		// Multisite: provision tables for sites created while network-active.
		add_action( 'wp_initialize_site', array( $this, 'on_new_site' ), 20 );
	}

	/**
	 * Load translations.
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain( 'wpdesigner-lead-manager', false, dirname( WDLM_BASENAME ) . '/languages' );
	}

	/**
	 * Notice for unsupported WordPress versions.
	 */
	public function wp_version_notice(): void {
		echo '<div class="notice notice-error"><p>' . esc_html(
			sprintf(
				/* translators: %s: minimum WordPress version. */
				__( 'WPDesigner Lead Manager requires WordPress %s or newer.', 'wpdesigner-lead-manager' ),
				WDLM_MIN_WP
			)
		) . '</p></div>';
	}

	/**
	 * Add a five-minute cron schedule for the due-reminder processor.
	 *
	 * @param array<string,array<string,mixed>> $schedules Schedules.
	 * @return array<string,array<string,mixed>>
	 */
	public static function cron_schedules( $schedules ) {
		if ( ! isset( $schedules[ self::CRON_SCHEDULE ] ) ) {
			$schedules[ self::CRON_SCHEDULE ] = array(
				'interval' => 5 * MINUTE_IN_SECONDS,
				'display'  => __( 'Every five minutes (Lead Manager)', 'wpdesigner-lead-manager' ),
			);
		}
		return $schedules;
	}

	/**
	 * Schedule recurring events (idempotent).
	 */
	public static function schedule_events(): void {
		add_filter( 'cron_schedules', array( __CLASS__, 'cron_schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval
		if ( ! wp_next_scheduled( self::CRON_REMINDERS ) ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, self::CRON_SCHEDULE, self::CRON_REMINDERS );
		}
		if ( ! wp_next_scheduled( self::CRON_MAINTENANCE ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_MAINTENANCE );
		}
	}

	/**
	 * Re-create events if they were lost (e.g. cron option reset).
	 */
	public static function ensure_events(): void {
		if ( wp_installing() ) {
			return;
		}
		self::schedule_events();
	}

	/**
	 * Remove scheduled events.
	 */
	public static function clear_events(): void {
		wp_clear_scheduled_hook( self::CRON_REMINDERS );
		wp_clear_scheduled_hook( self::CRON_MAINTENANCE );
	}

	/**
	 * Provision a new multisite site when the plugin is network-active.
	 *
	 * @param \WP_Site $site New site.
	 */
	public function on_new_site( $site ): void {
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( ! is_plugin_active_for_network( WDLM_BASENAME ) ) {
			return;
		}
		switch_to_blog( (int) $site->blog_id );
		Activator::activate_site();
		restore_current_blog();
	}
}
