<?php
/**
 * Follow-up scheduling and the due-reminder processor.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Follow-ups repository.
 */
class Followups {

	/**
	 * Follow-up statuses.
	 *
	 * @return array<string,string>
	 */
	public static function statuses(): array {
		return array(
			'pending'   => __( 'Pending', 'wpdesigner-lead-manager' ),
			'completed' => __( 'Completed', 'wpdesigner-lead-manager' ),
			'cancelled' => __( 'Cancelled', 'wpdesigner-lead-manager' ),
		);
	}

	/**
	 * Convert a site-local datetime (Y-m-d H:i or Y-m-dTH:i) to UTC MySQL.
	 *
	 * @param string $local Local datetime.
	 * @return string '' when invalid.
	 */
	public static function local_to_utc( string $local ): string {
		$local = str_replace( 'T', ' ', trim( $local ) );
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})(?::(\d{2}))?$/', $local, $m ) ) {
			return '';
		}
		if ( ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) || (int) $m[4] > 23 || (int) $m[5] > 59 ) {
			return '';
		}
		$dt = sprintf( '%s-%s-%s %s:%s:%s', $m[1], $m[2], $m[3], $m[4], $m[5], $m[6] ?? '00' );
		return get_gmt_from_date( $dt );
	}

	/**
	 * Schedule a follow-up.
	 *
	 * @param int    $lead_id     Lead ID.
	 * @param string $due_local   Due datetime in site timezone.
	 * @param string $description Reminder description.
	 * @param int    $assigned_to User ID (0 = current user).
	 * @return int|WP_Error
	 */
	public static function create( int $lead_id, string $due_local, string $description, int $assigned_to = 0 ) {
		global $wpdb;
		if ( ! Leads::exists( $lead_id ) ) {
			return new WP_Error( 'invalid_lead', __( 'Lead not found.', 'wpdesigner-lead-manager' ), array( 'status' => 404 ) );
		}
		$due = self::local_to_utc( $due_local );
		if ( '' === $due ) {
			return new WP_Error( 'invalid_date', __( 'Please choose a valid follow-up date and time.', 'wpdesigner-lead-manager' ), array( 'status' => 400 ) );
		}
		if ( 0 === $assigned_to ) {
			$assigned_to = get_current_user_id();
		}
		if ( ! Security::is_assignable_user( $assigned_to ) ) {
			return new WP_Error( 'invalid_user', __( 'The selected user cannot be assigned follow-ups.', 'wpdesigner-lead-manager' ), array( 'status' => 400 ) );
		}
		$description = mb_substr( sanitize_textarea_field( $description ), 0, 2000 );
		$now         = Database::now();
		$ok          = $wpdb->insert(
			Database::table( 'followups' ),
			array(
				'lead_id'     => $lead_id,
				'assigned_to' => $assigned_to,
				'due_at'      => $due,
				'description' => $description,
				'status'      => 'pending',
				'created_by'  => get_current_user_id(),
				'created_at'  => $now,
				'updated_at'  => $now,
			),
			array( '%d', '%d', '%s', '%s', '%s', '%d', '%s', '%s' )
		);
		if ( ! $ok ) {
			return new WP_Error( 'db_insert', __( 'The follow-up could not be saved.', 'wpdesigner-lead-manager' ) );
		}
		$id = (int) $wpdb->insert_id;
		Activities::log(
			$lead_id,
			'followup_scheduled',
			/* translators: %s: due date. */
			sprintf( __( 'Follow-up scheduled for %s.', 'wpdesigner-lead-manager' ), Leads::format_date( $due ) ),
			array( 'followup_id' => $id )
		);
		Notes::touch_lead( $lead_id );
		Stats::flush_cache();
		return $id;
	}

	/**
	 * Change a follow-up's status or reschedule it.
	 *
	 * @param int                 $id   Follow-up ID.
	 * @param array<string,mixed> $data status, due_at (local), description, assigned_to.
	 * @return true|WP_Error
	 */
	public static function update( int $id, array $data ) {
		global $wpdb;
		$f = self::get( $id );
		if ( ! $f ) {
			return new WP_Error( 'not_found', __( 'Follow-up not found.', 'wpdesigner-lead-manager' ), array( 'status' => 404 ) );
		}
		$changes = array();
		$now     = Database::now();

		if ( isset( $data['status'] ) ) {
			$status = sanitize_key( (string) $data['status'] );
			if ( ! array_key_exists( $status, self::statuses() ) ) {
				return new WP_Error( 'invalid_status', __( 'Invalid follow-up status.', 'wpdesigner-lead-manager' ), array( 'status' => 400 ) );
			}
			if ( $status !== $f['status'] ) {
				$changes['status'] = $status;
				if ( 'completed' === $status ) {
					$changes['completed_at'] = $now;
					$changes['completed_by'] = get_current_user_id();
				} elseif ( 'pending' === $status ) {
					$changes['completed_at'] = null;
					$changes['completed_by'] = 0;
				}
			}
		}
		if ( isset( $data['due_at'] ) && '' !== $data['due_at'] ) {
			$due = self::local_to_utc( (string) $data['due_at'] );
			if ( '' === $due ) {
				return new WP_Error( 'invalid_date', __( 'Please choose a valid follow-up date and time.', 'wpdesigner-lead-manager' ), array( 'status' => 400 ) );
			}
			if ( $due !== $f['due_at'] ) {
				$changes['due_at']           = $due;
				$changes['reminder_sent_at'] = null; // Re-arm the reminder for the new time.
			}
		}
		if ( isset( $data['description'] ) ) {
			$changes['description'] = mb_substr( sanitize_textarea_field( (string) $data['description'] ), 0, 2000 );
		}
		if ( isset( $data['assigned_to'] ) ) {
			$uid = absint( $data['assigned_to'] );
			if ( ! Security::is_assignable_user( $uid ) ) {
				return new WP_Error( 'invalid_user', __( 'The selected user cannot be assigned follow-ups.', 'wpdesigner-lead-manager' ), array( 'status' => 400 ) );
			}
			$changes['assigned_to'] = $uid;
		}
		if ( ! $changes ) {
			return true;
		}
		$changes['updated_at'] = $now;
		$formats               = array();
		foreach ( array_keys( $changes ) as $k ) {
			$formats[] = in_array( $k, array( 'completed_by', 'assigned_to' ), true ) ? '%d' : '%s';
		}
		$wpdb->update( Database::table( 'followups' ), $changes, array( 'id' => $id ), $formats, array( '%d' ) );

		$lead_id = (int) $f['lead_id'];
		if ( isset( $changes['status'] ) ) {
			$texts = array(
				'completed' => __( 'Follow-up marked as completed.', 'wpdesigner-lead-manager' ),
				'cancelled' => __( 'Follow-up cancelled.', 'wpdesigner-lead-manager' ),
				'pending'   => __( 'Follow-up reopened.', 'wpdesigner-lead-manager' ),
			);
			Activities::log( $lead_id, 'followup_' . $changes['status'], $texts[ $changes['status'] ], array( 'followup_id' => $id ) );
		}
		if ( isset( $changes['due_at'] ) ) {
			/* translators: %s: due date. */
			Activities::log( $lead_id, 'followup_rescheduled', sprintf( __( 'Follow-up rescheduled to %s.', 'wpdesigner-lead-manager' ), Leads::format_date( $changes['due_at'] ) ), array( 'followup_id' => $id ) );
		}
		Notes::touch_lead( $lead_id );
		Stats::flush_cache();
		return true;
	}

	/**
	 * Get a follow-up.
	 *
	 * @param int $id ID.
	 * @return array<string,mixed>|null
	 */
	public static function get( int $id ): ?array {
		global $wpdb;
		$table = Database::table( 'followups' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ?: null;
	}

	/**
	 * Query follow-ups joined with lead name/email.
	 *
	 * @param array<string,mixed> $args view (upcoming|overdue|completed|cancelled|pending|all), lead_id, assigned_to, page, per_page.
	 * @return array{items: array<int,array<string,mixed>>, total: int, pages: int}
	 */
	public static function query( array $args = array() ): array {
		global $wpdb;
		$f        = Database::table( 'followups' );
		$l        = Database::table( 'leads' );
		$view     = sanitize_key( (string) ( $args['view'] ?? 'upcoming' ) );
		$per_page = min( 200, max( 1, absint( $args['per_page'] ?? 20 ) ) );
		$page     = max( 1, absint( $args['page'] ?? 1 ) );
		$now      = Database::now();
		$where    = array( '1=1' );
		$params   = array();
		$order    = 'f.due_at ASC';

		switch ( $view ) {
			case 'overdue':
				$where[]  = "f.status = 'pending' AND f.due_at < %s";
				$params[] = $now;
				break;
			case 'completed':
			case 'cancelled':
				$where[]  = 'f.status = %s';
				$params[] = $view;
				$order    = 'f.updated_at DESC';
				break;
			case 'pending':
				$where[] = "f.status = 'pending'";
				break;
			case 'all':
				$order = 'f.due_at DESC';
				break;
			default:
				$where[]  = "f.status = 'pending' AND f.due_at >= %s";
				$params[] = $now;
		}
		if ( ! empty( $args['lead_id'] ) ) {
			$where[]  = 'f.lead_id = %d';
			$params[] = absint( $args['lead_id'] );
		}
		if ( isset( $args['assigned_to'] ) && '' !== $args['assigned_to'] && (int) $args['assigned_to'] > 0 ) {
			$where[]  = 'f.assigned_to = %d';
			$params[] = absint( $args['assigned_to'] );
		}
		$where_sql = 'WHERE ' . implode( ' AND ', $where );
		if ( $params ) {
			$where_sql = $wpdb->prepare( $where_sql, $params ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}
		$offset = ( $page - 1 ) * $per_page;

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- prepared above; ints cast.
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$f} f {$where_sql}" );
		$items = $wpdb->get_results(
			"SELECT f.*, l.name AS lead_name, l.email AS lead_email, l.status AS lead_status FROM {$f} f LEFT JOIN {$l} l ON l.id = f.lead_id {$where_sql} ORDER BY {$order}, f.id ASC LIMIT " . (int) $per_page . ' OFFSET ' . (int) $offset,
			ARRAY_A
		);
		// phpcs:enable

		return array(
			'items' => $items ?: array(),
			'total' => $total,
			'pages' => (int) max( 1, ceil( $total / $per_page ) ),
		);
	}

	/**
	 * Counts of pending upcoming / overdue follow-ups.
	 *
	 * @return array{upcoming:int, overdue:int}
	 */
	public static function counts(): array {
		global $wpdb;
		$f   = Database::table( 'followups' );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT SUM(due_at >= %s) AS upcoming, SUM(due_at < %s) AS overdue FROM {$f} WHERE status = 'pending'", Database::now(), Database::now() ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array(
			'upcoming' => (int) ( $row['upcoming'] ?? 0 ),
			'overdue'  => (int) ( $row['overdue'] ?? 0 ),
		);
	}

	/**
	 * API-friendly representation.
	 *
	 * @param array<string,mixed> $row Row.
	 * @return array<string,mixed>
	 */
	public static function present( array $row ): array {
		$user  = get_userdata( (int) $row['assigned_to'] );
		$is_od = 'pending' === $row['status'] && $row['due_at'] < Database::now();
		return array(
			'id'          => (int) $row['id'],
			'lead_id'     => (int) $row['lead_id'],
			'lead_name'   => (string) ( $row['lead_name'] ?? '' ),
			'due_at'      => Leads::format_date( $row['due_at'] ),
			'due_local'   => get_date_from_gmt( $row['due_at'], 'Y-m-d\TH:i' ),
			'description' => (string) $row['description'],
			'status'      => (string) $row['status'],
			'overdue'     => $is_od,
			'assigned_to' => (int) $row['assigned_to'],
			'assignee'    => $user ? $user->display_name : '—',
			'reminded'    => ! empty( $row['reminder_sent_at'] ),
		);
	}

	/**
	 * Cron: send reminder emails for follow-ups that are due (or within the
	 * configured lead time). Each follow-up is atomically "claimed" with a
	 * conditional UPDATE so concurrent cron runs can never send twice.
	 *
	 * @return int Number of reminders sent.
	 */
	public static function process_due_reminders(): int {
		global $wpdb;
		if ( ! Settings::get( 'reminder_notify', 1 ) ) {
			return 0;
		}
		$f       = Database::table( 'followups' );
		$minutes = (int) Settings::get( 'reminder_minutes', 30 );
		$limit   = gmdate( 'Y-m-d H:i:s', time() + $minutes * MINUTE_IN_SECONDS );
		$ids     = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$f} WHERE status = 'pending' AND reminder_sent_at IS NULL AND due_at <= %s ORDER BY due_at ASC LIMIT 50", $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sent    = 0;

		foreach ( (array) $ids as $id ) {
			$claimed = $wpdb->query( $wpdb->prepare( "UPDATE {$f} SET reminder_sent_at = %s WHERE id = %d AND reminder_sent_at IS NULL AND status = 'pending'", Database::now(), (int) $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( 1 !== (int) $claimed ) {
				continue; // Another process claimed it.
			}
			$followup = self::get( (int) $id );
			$lead     = $followup ? Leads::get( (int) $followup['lead_id'] ) : null;
			if ( ! $followup || ! $lead ) {
				continue;
			}
			if ( Notifications::send_followup_reminder( $followup, $lead ) ) {
				++$sent;
				Activities::log( (int) $lead['id'], 'reminder_sent', __( 'Follow-up reminder email sent.', 'wpdesigner-lead-manager' ), array( 'followup_id' => (int) $id ) );
			} else {
				Activities::log( (int) $lead['id'], 'reminder_failed', __( 'Follow-up reminder email could not be sent (see Help → Email troubleshooting).', 'wpdesigner-lead-manager' ), array( 'followup_id' => (int) $id ) );
			}
		}
		update_option( 'wdlm_last_reminder_run', time(), false );
		return $sent;
	}
}
