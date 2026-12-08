<?php
/**
 * Privacy: retention, IP-hash expiry and WordPress personal data tools.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

defined( 'ABSPATH' ) || exit;

/**
 * Privacy integrations.
 */
class Privacy {

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy_content' ) );
	}

	/**
	 * Daily cron: apply retention rules.
	 *
	 * @return array{ip_cleared:int, leads_deleted:int}
	 */
	public static function run_maintenance(): array {
		return array(
			'ip_cleared'    => self::purge_ip_hashes(),
			'leads_deleted' => self::apply_retention(),
		);
	}

	/**
	 * Remove IP hashes older than the configured number of days.
	 */
	public static function purge_ip_hashes(): int {
		global $wpdb;
		$days   = (int) Settings::get( 'ip_retention_days', 30 );
		$t      = Database::table( 'leads' );
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - max( 0, $days ) * DAY_IN_SECONDS );
		return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET ip_hash = NULL WHERE ip_hash IS NOT NULL AND created_at < %s", $cutoff ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Delete leads older than the retention period (when enabled).
	 * Processes at most 200 leads per run.
	 */
	public static function apply_retention(): int {
		global $wpdb;
		if ( ! Settings::get( 'retention_enabled', 0 ) ) {
			return 0;
		}
		$months = max( 1, (int) Settings::get( 'retention_months', 24 ) );
		$scope  = (string) Settings::get( 'retention_scope', 'closed' );
		$t      = Database::table( 'leads' );
		$cutoff = gmdate( 'Y-m-d H:i:s', strtotime( '-' . $months . ' months' ) );
		$extra  = match ( $scope ) {
			'all'      => '',
			'archived' => ' AND is_archived = 1',
			default    => " AND status IN ('converted','lost')",
		};
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t} WHERE created_at < %s{$extra} ORDER BY id ASC LIMIT 200", $cutoff ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$n   = 0;
		foreach ( (array) $ids as $id ) {
			if ( Leads::delete( (int) $id ) ) {
				++$n;
			}
		}
		if ( $n ) {
			update_option(
				'wdlm_last_retention',
				array(
					'time'    => time(),
					'deleted' => $n,
				),
				false
			);
		}
		return $n;
	}

	/**
	 * Register exporter.
	 *
	 * @param array<string,mixed> $exporters Exporters.
	 * @return array<string,mixed>
	 */
	public static function register_exporter( $exporters ) {
		$exporters['wpdesigner-lead-manager'] = array(
			'exporter_friendly_name' => __( 'WPDesigner Lead Manager enquiries', 'wpdesigner-lead-manager' ),
			'callback'               => array( __CLASS__, 'export_personal_data' ),
		);
		return $exporters;
	}

	/**
	 * Register eraser.
	 *
	 * @param array<string,mixed> $erasers Erasers.
	 * @return array<string,mixed>
	 */
	public static function register_eraser( $erasers ) {
		$erasers['wpdesigner-lead-manager'] = array(
			'eraser_friendly_name' => __( 'WPDesigner Lead Manager enquiries', 'wpdesigner-lead-manager' ),
			'callback'             => array( __CLASS__, 'erase_personal_data' ),
		);
		return $erasers;
	}

	/**
	 * Personal data exporter (internal notes are excluded).
	 *
	 * @param string $email Email.
	 * @param int    $page  Page.
	 * @return array<string,mixed>
	 */
	public static function export_personal_data( $email, $page = 1 ) {
		global $wpdb;
		$t      = Database::table( 'leads' );
		$page   = max( 1, (int) $page );
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE email = %s ORDER BY id ASC LIMIT 50 OFFSET %d", sanitize_email( $email ), ( $page - 1 ) * 50 ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$items  = array();
		$fields = array(
			'name'          => __( 'Name', 'wpdesigner-lead-manager' ),
			'email'         => __( 'Email', 'wpdesigner-lead-manager' ),
			'phone'         => __( 'Phone', 'wpdesigner-lead-manager' ),
			'business_name' => __( 'Business name', 'wpdesigner-lead-manager' ),
			'service'       => __( 'Service', 'wpdesigner-lead-manager' ),
			'budget'        => __( 'Budget', 'wpdesigner-lead-manager' ),
			'description'   => __( 'Project description', 'wpdesigner-lead-manager' ),
			'consent'       => __( 'Consent given', 'wpdesigner-lead-manager' ),
			'page_url'      => __( 'Submitted from', 'wpdesigner-lead-manager' ),
			'created_at'    => __( 'Submitted (UTC)', 'wpdesigner-lead-manager' ),
		);
		foreach ( (array) $rows as $row ) {
			$data = array();
			foreach ( $fields as $k => $label ) {
				$value  = 'consent' === $k ? ( $row[ $k ] ? __( 'Yes', 'wpdesigner-lead-manager' ) : __( 'No', 'wpdesigner-lead-manager' ) ) : (string) $row[ $k ];
				$data[] = array(
					'name'  => $label,
					'value' => $value,
				);
			}
			foreach ( Leads::custom_fields( $row ) as $item ) {
				$data[] = array(
					'name'  => $item['label'],
					'value' => Form_Fields::display_value( $item ),
				);
			}
			$items[] = array(
				'group_id'    => 'wdlm-enquiries',
				'group_label' => __( 'Enquiries', 'wpdesigner-lead-manager' ),
				'item_id'     => 'wdlm-lead-' . (int) $row['id'],
				'data'        => $data,
			);
		}
		return array(
			'data' => $items,
			'done' => count( (array) $rows ) < 50,
		);
	}

	/**
	 * Personal data eraser: permanently deletes matching leads.
	 *
	 * @param string $email Email.
	 * @param int    $page  Page.
	 * @return array<string,mixed>
	 */
	public static function erase_personal_data( $email, $page = 1 ) {
		global $wpdb;
		$t   = Database::table( 'leads' );
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t} WHERE email = %s LIMIT 50", sanitize_email( $email ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$n   = 0;
		foreach ( (array) $ids as $id ) {
			if ( Leads::delete( (int) $id ) ) {
				++$n;
			}
		}
		return array(
			'items_removed'  => $n > 0,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => count( (array) $ids ) < 50,
		);
	}

	/**
	 * Suggested privacy policy text.
	 */
	public static function privacy_policy_content(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content = '<p>' . esc_html__( 'When you submit an enquiry, we store the details you provide (name, email, phone, business name, service, budget and project description), the page you submitted from, the referring page and a one-way hashed version of your IP address used for spam prevention. We use this information only to respond to your enquiry and manage our business relationship with you. Hashed IP addresses are removed automatically after a limited period. You can request an export or deletion of your data at any time.', 'wpdesigner-lead-manager' ) . '</p>';
		wp_add_privacy_policy_content( 'WPDesigner Lead Manager', wp_kses_post( $content ) );
	}
}
