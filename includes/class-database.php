<?php
/**
 * Database schema, versioning and safe upgrades.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

defined( 'ABSPATH' ) || exit;

/**
 * Owns the four custom tables and the schema version.
 */
class Database {

	public const VERSION_OPTION = 'wdlm_db_version';

	/**
	 * Fully-qualified table name for a logical table.
	 *
	 * @param string $table leads|notes|activities|followups.
	 * @throws \InvalidArgumentException When the table name is not one of the plugin's tables.
	 */
	public static function table( string $table ): string {
		global $wpdb;
		$allowed = array( 'leads', 'notes', 'activities', 'followups' );
		if ( ! in_array( $table, $allowed, true ) ) {
			throw new \InvalidArgumentException( 'Unknown table.' );
		}
		return $wpdb->prefix . 'wdlm_' . $table;
	}

	/**
	 * CREATE TABLE statements in the exact format dbDelta() expects.
	 *
	 * @return string[]
	 */
	public static function schema(): array {
		global $wpdb;
		$collate    = $wpdb->get_charset_collate();
		$leads      = self::table( 'leads' );
		$notes      = self::table( 'notes' );
		$activities = self::table( 'activities' );
		$followups  = self::table( 'followups' );

		return array(
			"CREATE TABLE {$leads} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(191) NOT NULL DEFAULT '',
  email varchar(191) NOT NULL DEFAULT '',
  phone varchar(50) NOT NULL DEFAULT '',
  business_name varchar(191) NOT NULL DEFAULT '',
  service varchar(191) NOT NULL DEFAULT '',
  budget varchar(100) NOT NULL DEFAULT '',
  description longtext NULL,
  custom_fields longtext NULL,
  source varchar(50) NOT NULL DEFAULT 'website_form',
  status varchar(30) NOT NULL DEFAULT 'new',
  priority varchar(20) NOT NULL DEFAULT 'medium',
  assigned_to bigint(20) unsigned NOT NULL DEFAULT 0,
  consent tinyint(1) unsigned NOT NULL DEFAULT 0,
  consent_at datetime NULL DEFAULT NULL,
  page_url varchar(2048) NOT NULL DEFAULT '',
  referrer varchar(2048) NOT NULL DEFAULT '',
  ip_hash char(64) NULL DEFAULT NULL,
  submission_hash char(64) NULL DEFAULT NULL,
  is_archived tinyint(1) unsigned NOT NULL DEFAULT 0,
  archived_at datetime NULL DEFAULT NULL,
  created_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  KEY status (status),
  KEY priority (priority),
  KEY assigned_to (assigned_to),
  KEY source (source),
  KEY service (service),
  KEY email (email),
  KEY created_at (created_at),
  KEY archived_created (is_archived,created_at),
  KEY submission_hash (submission_hash),
  KEY ip_hash (ip_hash)
) {$collate};",
			"CREATE TABLE {$notes} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  lead_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  note longtext NOT NULL,
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  KEY lead_id (lead_id)
) {$collate};",
			"CREATE TABLE {$activities} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  lead_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  action varchar(50) NOT NULL DEFAULT '',
  description text NULL,
  meta longtext NULL,
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  KEY lead_created (lead_id,created_at),
  KEY action (action)
) {$collate};",
			"CREATE TABLE {$followups} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  lead_id bigint(20) unsigned NOT NULL,
  assigned_to bigint(20) unsigned NOT NULL DEFAULT 0,
  due_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  description text NULL,
  status varchar(20) NOT NULL DEFAULT 'pending',
  reminder_sent_at datetime NULL DEFAULT NULL,
  completed_at datetime NULL DEFAULT NULL,
  completed_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY  (id),
  KEY lead_id (lead_id),
  KEY status_due (status,due_at),
  KEY assigned_to (assigned_to),
  KEY reminder (status,reminder_sent_at,due_at)
) {$collate};",
		);
	}

	/**
	 * Create or upgrade tables. dbDelta() only adds/alters; it never drops
	 * tables or columns, so existing lead records are preserved.
	 */
	public static function install(): void {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$previous = get_option( self::VERSION_OPTION, '' );

		foreach ( self::schema() as $sql ) {
			dbDelta( $sql );
		}

		self::run_migrations( (string) $previous );
		update_option( self::VERSION_OPTION, WDLM_DB_VERSION, true );
	}

	/**
	 * Version-specific data migrations that dbDelta cannot express.
	 * Each migration must be idempotent and non-destructive.
	 *
	 * @param string $from Previously installed schema version ('' = fresh install).
	 */
	private static function run_migrations( string $from ): void {
		$migrations = array(
			// Register future migrations here, keyed by the version that introduces them.
			'1.1.0' => array( self::class, 'migrate_110_keep_v1_defaults' ),
		);
		foreach ( $migrations as $version => $callback ) {
			if ( '' !== $from && version_compare( $from, $version, '<' ) && is_callable( $callback ) ) {
				call_user_func( $callback );
			}
		}
	}

	/**
	 * Version 1.1.0 replaced some site-specific defaults with generic ones and
	 * added new appearance settings. Sites upgrading from v1.0 keep exactly
	 * the values (and look) they had: any v1.0 default the site never saved
	 * is written to the option. Existing saved values are never changed.
	 */
	public static function migrate_110_keep_v1_defaults(): void {
		$saved   = get_option( Settings::OPTION, array() );
		$saved   = is_array( $saved ) ? $saved : array();
		$v1      = array(
			'business_name'   => 'WPDesigner',
			'contact_details' => "WPDesigner\nhttps://wpdesigner.in/",
			'services'        => "Website Design\nWordPress Development\nE-commerce Website\nWebsite Redesign\nSEO Services\nWebsite Maintenance\nOther",
			'budgets'         => "Under ₹25,000\n₹25,000 – ₹50,000\n₹50,000 – ₹1,00,000\nAbove ₹1,00,000\nNot sure yet",
			'admin_template'  => "<p>You have received a new enquiry.</p>\n<p><strong>Name:</strong> {customer_name}<br>\n<strong>Email:</strong> {customer_email}<br>\n<strong>Phone:</strong> {customer_phone}<br>\n<strong>Business:</strong> {business}<br>\n<strong>Service:</strong> {service}<br>\n<strong>Budget:</strong> {budget}</p>\n<p><strong>Project description:</strong><br>{description}</p>\n<p><a href=\"{admin_link}\">View this lead in the dashboard</a></p>",
		);
		$changed = false;
		foreach ( $v1 as $key => $value ) {
			if ( ! array_key_exists( $key, $saved ) ) {
				$saved[ $key ] = $value;
				$changed       = true;
			}
		}
		// v1.0 derived input/button corners from the form radius (x0.6).
		$radius = isset( $saved['border_radius'] ) ? (int) $saved['border_radius'] : 10;
		foreach ( array( 'input_radius', 'button_radius' ) as $key ) {
			if ( ! array_key_exists( $key, $saved ) ) {
				$saved[ $key ] = (int) round( $radius * 0.6 );
				$changed       = true;
			}
		}
		// v1.0 brightened the button on hover; keep the custom button color's family.
		if ( ! array_key_exists( 'button_hover', $saved ) && ! empty( $saved['button_color'] ) && '#2563eb' !== strtolower( (string) $saved['button_color'] ) ) {
			$saved['button_hover']      = (string) $saved['button_color'];
			$saved['button_hover_text'] = (string) ( $saved['button_text_color'] ?? '#ffffff' );
			$changed                    = true;
		}
		if ( $changed ) {
			// Trusted internal write: values are the plugin's own defaults or
			// already-sanitized saved values. The Settings API callback would
			// otherwise reject it when no administrator is logged in (WP-CLI, cron).
			Settings::$trusted_write = true;
			update_option( Settings::OPTION, $saved );
			Settings::$trusted_write = false;
		}
	}

	/**
	 * Run install() when the stored schema version is older than the code.
	 */
	public static function maybe_upgrade(): void {
		$installed = get_option( self::VERSION_OPTION, '' );
		if ( '' === $installed || version_compare( (string) $installed, WDLM_DB_VERSION, '<' ) ) {
			self::install();
			Security::add_capabilities();
		}
	}

	/**
	 * Whether all plugin tables exist (used by tests and the Help screen).
	 *
	 * @return array<string,bool>
	 */
	public static function tables_status(): array {
		global $wpdb;
		$out = array();
		foreach ( array( 'leads', 'notes', 'activities', 'followups' ) as $t ) {
			$name      = self::table( $t );
			$out[ $t ] = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $name ) ) ) === $name );
		}
		return $out;
	}

	/**
	 * Drop all plugin tables. Only called from uninstall.php when the
	 * administrator explicitly opted in to data removal.
	 */
	public static function drop_tables(): void {
		global $wpdb;
		foreach ( array( 'followups', 'activities', 'notes', 'leads' ) as $t ) {
			$name = self::table( $t );
			$wpdb->query( "DROP TABLE IF EXISTS `{$name}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is internal.
		}
	}

	/**
	 * Current UTC time in MySQL format.
	 */
	public static function now(): string {
		return gmdate( 'Y-m-d H:i:s' );
	}
}
