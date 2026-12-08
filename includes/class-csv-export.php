<?php
/**
 * CSV export of lead records.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

defined( 'ABSPATH' ) || exit;

/**
 * Handles admin-post.php?action=wdlm_export_csv.
 */
class Csv_Export {

	public const ACTION = 'wdlm_export_csv';

	/**
	 * Hooks.
	 */
	public function init(): void {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	/**
	 * Columns exported. IP hashes and submission hashes are never exported.
	 *
	 * @return array<string,string>
	 */
	public static function columns(): array {
		return array(
			'id'            => __( 'ID', 'wpdesigner-lead-manager' ),
			'name'          => __( 'Customer Name', 'wpdesigner-lead-manager' ),
			'email'         => __( 'Email', 'wpdesigner-lead-manager' ),
			'phone'         => __( 'Phone', 'wpdesigner-lead-manager' ),
			'business_name' => __( 'Business Name', 'wpdesigner-lead-manager' ),
			'service'       => __( 'Service', 'wpdesigner-lead-manager' ),
			'budget'        => __( 'Budget', 'wpdesigner-lead-manager' ),
			'description'   => __( 'Project Description', 'wpdesigner-lead-manager' ),
			'source'        => __( 'Source', 'wpdesigner-lead-manager' ),
			'status'        => __( 'Status', 'wpdesigner-lead-manager' ),
			'priority'      => __( 'Priority', 'wpdesigner-lead-manager' ),
			'assigned_to'   => __( 'Assigned To', 'wpdesigner-lead-manager' ),
			'consent'       => __( 'Consent', 'wpdesigner-lead-manager' ),
			'is_archived'   => __( 'Archived', 'wpdesigner-lead-manager' ),
			'created_at'    => __( 'Created', 'wpdesigner-lead-manager' ),
			'updated_at'    => __( 'Updated', 'wpdesigner-lead-manager' ),
		);
	}

	/**
	 * Request handler: verifies capability and nonce, then streams CSV.
	 */
	public function handle(): void {
		if ( ! current_user_can( Security::CAP_EXPORT ) ) {
			wp_die( esc_html__( 'You are not allowed to export leads.', 'wpdesigner-lead-manager' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ACTION, 'wdlm_export_nonce' );

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- verified above.
		$source = wp_unslash( $_REQUEST );
		// phpcs:enable
		$scope = isset( $source['scope'] ) ? sanitize_key( (string) $source['scope'] ) : 'filtered';
		$args  = array();

		switch ( $scope ) {
			case 'all':
				$args = array( 'view' => 'all' );
				break;
			case 'selected':
				$ids = isset( $source['ids'] ) ? (array) $source['ids'] : array();
				$ids = array_values( array_filter( array_map( 'absint', $ids ) ) );
				if ( ! $ids ) {
					wp_die(
						esc_html__( 'No leads were selected for export.', 'wpdesigner-lead-manager' ),
						'',
						array(
							'response'  => 400,
							'back_link' => true,
						)
					);
				}
				$args = array(
					'ids'  => $ids,
					'view' => 'all',
				);
				break;
			default: // filtered / date range.
				foreach ( array( 'search', 'status', 'priority', 'source', 'service', 'assigned_to', 'date_from', 'date_to', 'view' ) as $k ) {
					if ( isset( $source[ $k ] ) && '' !== $source[ $k ] ) {
						$args[ $k ] = is_scalar( $source[ $k ] ) ? (string) $source[ $k ] : '';
					}
				}
		}
		$include_notes = ! empty( $source['include_notes'] );

		$this->stream( $args, $include_notes );
		exit;
	}

	/**
	 * Write CSV rows to php://output in batches (never loads all rows at once).
	 *
	 * @param array<string,mixed> $args          Query args.
	 * @param bool                $include_notes Append internal notes column.
	 */
	public function stream( array $args, bool $include_notes = false ): void {
		global $wpdb;
		$a     = Leads::normalize_args( $args );
		$where = Leads::where_sql( $a );
		$table = Database::table( 'leads' );
		$cols  = self::columns();

		$filename = 'leads-' . wp_date( 'Y-m-d-His' ) . '.csv';
		if ( ! headers_sent() ) {
			nocache_headers();
			header( 'Content-Type: text/csv; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
			header( 'X-Content-Type-Options: nosniff' );
		}

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- UTF-8 BOM for Excel.
		$header      = array_values( $cols );
		$custom_defs = Form_Fields::custom_definitions();
		foreach ( $custom_defs as $def ) {
			$header[] = $def['label'];
		}
		$header[] = __( 'Other Details', 'wpdesigner-lead-manager' );
		if ( $include_notes ) {
			$header[] = __( 'Internal Notes', 'wpdesigner-lead-manager' );
		}
		fputcsv( $out, array_map( array( Security::class, 'csv_cell' ), $header ), ',', '"', '' );

		$select  = implode( ', ', array_keys( $cols ) ) . ', custom_fields';
		$batch   = 500;
		$last_id = 0;
		$users   = array();
		$count   = 0;
		do {
			// Keyset pagination on id keeps memory flat for large exports.
			$batch_where = $where . $wpdb->prepare( ' AND id > %d', $last_id );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- prepared fragments.
			$rows = $wpdb->get_results( "SELECT {$select} FROM {$table} {$batch_where} ORDER BY id ASC LIMIT {$batch}", ARRAY_A );
			foreach ( (array) $rows as $row ) {
				$last_id = (int) $row['id'];
				$uid     = (int) $row['assigned_to'];
				if ( $uid && ! isset( $users[ $uid ] ) ) {
					$u             = get_userdata( $uid );
					$users[ $uid ] = $u ? $u->display_name : '#' . $uid;
				}
				$row['source']      = Leads::label( 'source', (string) $row['source'] );
				$row['status']      = Leads::label( 'status', (string) $row['status'] );
				$row['priority']    = Leads::label( 'priority', (string) $row['priority'] );
				$row['assigned_to'] = $uid ? $users[ $uid ] : '';
				$row['consent']     = $row['consent'] ? 'Yes' : 'No';
				$row['is_archived'] = $row['is_archived'] ? 'Yes' : 'No';
				$row['created_at']  = Leads::format_date( $row['created_at'], 'Y-m-d H:i' );
				$row['updated_at']  = Leads::format_date( $row['updated_at'], 'Y-m-d H:i' );
				$custom             = Leads::custom_fields( $row );
				unset( $row['custom_fields'] );
				foreach ( array_keys( $custom_defs ) as $key ) {
					$row[ 'cf:' . $key ] = isset( $custom[ $key ] ) ? Form_Fields::display_value( $custom[ $key ] ) : '';
					unset( $custom[ $key ] );
				}
				$other = array();
				foreach ( $custom as $item ) {
					$other[] = $item['label'] . ': ' . Form_Fields::display_value( $item );
				}
				$row['cf:_other'] = implode( "\n", $other );
				if ( $include_notes ) {
					$notes        = Notes::for_lead( $last_id, 50 );
					$row['notes'] = implode( "\n---\n", wp_list_pluck( $notes, 'note' ) );
				}
				fputcsv( $out, array_map( array( Security::class, 'csv_cell' ), array_values( $row ) ), ',', '"', '' );
				++$count;
			}
			$fetched = is_array( $rows ) ? count( $rows ) : 0;
		} while ( $fetched === $batch );

		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		do_action( 'wdlm_leads_exported', $count, $a );
	}
}
