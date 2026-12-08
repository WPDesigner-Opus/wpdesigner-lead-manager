<?php
/**
 * Lead repository: validation, CRUD and querying.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * All SQL for the leads table lives here.
 */
class Leads {

	/**
	 * Columns that may be used for sorting (whitelist).
	 */
	private const SORTABLE = array( 'id', 'name', 'email', 'business_name', 'service', 'source', 'status', 'priority', 'created_at', 'updated_at' );

	/**
	 * Lead statuses.
	 *
	 * @return array<string,string>
	 */
	public static function statuses(): array {
		return array(
			'new'           => __( 'New', 'wpdesigner-lead-manager' ),
			'contacted'     => __( 'Contacted', 'wpdesigner-lead-manager' ),
			'qualified'     => __( 'Qualified', 'wpdesigner-lead-manager' ),
			'proposal_sent' => __( 'Proposal Sent', 'wpdesigner-lead-manager' ),
			'converted'     => __( 'Converted', 'wpdesigner-lead-manager' ),
			'lost'          => __( 'Lost', 'wpdesigner-lead-manager' ),
		);
	}

	/**
	 * Lead priorities.
	 *
	 * @return array<string,string>
	 */
	public static function priorities(): array {
		return array(
			'low'    => __( 'Low', 'wpdesigner-lead-manager' ),
			'medium' => __( 'Medium', 'wpdesigner-lead-manager' ),
			'high'   => __( 'High', 'wpdesigner-lead-manager' ),
			'urgent' => __( 'Urgent', 'wpdesigner-lead-manager' ),
		);
	}

	/**
	 * Lead sources.
	 *
	 * @return array<string,string>
	 */
	public static function sources(): array {
		return array(
			'website_form' => __( 'Website Form', 'wpdesigner-lead-manager' ),
			'manual'       => __( 'Manual Entry', 'wpdesigner-lead-manager' ),
			'phone'        => __( 'Phone Call', 'wpdesigner-lead-manager' ),
			'email'        => __( 'Email', 'wpdesigner-lead-manager' ),
			'referral'     => __( 'Referral', 'wpdesigner-lead-manager' ),
			'social'       => __( 'Social Media', 'wpdesigner-lead-manager' ),
			'whatsapp'     => __( 'WhatsApp', 'wpdesigner-lead-manager' ),
			'other'        => __( 'Other', 'wpdesigner-lead-manager' ),
		);
	}

	/**
	 * Human label helper.
	 *
	 * @param string $type status|priority|source.
	 * @param string $key  Key.
	 */
	public static function label( string $type, string $key ): string {
		$map = match ( $type ) {
			'status'   => self::statuses(),
			'priority' => self::priorities(),
			'source'   => self::sources(),
			default    => array(),
		};
		return $map[ $key ] ?? ucwords( str_replace( '_', ' ', $key ) );
	}

	/**
	 * Sanitize and validate lead data.
	 *
	 * @param array<string,mixed> $data    Raw (unslashed) data.
	 * @param bool                $partial True for updates: only validate provided keys.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function validate( array $data, bool $partial = false ) {
		$clean  = array();
		$errors = new WP_Error();

		$text_fields = array(
			'name'          => 191,
			'phone'         => 50,
			'business_name' => 191,
			'service'       => 191,
			'budget'        => 100,
		);
		foreach ( $text_fields as $field => $max ) {
			if ( array_key_exists( $field, $data ) ) {
				$clean[ $field ] = mb_substr( sanitize_text_field( (string) $data[ $field ] ), 0, $max );
			}
		}

		if ( isset( $clean['phone'] ) && '' !== $clean['phone'] && ! preg_match( '/^[0-9+\-().\s]{5,50}$/', $clean['phone'] ) ) {
			$errors->add( 'phone', __( 'Please enter a valid phone number.', 'wpdesigner-lead-manager' ) );
		}

		if ( array_key_exists( 'email', $data ) ) {
			$email = sanitize_email( (string) $data['email'] );
			if ( '' === $email || ! is_email( $email ) ) {
				$errors->add( 'email', __( 'Please enter a valid email address.', 'wpdesigner-lead-manager' ) );
			}
			$clean['email'] = mb_substr( $email, 0, 191 );
		}

		if ( array_key_exists( 'description', $data ) ) {
			$clean['description'] = mb_substr( sanitize_textarea_field( (string) $data['description'] ), 0, 10000 );
		}

		$enums = array(
			'status'   => self::statuses(),
			'priority' => self::priorities(),
			'source'   => self::sources(),
		);
		foreach ( $enums as $field => $allowed ) {
			if ( array_key_exists( $field, $data ) ) {
				$value = sanitize_key( (string) $data[ $field ] );
				if ( ! array_key_exists( $value, $allowed ) ) {
					/* translators: %s: field name. */
					$errors->add( $field, sprintf( __( 'Invalid %s.', 'wpdesigner-lead-manager' ), $field ) );
				} else {
					$clean[ $field ] = $value;
				}
			}
		}

		if ( array_key_exists( 'assigned_to', $data ) ) {
			$uid = absint( $data['assigned_to'] );
			if ( ! Security::is_assignable_user( $uid ) ) {
				$errors->add( 'assigned_to', __( 'The selected user cannot be assigned leads.', 'wpdesigner-lead-manager' ) );
			} else {
				$clean['assigned_to'] = $uid;
			}
		}

		if ( array_key_exists( 'consent', $data ) ) {
			$clean['consent'] = empty( $data['consent'] ) ? 0 : 1;
		}

		if ( array_key_exists( 'custom_fields', $data ) ) {
			$clean['custom_fields'] = self::encode_custom_fields( $data['custom_fields'] );
		}

		foreach ( array( 'page_url', 'referrer' ) as $url_field ) {
			if ( array_key_exists( $url_field, $data ) ) {
				$clean[ $url_field ] = mb_substr( esc_url_raw( (string) $data[ $url_field ], array( 'http', 'https' ) ), 0, 2048 );
			}
		}

		if ( ! $partial ) {
			if ( empty( $clean['name'] ) ) {
				$errors->add( 'name', __( 'Customer name is required.', 'wpdesigner-lead-manager' ) );
			}
			if ( ! array_key_exists( 'email', $clean ) ) {
				$errors->add( 'email', __( 'Please enter a valid email address.', 'wpdesigner-lead-manager' ) );
			}
		} elseif ( array_key_exists( 'name', $clean ) && '' === $clean['name'] ) {
			$errors->add( 'name', __( 'Customer name is required.', 'wpdesigner-lead-manager' ) );
		}

		return $errors->has_errors() ? $errors : $clean;
	}

	/**
	 * Create a lead.
	 *
	 * @param array<string,mixed> $data  Raw data (unslashed).
	 * @param array<string,mixed> $extra Trusted internal columns (ip_hash, submission_hash).
	 * @return int|WP_Error New lead ID.
	 */
	public static function create( array $data, array $extra = array() ) {
		global $wpdb;

		$clean = self::validate( $data );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}

		$now  = Database::now();
		$user = get_current_user_id();
		$row  = array_merge(
			array(
				'name'          => '',
				'email'         => '',
				'phone'         => '',
				'business_name' => '',
				'service'       => '',
				'budget'        => '',
				'description'   => '',
				'source'        => 'manual',
				'status'        => (string) Settings::get( 'default_status', 'new' ),
				'priority'      => 'medium',
				'assigned_to'   => 0,
				'consent'       => 0,
				'page_url'      => '',
				'referrer'      => '',
			),
			$clean,
			array(
				'created_by' => $user,
				'created_at' => $now,
				'updated_at' => $now,
			)
		);
		if ( ! array_key_exists( $row['status'], self::statuses() ) ) {
			$row['status'] = 'new';
		}
		if ( ! empty( $row['consent'] ) ) {
			$row['consent_at'] = $now;
		}
		foreach ( array( 'ip_hash', 'submission_hash' ) as $k ) {
			if ( isset( $extra[ $k ] ) && preg_match( '/^[a-f0-9]{64}$/', (string) $extra[ $k ] ) ) {
				$row[ $k ] = $extra[ $k ];
			}
		}

		$ok = $wpdb->insert( Database::table( 'leads' ), $row, self::formats( $row ) );
		if ( false === $ok ) {
			return new WP_Error( 'db_insert', __( 'The lead could not be saved. Please try again.', 'wpdesigner-lead-manager' ) );
		}
		$id = (int) $wpdb->insert_id;

		$source_label = self::label( 'source', $row['source'] );
		Activities::log(
			$id,
			'created',
			/* translators: %s: lead source. */
			sprintf( __( 'Lead created (source: %s).', 'wpdesigner-lead-manager' ), $source_label )
		);
		if ( $row['assigned_to'] > 0 ) {
			Activities::log( $id, 'assigned', self::assignment_text( (int) $row['assigned_to'] ) );
		}

		Stats::flush_cache();
		do_action( 'wdlm_lead_created', $id, $row );
		return $id;
	}

	/**
	 * Update a lead and record activity for each meaningful change.
	 *
	 * @param int                 $id   Lead ID.
	 * @param array<string,mixed> $data Raw data (unslashed).
	 * @return true|WP_Error
	 */
	public static function update( int $id, array $data ) {
		global $wpdb;

		$lead = self::get( $id );
		if ( ! $lead ) {
			return new WP_Error( 'not_found', __( 'Lead not found.', 'wpdesigner-lead-manager' ), array( 'status' => 404 ) );
		}

		// Only editable columns can be changed through this method.
		$editable = array( 'name', 'email', 'phone', 'business_name', 'service', 'budget', 'description', 'source', 'status', 'priority', 'assigned_to', 'consent' );
		$data     = array_intersect_key( $data, array_flip( $editable ) );

		$clean = self::validate( $data, true );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}

		$changes = array();
		foreach ( $clean as $key => $value ) {
			if ( (string) $lead[ $key ] !== (string) $value ) {
				$changes[ $key ] = $value;
			}
		}
		if ( empty( $changes ) ) {
			return true;
		}

		$now                   = Database::now();
		$changes['updated_at'] = $now;
		if ( isset( $changes['consent'] ) ) {
			$changes['consent_at'] = $changes['consent'] ? $now : null;
		}

		$ok = $wpdb->update( Database::table( 'leads' ), $changes, array( 'id' => $id ), self::formats( $changes ), array( '%d' ) );
		if ( false === $ok ) {
			return new WP_Error( 'db_update', __( 'The lead could not be updated.', 'wpdesigner-lead-manager' ) );
		}

		$detail_fields = array();
		foreach ( $changes as $key => $value ) {
			switch ( $key ) {
				case 'status':
					Activities::log(
						$id,
						'status_changed',
						/* translators: 1: old status, 2: new status. */
						sprintf( __( 'Status changed from %1$s to %2$s.', 'wpdesigner-lead-manager' ), self::label( 'status', $lead['status'] ), self::label( 'status', $value ) ),
						array(
							'from' => $lead['status'],
							'to'   => $value,
						)
					);
					break;
				case 'priority':
					Activities::log(
						$id,
						'priority_changed',
						/* translators: 1: old priority, 2: new priority. */
						sprintf( __( 'Priority changed from %1$s to %2$s.', 'wpdesigner-lead-manager' ), self::label( 'priority', $lead['priority'] ), self::label( 'priority', $value ) ),
						array(
							'from' => $lead['priority'],
							'to'   => $value,
						)
					);
					break;
				case 'assigned_to':
					Activities::log(
						$id,
						'assigned',
						self::assignment_text( (int) $value ),
						array(
							'from' => (int) $lead['assigned_to'],
							'to'   => (int) $value,
						)
					);
					break;
				case 'updated_at':
				case 'consent_at':
					break;
				default:
					$detail_fields[] = $key;
			}
		}
		if ( $detail_fields ) {
			Activities::log(
				$id,
				'updated',
				/* translators: %s: comma-separated field names. */
				sprintf( __( 'Lead details updated: %s.', 'wpdesigner-lead-manager' ), implode( ', ', $detail_fields ) ),
				array( 'fields' => $detail_fields )
			);
		}

		Stats::flush_cache();
		do_action( 'wdlm_lead_updated', $id, $changes, $lead );
		return true;
	}

	/**
	 * Archive or restore a lead.
	 *
	 * @param int  $id      Lead ID.
	 * @param bool $archive True to archive, false to restore.
	 * @return true|WP_Error
	 */
	public static function set_archived( int $id, bool $archive ) {
		global $wpdb;
		$lead = self::get( $id );
		if ( ! $lead ) {
			return new WP_Error( 'not_found', __( 'Lead not found.', 'wpdesigner-lead-manager' ), array( 'status' => 404 ) );
		}
		if ( (bool) $lead['is_archived'] === $archive ) {
			return true;
		}
		$now = Database::now();
		$wpdb->update(
			Database::table( 'leads' ),
			array(
				'is_archived' => $archive ? 1 : 0,
				'archived_at' => $archive ? $now : null,
				'updated_at'  => $now,
			),
			array( 'id' => $id ),
			array( '%d', '%s', '%s' ),
			array( '%d' )
		);
		Activities::log( $id, $archive ? 'archived' : 'restored', $archive ? __( 'Lead archived.', 'wpdesigner-lead-manager' ) : __( 'Lead restored from archive.', 'wpdesigner-lead-manager' ) );
		Stats::flush_cache();
		return true;
	}

	/**
	 * Permanently delete a lead and its notes, activities and follow-ups.
	 *
	 * @param int $id Lead ID.
	 */
	public static function delete( int $id ): bool {
		global $wpdb;
		if ( ! self::exists( $id ) ) {
			return false;
		}
		do_action( 'wdlm_before_lead_delete', $id );
		$wpdb->delete( Database::table( 'notes' ), array( 'lead_id' => $id ), array( '%d' ) );
		$wpdb->delete( Database::table( 'activities' ), array( 'lead_id' => $id ), array( '%d' ) );
		$wpdb->delete( Database::table( 'followups' ), array( 'lead_id' => $id ), array( '%d' ) );
		$deleted = (bool) $wpdb->delete( Database::table( 'leads' ), array( 'id' => $id ), array( '%d' ) );
		Stats::flush_cache();
		return $deleted;
	}

	/**
	 * Fetch a single lead.
	 *
	 * @param int $id Lead ID.
	 * @return array<string,mixed>|null
	 */
	public static function get( int $id ): ?array {
		global $wpdb;
		if ( $id <= 0 ) {
			return null;
		}
		$table = Database::table( 'leads' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ?: null;
	}

	/**
	 * Whether a lead exists (relationship validation).
	 *
	 * @param int $id Lead ID.
	 */
	public static function exists( int $id ): bool {
		global $wpdb;
		if ( $id <= 0 ) {
			return false;
		}
		$table = Database::table( 'leads' );
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Normalise query arguments from any request source.
	 *
	 * @param array<string,mixed> $args Raw args.
	 * @return array<string,mixed>
	 */
	public static function normalize_args( array $args ): array {
		$per_page = isset( $args['per_page'] ) ? absint( $args['per_page'] ) : (int) Settings::get( 'leads_per_page', 20 );
		$ids      = array();
		if ( ! empty( $args['ids'] ) ) {
			$raw = is_array( $args['ids'] ) ? $args['ids'] : explode( ',', (string) $args['ids'] );
			$ids = array_values( array_filter( array_map( 'absint', $raw ) ) );
		}
		$status   = isset( $args['status'] ) ? sanitize_key( (string) $args['status'] ) : '';
		$priority = isset( $args['priority'] ) ? sanitize_key( (string) $args['priority'] ) : '';
		$source   = isset( $args['source'] ) ? sanitize_key( (string) $args['source'] ) : '';
		$view     = isset( $args['view'] ) ? sanitize_key( (string) $args['view'] ) : 'active';
		$orderby  = isset( $args['orderby'] ) ? sanitize_key( (string) $args['orderby'] ) : 'created_at';

		return array(
			'search'      => isset( $args['search'] ) ? mb_substr( sanitize_text_field( (string) $args['search'] ), 0, 100 ) : '',
			'status'      => array_key_exists( $status, self::statuses() ) ? $status : '',
			'priority'    => array_key_exists( $priority, self::priorities() ) ? $priority : '',
			'source'      => array_key_exists( $source, self::sources() ) ? $source : '',
			'service'     => isset( $args['service'] ) ? mb_substr( sanitize_text_field( (string) $args['service'] ), 0, 191 ) : '',
			'assigned_to' => ( isset( $args['assigned_to'] ) && '' !== $args['assigned_to'] ) ? (int) $args['assigned_to'] : -1,
			'date_from'   => Security::date( $args['date_from'] ?? '' ),
			'date_to'     => Security::date( $args['date_to'] ?? '' ),
			'view'        => in_array( $view, array( 'active', 'archived', 'all' ), true ) ? $view : 'active',
			'ids'         => $ids,
			'orderby'     => in_array( $orderby, self::SORTABLE, true ) ? $orderby : 'created_at',
			'order'       => Security::order( $args['order'] ?? 'desc' ),
			'page'        => max( 1, absint( $args['page'] ?? 1 ) ),
			'per_page'    => min( 200, max( 1, $per_page ) ),
		);
	}

	/**
	 * Build a prepared WHERE clause from normalised args.
	 *
	 * @param array<string,mixed> $a Normalised args.
	 * @return string SQL fragment beginning with "WHERE".
	 */
	public static function where_sql( array $a ): string {
		global $wpdb;
		$where  = array( '1=1' );
		$params = array();

		if ( 'active' === $a['view'] ) {
			$where[] = 'is_archived = 0';
		} elseif ( 'archived' === $a['view'] ) {
			$where[] = 'is_archived = 1';
		}
		foreach ( array( 'status', 'priority', 'source', 'service' ) as $col ) {
			if ( '' !== $a[ $col ] ) {
				$where[]  = "{$col} = %s";
				$params[] = $a[ $col ];
			}
		}
		if ( $a['assigned_to'] >= 0 ) {
			$where[]  = 'assigned_to = %d';
			$params[] = $a['assigned_to'];
		}
		if ( $a['date_from'] ) {
			$where[]  = 'created_at >= %s';
			$params[] = get_gmt_from_date( $a['date_from'] . ' 00:00:00' );
		}
		if ( $a['date_to'] ) {
			$where[]  = 'created_at <= %s';
			$params[] = get_gmt_from_date( $a['date_to'] . ' 23:59:59' );
		}
		if ( $a['ids'] ) {
			$where[] = 'id IN (' . implode( ',', array_fill( 0, count( $a['ids'] ), '%d' ) ) . ')';
			$params  = array_merge( $params, $a['ids'] );
		}
		if ( '' !== $a['search'] ) {
			$like      = '%' . $wpdb->esc_like( $a['search'] ) . '%';
			$clause    = '(name LIKE %s OR email LIKE %s OR phone LIKE %s OR business_name LIKE %s OR service LIKE %s';
			$params    = array_merge( $params, array( $like, $like, $like, $like, $like ) );
			$search_id = ltrim( $a['search'], '#' );
			if ( ctype_digit( $search_id ) ) {
				$clause  .= ' OR id = %d';
				$params[] = (int) $search_id;
			}
			$where[] = $clause . ')';
		}

		$sql = 'WHERE ' . implode( ' AND ', $where );
		return $params ? $wpdb->prepare( $sql, $params ) : $sql; // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Paginated, filtered, sorted lead query.
	 *
	 * @param array<string,mixed> $args Raw or normalised args.
	 * @return array{items: array<int,array<string,mixed>>, total: int, pages: int, args: array<string,mixed>}
	 */
	public static function query( array $args = array() ): array {
		global $wpdb;
		$a      = self::normalize_args( $args );
		$table  = Database::table( 'leads' );
		$where  = self::where_sql( $a );
		$order  = $a['orderby'] . ' ' . $a['order'] . ( 'id' !== $a['orderby'] ? ', id ' . $a['order'] : '' );
		$offset = ( $a['page'] - 1 ) * $a['per_page'];

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- $where is prepared, $order is whitelisted, limits are cast to int.
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} {$where}" );
		$items = $wpdb->get_results(
			"SELECT id, name, email, phone, business_name, service, budget, source, status, priority, assigned_to, consent, is_archived, created_at, updated_at FROM {$table} {$where} ORDER BY {$order} LIMIT " . (int) $a['per_page'] . ' OFFSET ' . (int) $offset,
			ARRAY_A
		);
		// phpcs:enable

		return array(
			'items' => $items ?: array(),
			'total' => $total,
			'pages' => (int) max( 1, ceil( $total / $a['per_page'] ) ),
			'args'  => $a,
		);
	}

	/**
	 * Distinct services present in the leads table (for filters).
	 *
	 * @return string[]
	 */
	public static function distinct_services(): array {
		global $wpdb;
		$table = Database::table( 'leads' );
		$rows  = $wpdb->get_col( "SELECT DISTINCT service FROM {$table} WHERE service <> '' ORDER BY service ASC LIMIT 200" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_values( array_unique( array_merge( Settings::lines( 'services' ), $rows ?: array() ) ) );
	}

	/**
	 * Recent lead by submission hash within a time window (duplicate detection).
	 *
	 * @param string $hash    Submission hash.
	 * @param int    $seconds Window.
	 */
	public static function find_recent_duplicate( string $hash, int $seconds ): int {
		global $wpdb;
		if ( $seconds <= 0 ) {
			return 0;
		}
		$table = Database::table( 'leads' );
		$since = gmdate( 'Y-m-d H:i:s', time() - $seconds );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE submission_hash = %s AND created_at >= %s ORDER BY id DESC LIMIT 1", $hash, $since ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Activity text for an assignment.
	 *
	 * @param int $user_id User ID.
	 */
	private static function assignment_text( int $user_id ): string {
		if ( 0 === $user_id ) {
			return __( 'Lead unassigned.', 'wpdesigner-lead-manager' );
		}
		$user = get_userdata( $user_id );
		/* translators: %s: user display name. */
		return sprintf( __( 'Lead assigned to %s.', 'wpdesigner-lead-manager' ), $user ? $user->display_name : '#' . $user_id );
	}

	/**
	 * Sanitize custom field values ({key: {label, type, value}}) into JSON.
	 *
	 * @param mixed $items Items.
	 */
	public static function encode_custom_fields( $items ): string {
		if ( ! is_array( $items ) ) {
			return '';
		}
		$out = array();
		foreach ( $items as $key => $item ) {
			$key = is_string( $key ) ? $key : '';
			if ( ! Form_Fields::is_custom_key( $key ) || ! is_array( $item ) ) {
				continue;
			}
			$type        = sanitize_key( (string) ( $item['type'] ?? 'text' ) );
			$value       = (string) ( $item['value'] ?? '' );
			$out[ $key ] = array(
				'label' => mb_substr( sanitize_text_field( (string) ( $item['label'] ?? $key ) ), 0, 120 ),
				'type'  => isset( Form_Fields::custom_types()[ $type ] ) ? $type : 'text',
				'value' => 'textarea' === $type ? mb_substr( sanitize_textarea_field( $value ), 0, 5000 ) : mb_substr( sanitize_text_field( $value ), 0, 2048 ),
			);
			if ( count( $out ) >= 50 ) {
				break;
			}
		}
		return $out ? (string) wp_json_encode( $out, JSON_UNESCAPED_UNICODE ) : '';
	}

	/**
	 * Decoded custom fields of a lead row.
	 *
	 * @param array<string,mixed>|null $lead Lead row.
	 * @return array<string,array{label:string,type:string,value:string}>
	 */
	public static function custom_fields( ?array $lead ): array {
		$raw = $lead['custom_fields'] ?? '';
		if ( ! is_string( $raw ) || '' === $raw ) {
			return array();
		}
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			return array();
		}
		$out = array();
		foreach ( $data as $key => $item ) {
			if ( is_array( $item ) && isset( $item['value'] ) ) {
				$out[ (string) $key ] = array(
					'label' => (string) ( $item['label'] ?? $key ),
					'type'  => (string) ( $item['type'] ?? 'text' ),
					'value' => (string) $item['value'],
				);
			}
		}
		return $out;
	}

	/**
	 * $wpdb format array for a row.
	 *
	 * @param array<string,mixed> $row Row.
	 * @return string[]
	 */
	private static function formats( array $row ): array {
		$ints = array( 'assigned_to', 'consent', 'is_archived', 'created_by' );
		$out  = array();
		foreach ( array_keys( $row ) as $k ) {
			$out[] = in_array( $k, $ints, true ) ? '%d' : '%s';
		}
		return $out;
	}

	/**
	 * Format a stored UTC datetime for display in the configured timezone.
	 *
	 * @param string|null $utc    UTC MySQL datetime.
	 * @param string      $format Optional PHP date format.
	 */
	public static function format_date( ?string $utc, string $format = '' ): string {
		if ( empty( $utc ) || str_starts_with( $utc, '0000' ) ) {
			return '—';
		}
		$format = $format ?: get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$ts     = strtotime( $utc . ' UTC' );
		if ( false === $ts ) {
			return '—';
		}
		if ( 'utc' === Settings::get( 'timezone_display', 'site' ) ) {
			return wp_date( $format, $ts, new \DateTimeZone( 'UTC' ) ) . ' UTC';
		}
		return (string) wp_date( $format, $ts );
	}
}
