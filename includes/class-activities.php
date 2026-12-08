<?php
/**
 * Activity timeline (audit trail).
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

defined( 'ABSPATH' ) || exit;

/**
 * Activities repository.
 */
class Activities {

	/**
	 * Record an activity. The acting user and UTC time are stored automatically.
	 *
	 * @param int                 $lead_id     Lead ID.
	 * @param string              $action      Machine action key.
	 * @param string              $description Human description.
	 * @param array<string,mixed> $meta        Extra data.
	 */
	public static function log( int $lead_id, string $action, string $description = '', array $meta = array() ): int {
		global $wpdb;
		if ( $lead_id <= 0 ) {
			return 0;
		}
		$wpdb->insert(
			Database::table( 'activities' ),
			array(
				'lead_id'     => $lead_id,
				'user_id'     => get_current_user_id(),
				'action'      => mb_substr( sanitize_key( $action ), 0, 50 ),
				'description' => mb_substr( sanitize_text_field( $description ), 0, 1000 ),
				'meta'        => $meta ? wp_json_encode( $meta ) : null,
				'created_at'  => Database::now(),
			),
			array( '%d', '%d', '%s', '%s', '%s', '%s' )
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * Activities for a lead, newest first.
	 *
	 * @param int $lead_id Lead ID.
	 * @param int $limit   Max rows.
	 * @return array<int,array<string,mixed>>
	 */
	public static function for_lead( int $lead_id, int $limit = 200 ): array {
		global $wpdb;
		$table = Database::table( 'activities' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE lead_id = %d ORDER BY created_at DESC, id DESC LIMIT %d", $lead_id, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $rows ?: array();
	}

	/**
	 * API-friendly representation.
	 *
	 * @param array<string,mixed> $row Row.
	 * @return array<string,mixed>
	 */
	public static function present( array $row ): array {
		$uid  = (int) $row['user_id'];
		$user = $uid ? get_userdata( $uid ) : false;
		return array(
			'id'          => (int) $row['id'],
			'action'      => (string) $row['action'],
			'description' => (string) $row['description'],
			'user'        => $user ? $user->display_name : ( $uid ? '#' . $uid : __( 'System / Website', 'wpdesigner-lead-manager' ) ),
			'created_at'  => Leads::format_date( $row['created_at'] ),
		);
	}
}
