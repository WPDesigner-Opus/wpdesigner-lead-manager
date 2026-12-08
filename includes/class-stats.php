<?php
/**
 * SQL-aggregated statistics for the dashboard and reports.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

defined( 'ABSPATH' ) || exit;

/**
 * Every figure comes from aggregate SQL on the leads table. Results are cached
 * briefly in transients and invalidated whenever lead data changes.
 */
class Stats {

	private const CACHE_VERSION_OPTION = 'wdlm_cache_version';
	private const CACHE_TTL            = 10 * MINUTE_IN_SECONDS;

	/**
	 * Invalidate cached statistics.
	 */
	public static function flush_cache(): void {
		update_option( self::CACHE_VERSION_OPTION, (string) microtime( true ), true );
	}

	/**
	 * Cache wrapper.
	 *
	 * @param string   $key      Key.
	 * @param callable $callback Producer.
	 * @return mixed
	 */
	private static function remember( string $key, callable $callback ) {
		$version = (string) get_option( self::CACHE_VERSION_OPTION, '1' );
		$tkey    = 'wdlm_s_' . md5( $key . '|' . $version . '|' . get_locale() );
		$cached  = get_transient( $tkey );
		if ( false !== $cached ) {
			return $cached;
		}
		$value = $callback();
		set_transient( $tkey, $value, self::CACHE_TTL );
		return $value;
	}

	/**
	 * Available preset ranges.
	 *
	 * @return array<string,string>
	 */
	public static function ranges(): array {
		return array(
			'7d'     => __( 'Last 7 days', 'wpdesigner-lead-manager' ),
			'30d'    => __( 'Last 30 days', 'wpdesigner-lead-manager' ),
			'90d'    => __( 'Last 90 days', 'wpdesigner-lead-manager' ),
			'12m'    => __( 'Last 12 months', 'wpdesigner-lead-manager' ),
			'custom' => __( 'Custom range', 'wpdesigner-lead-manager' ),
		);
	}

	/**
	 * Resolve a range to UTC bounds and a grouping unit.
	 *
	 * @param string $range Preset key.
	 * @param string $from  Custom start (Y-m-d, site tz).
	 * @param string $to    Custom end (Y-m-d, site tz).
	 * @return array{key:string, from:string, to:string, from_local:string, to_local:string, unit:string}
	 */
	public static function resolve_range( string $range, string $from = '', string $to = '' ): array {
		$tz    = wp_timezone();
		$today = new \DateTimeImmutable( 'now', $tz );
		$range = array_key_exists( $range, self::ranges() ) ? $range : '30d';
		$from  = Security::date( $from );
		$to    = Security::date( $to );

		if ( 'custom' === $range && $from && $to ) {
			if ( $from > $to ) {
				[ $from, $to ] = array( $to, $from );
			}
			$start = new \DateTimeImmutable( $from . ' 00:00:00', $tz );
			$end   = new \DateTimeImmutable( $to . ' 23:59:59', $tz );
		} else {
			if ( 'custom' === $range ) {
				$range = '30d';
			}
			$end   = $today->setTime( 23, 59, 59 );
			$start = match ( $range ) {
				'7d'  => $today->modify( '-6 days' )->setTime( 0, 0, 0 ),
				'90d' => $today->modify( '-89 days' )->setTime( 0, 0, 0 ),
				'12m' => $today->modify( 'first day of this month' )->modify( '-11 months' )->setTime( 0, 0, 0 ),
				default => $today->modify( '-29 days' )->setTime( 0, 0, 0 ),
			};
		}
		$days = (int) $start->diff( $end )->days + 1;
		$utc  = new \DateTimeZone( 'UTC' );
		return array(
			'key'        => $range,
			'from'       => $start->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
			'to'         => $end->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
			'from_local' => $start->format( 'Y-m-d' ),
			'to_local'   => $end->format( 'Y-m-d' ),
			'unit'       => $days > 92 ? 'month' : 'day',
		);
	}

	/**
	 * Headline counts (single aggregate query per window).
	 *
	 * @param array<string,string> $r Resolved range.
	 * @return array<string,int|float>
	 */
	public static function summary( array $r ): array {
		return self::remember(
			'summary|' . $r['from'] . '|' . $r['to'],
			static function () use ( $r ) {
				global $wpdb;
				$t   = Database::table( 'leads' );
				$tz  = wp_timezone();
				$now = new \DateTimeImmutable( 'now', $tz );
				$utc = new \DateTimeZone( 'UTC' );

				$month_start = $now->modify( 'first day of this month' )->setTime( 0, 0, 0 )->setTimezone( $utc )->format( 'Y-m-d H:i:s' );
				$d30         = $now->modify( '-29 days' )->setTime( 0, 0, 0 )->setTimezone( $utc )->format( 'Y-m-d H:i:s' );
				$m12         = $now->modify( 'first day of this month' )->modify( '-11 months' )->setTime( 0, 0, 0 )->setTimezone( $utc )->format( 'Y-m-d H:i:s' );

				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$row = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT
							SUM(created_at BETWEEN %s AND %s) AS total,
							SUM(created_at BETWEEN %s AND %s AND status = 'new') AS s_new,
							SUM(created_at BETWEEN %s AND %s AND status = 'contacted') AS s_contacted,
							SUM(created_at BETWEEN %s AND %s AND status = 'qualified') AS s_qualified,
							SUM(created_at BETWEEN %s AND %s AND status = 'proposal_sent') AS s_proposal_sent,
							SUM(created_at BETWEEN %s AND %s AND status = 'converted') AS s_converted,
							SUM(created_at BETWEEN %s AND %s AND status = 'lost') AS s_lost,
							SUM(created_at >= %s) AS this_month,
							SUM(created_at >= %s) AS last_30,
							SUM(created_at >= %s) AS last_12m,
							COUNT(*) AS all_time
						FROM {$t}",
						$r['from'],
						$r['to'],
						$r['from'],
						$r['to'],
						$r['from'],
						$r['to'],
						$r['from'],
						$r['to'],
						$r['from'],
						$r['to'],
						$r['from'],
						$r['to'],
						$r['from'],
						$r['to'],
						$month_start,
						$d30,
						$m12
					),
					ARRAY_A
				);
				// phpcs:enable
				$row   = array_map( 'intval', (array) $row );
				$total = $row['total'] ?? 0;
				$conv  = $row['s_converted'] ?? 0;
				return array(
					'total'           => $total,
					'new'             => $row['s_new'] ?? 0,
					'contacted'       => $row['s_contacted'] ?? 0,
					'qualified'       => $row['s_qualified'] ?? 0,
					'proposal_sent'   => $row['s_proposal_sent'] ?? 0,
					'converted'       => $conv,
					'lost'            => $row['s_lost'] ?? 0,
					'conversion_rate' => $total > 0 ? round( $conv / $total * 100, 1 ) : 0.0,
					'this_month'      => $row['this_month'] ?? 0,
					'last_30'         => $row['last_30'] ?? 0,
					'last_12m'        => $row['last_12m'] ?? 0,
					'all_time'        => $row['all_time'] ?? 0,
				);
			}
		);
	}

	/**
	 * Lead counts over time, zero-filled, bucketed in the site timezone.
	 *
	 * @param array<string,string> $r Resolved range.
	 * @return array<int,array{label:string, key:string, value:int}>
	 */
	public static function growth( array $r ): array {
		return self::remember(
			'growth|' . $r['from'] . '|' . $r['to'] . '|' . $r['unit'],
			static function () use ( $r ) {
				global $wpdb;
				$t      = Database::table( 'leads' );
				$offset = (int) wp_timezone()->getOffset( new \DateTimeImmutable( 'now' ) );
				$fmt    = 'month' === $r['unit'] ? '%Y-%m' : '%Y-%m-%d';
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT DATE_FORMAT(DATE_ADD(created_at, INTERVAL %d SECOND), %s) AS bucket, COUNT(*) AS c FROM {$t} WHERE created_at BETWEEN %s AND %s GROUP BY bucket ORDER BY bucket", $offset, $fmt, $r['from'], $r['to'] ), ARRAY_A );
				$counts = array();
				foreach ( (array) $rows as $row ) {
					$counts[ $row['bucket'] ] = (int) $row['c'];
				}
				$tz     = wp_timezone();
				$cursor = new \DateTimeImmutable( $r['from_local'] . ' 00:00:00', $tz );
				$end    = new \DateTimeImmutable( $r['to_local'] . ' 00:00:00', $tz );
				$out    = array();
				if ( 'month' === $r['unit'] ) {
					$cursor = $cursor->modify( 'first day of this month' );
				}
				$guard = 0;
				while ( $cursor <= $end && $guard < 800 ) {
					$key    = 'month' === $r['unit'] ? $cursor->format( 'Y-m' ) : $cursor->format( 'Y-m-d' );
					$out[]  = array(
						'key'   => $key,
						'label' => 'month' === $r['unit'] ? wp_date( 'M Y', $cursor->getTimestamp() ) : wp_date( 'j M', $cursor->getTimestamp() ),
						'value' => $counts[ $key ] ?? 0,
					);
					$cursor = 'month' === $r['unit'] ? $cursor->modify( '+1 month' ) : $cursor->modify( '+1 day' );
					++$guard;
				}
				return $out;
			}
		);
	}

	/**
	 * Count leads grouped by a whitelisted column within the range.
	 *
	 * @param string               $column status|service|source|priority.
	 * @param array<string,string> $r      Resolved range.
	 * @return array<int,array{key:string,label:string,value:int}>
	 */
	public static function group_by( string $column, array $r ): array {
		if ( ! in_array( $column, array( 'status', 'service', 'source', 'priority' ), true ) ) {
			return array();
		}
		return self::remember(
			'group|' . $column . '|' . $r['from'] . '|' . $r['to'],
			static function () use ( $column, $r ) {
				global $wpdb;
				$t = Database::table( 'leads' );
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $column is whitelisted.
				$rows = $wpdb->get_results( $wpdb->prepare( "SELECT {$column} AS k, COUNT(*) AS c FROM {$t} WHERE created_at BETWEEN %s AND %s GROUP BY {$column} ORDER BY c DESC LIMIT 50", $r['from'], $r['to'] ), ARRAY_A );
				$out  = array();
				foreach ( (array) $rows as $row ) {
					$key   = (string) $row['k'];
					$label = match ( $column ) {
						'status', 'source', 'priority' => Leads::label( $column, $key ),
						default => '' === $key ? __( 'Not specified', 'wpdesigner-lead-manager' ) : $key,
					};
					$out[] = array(
						'key'   => $key,
						'label' => $label,
						'value' => (int) $row['c'],
					);
				}
				if ( 'status' === $column ) {
					// Keep the canonical pipeline order and include zero rows.
					$indexed = array_column( $out, null, 'key' );
					$out     = array();
					foreach ( Leads::statuses() as $k => $label ) {
						$out[] = array(
							'key'   => $k,
							'label' => $label,
							'value' => isset( $indexed[ $k ] ) ? (int) $indexed[ $k ]['value'] : 0,
						);
					}
				}
				return $out;
			}
		);
	}

	/**
	 * Conversion performance by source or service within the range.
	 *
	 * @param string               $column 'source' or 'service'.
	 * @param array<string,string> $r      Resolved range.
	 * @return array<int,array<string,mixed>>
	 */
	public static function conversion_by( string $column, array $r ): array {
		if ( ! in_array( $column, array( 'service', 'source' ), true ) ) {
			return array();
		}
		return self::remember(
			'conv|' . $column . '|' . $r['from'] . '|' . $r['to'],
			static function () use ( $column, $r ) {
				global $wpdb;
				$t = Database::table( 'leads' );
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $column is whitelisted.
				$rows = $wpdb->get_results( $wpdb->prepare( "SELECT {$column} AS k, COUNT(*) AS total, SUM(status = 'converted') AS converted, SUM(status = 'lost') AS lost FROM {$t} WHERE created_at BETWEEN %s AND %s GROUP BY {$column} ORDER BY total DESC LIMIT 50", $r['from'], $r['to'] ), ARRAY_A );
				$out  = array();
				foreach ( (array) $rows as $row ) {
					$total = (int) $row['total'];
					$key   = (string) $row['k'];
					$out[] = array(
						'label'     => 'source' === $column ? Leads::label( 'source', $key ) : ( '' === $key ? __( 'Not specified', 'wpdesigner-lead-manager' ) : $key ),
						'total'     => $total,
						'converted' => (int) $row['converted'],
						'lost'      => (int) $row['lost'],
						'rate'      => $total ? round( (int) $row['converted'] / $total * 100, 1 ) : 0.0,
					);
				}
				return $out;
			}
		);
	}

	/**
	 * Full dashboard payload for a range (used by the REST endpoint and views).
	 *
	 * @param array<string,string> $r Resolved range.
	 * @return array<string,mixed>
	 */
	public static function dashboard( array $r ): array {
		return array(
			'range'      => $r,
			'summary'    => self::summary( $r ),
			'growth'     => self::growth( $r ),
			'by_status'  => self::group_by( 'status', $r ),
			'by_service' => self::group_by( 'service', $r ),
			'by_source'  => self::group_by( 'source', $r ),
			'followups'  => Followups::counts(),
		);
	}
}
