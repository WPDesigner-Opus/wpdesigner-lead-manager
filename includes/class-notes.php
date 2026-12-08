<?php
/**
 * Internal notes (never shown to customers).
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Notes repository.
 */
class Notes {

	/**
	 * Add a note to a lead.
	 *
	 * @param int    $lead_id Lead ID.
	 * @param string $note    Note text (unslashed).
	 * @return int|WP_Error Note ID.
	 */
	public static function add( int $lead_id, string $note ) {
		global $wpdb;
		if ( ! Leads::exists( $lead_id ) ) {
			return new WP_Error( 'invalid_lead', __( 'Lead not found.', 'wpdesigner-lead-manager' ), array( 'status' => 404 ) );
		}
		$note = trim( mb_substr( sanitize_textarea_field( $note ), 0, 5000 ) );
		if ( '' === $note ) {
			return new WP_Error( 'empty_note', __( 'Note cannot be empty.', 'wpdesigner-lead-manager' ), array( 'status' => 400 ) );
		}
		$ok = $wpdb->insert(
			Database::table( 'notes' ),
			array(
				'lead_id'    => $lead_id,
				'user_id'    => get_current_user_id(),
				'note'       => $note,
				'created_at' => Database::now(),
			),
			array( '%d', '%d', '%s', '%s' )
		);
		if ( ! $ok ) {
			return new WP_Error( 'db_insert', __( 'The note could not be saved.', 'wpdesigner-lead-manager' ) );
		}
		$id = (int) $wpdb->insert_id;
		Activities::log( $lead_id, 'note_added', __( 'Internal note added.', 'wpdesigner-lead-manager' ), array( 'note_id' => $id ) );
		self::touch_lead( $lead_id );
		return $id;
	}

	/**
	 * Delete a note.
	 *
	 * @param int $note_id Note ID.
	 * @return true|WP_Error
	 */
	public static function delete( int $note_id ) {
		global $wpdb;
		$note = self::get( $note_id );
		if ( ! $note ) {
			return new WP_Error( 'not_found', __( 'Note not found.', 'wpdesigner-lead-manager' ), array( 'status' => 404 ) );
		}
		$wpdb->delete( Database::table( 'notes' ), array( 'id' => $note_id ), array( '%d' ) );
		Activities::log( (int) $note['lead_id'], 'note_deleted', __( 'Internal note deleted.', 'wpdesigner-lead-manager' ), array( 'note_id' => $note_id ) );
		return true;
	}

	/**
	 * Get a note.
	 *
	 * @param int $note_id Note ID.
	 * @return array<string,mixed>|null
	 */
	public static function get( int $note_id ): ?array {
		global $wpdb;
		$table = Database::table( 'notes' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $note_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ?: null;
	}

	/**
	 * Notes for a lead, newest first.
	 *
	 * @param int $lead_id Lead ID.
	 * @param int $limit   Max rows.
	 * @return array<int,array<string,mixed>>
	 */
	public static function for_lead( int $lead_id, int $limit = 200 ): array {
		global $wpdb;
		$table = Database::table( 'notes' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE lead_id = %d ORDER BY created_at DESC, id DESC LIMIT %d", $lead_id, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $rows ?: array();
	}

	/**
	 * API-friendly representation (raw text; consumers must escape).
	 *
	 * @param array<string,mixed> $row Row.
	 * @return array<string,mixed>
	 */
	public static function present( array $row ): array {
		$user = get_userdata( (int) $row['user_id'] );
		return array(
			'id'         => (int) $row['id'],
			'lead_id'    => (int) $row['lead_id'],
			'note'       => (string) $row['note'],
			'author'     => $user ? $user->display_name : __( 'System', 'wpdesigner-lead-manager' ),
			'created_at' => Leads::format_date( $row['created_at'] ),
		);
	}

	/**
	 * Bump a lead's updated_at timestamp.
	 *
	 * @param int $lead_id Lead ID.
	 */
	public static function touch_lead( int $lead_id ): void {
		global $wpdb;
		$wpdb->update( Database::table( 'leads' ), array( 'updated_at' => Database::now() ), array( 'id' => $lead_id ), array( '%s' ), array( '%d' ) );
	}
}
