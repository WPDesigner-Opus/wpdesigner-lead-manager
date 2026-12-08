<?php
/**
 * Capabilities, request validation helpers, IP hashing, rate limiting and
 * CSV-injection protection.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

defined( 'ABSPATH' ) || exit;

/**
 * Central security helpers.
 */
class Security {

	public const CAP_MANAGE   = 'wdlm_manage_leads';
	public const CAP_EXPORT   = 'wdlm_export_leads';
	public const CAP_SETTINGS = 'wdlm_manage_settings';
	public const CAP_DELETE   = 'wdlm_delete_leads';

	/**
	 * All plugin capabilities.
	 *
	 * @return string[]
	 */
	public static function capabilities(): array {
		return array( self::CAP_MANAGE, self::CAP_EXPORT, self::CAP_SETTINGS, self::CAP_DELETE );
	}

	/**
	 * Grant all plugin capabilities to the administrator role.
	 */
	public static function add_capabilities(): void {
		$role = get_role( 'administrator' );
		if ( ! $role ) {
			return;
		}
		foreach ( self::capabilities() as $cap ) {
			if ( ! $role->has_cap( $cap ) ) {
				$role->add_cap( $cap );
			}
		}
	}

	/**
	 * Remove plugin capabilities from every role (uninstall only).
	 */
	public static function remove_capabilities(): void {
		$roles = wp_roles();
		foreach ( array_keys( $roles->roles ) as $role_name ) {
			$role = get_role( $role_name );
			if ( ! $role ) {
				continue;
			}
			foreach ( self::capabilities() as $cap ) {
				$role->remove_cap( $cap );
			}
		}
	}

	/**
	 * Salted, non-reversible hash of the visitor IP. The full IP is never stored.
	 */
	public static function ip_hash(): string {
		return hash_hmac( 'sha256', self::client_ip(), wp_salt( 'auth' ) . 'wdlm_ip' );
	}

	/**
	 * Visitor IP used for rate limiting (never stored).
	 *
	 * Uses REMOTE_ADDR by default. Sites behind a reverse proxy or CDN (e.g.
	 * Cloudflare) can name a trusted header with the WDLM_TRUSTED_IP_HEADER
	 * constant, e.g. define( 'WDLM_TRUSTED_IP_HEADER', 'HTTP_CF_CONNECTING_IP' );
	 * Only do this when the server is reachable exclusively through that proxy,
	 * otherwise the header can be spoofed. The `wdlm_client_ip` filter can
	 * override the result.
	 */
	public static function client_ip(): string {
		$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$header = defined( 'WDLM_TRUSTED_IP_HEADER' ) ? (string) constant( 'WDLM_TRUSTED_IP_HEADER' ) : '';
		if ( '' !== $header && preg_match( '/^HTTP_[A-Z0-9_]+$/', $header ) && ! empty( $_SERVER[ $header ] ) ) {
			// X-Forwarded-For style lists: the first entry is the original client.
			$candidate = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ) )[0] );
			if ( filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
				$ip = $candidate;
			}
		}
		$ip = (string) apply_filters( 'wdlm_client_ip', $ip );
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
	}

	/**
	 * Fixed-window rate limiter keyed on the hashed IP.
	 *
	 * @param string $bucket  Logical action name.
	 * @param int    $limit   Max attempts in window (0 disables).
	 * @param int    $window  Window length in seconds.
	 * @param bool   $consume Whether to record this attempt.
	 * @return bool True when the request is allowed.
	 */
	public static function rate_limit( string $bucket, int $limit, int $window, bool $consume = true ): bool {
		if ( $limit <= 0 ) {
			return true;
		}
		$key   = 'wdlm_rl_' . substr( md5( $bucket . '|' . self::ip_hash() ), 0, 32 );
		$state = get_transient( $key );
		$now   = time();
		if ( ! is_array( $state ) || ! isset( $state['count'], $state['start'] ) || ( $now - (int) $state['start'] ) >= $window ) {
			$state = array(
				'count' => 0,
				'start' => $now,
			);
		}
		if ( (int) $state['count'] >= $limit ) {
			return false;
		}
		if ( $consume ) {
			++$state['count'];
			$remaining = max( 1, $window - ( $now - (int) $state['start'] ) );
			set_transient( $key, $state, $remaining );
		}
		return true;
	}

	/**
	 * Neutralise spreadsheet formula injection and normalise a CSV cell.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function csv_cell( $value ): string {
		$value = is_scalar( $value ) ? (string) $value : '';
		// Remove control characters other than tab/newline.
		$value = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value ) ?? '';
		if ( '' !== $value && preg_match( '/^[=+\-@\t\r|%]/', $value ) ) {
			$value = "'" . $value;
		}
		return $value;
	}

	/**
	 * Strip characters that could break or inject email headers.
	 *
	 * @param string $value Header value.
	 */
	public static function header_safe( string $value ): string {
		return trim( str_replace( array( "\r", "\n", '%0a', '%0d' ), ' ', $value ) );
	}

	/**
	 * Sanitize a sort direction.
	 *
	 * @param mixed $dir Direction.
	 */
	public static function order( $dir ): string {
		return ( is_string( $dir ) && 'asc' === strtolower( $dir ) ) ? 'ASC' : 'DESC';
	}

	/**
	 * Validate a Y-m-d date string; returns '' when invalid.
	 *
	 * @param mixed $date Date input.
	 */
	public static function date( $date ): string {
		if ( ! is_string( $date ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return '';
		}
		[ $y, $m, $d ] = array_map( 'intval', explode( '-', $date ) );
		return checkdate( $m, $d, $y ) ? $date : '';
	}

	/**
	 * Whether a WordPress user may be assigned leads/follow-ups.
	 *
	 * @param int $user_id User ID (0 = unassigned, always valid).
	 */
	public static function is_assignable_user( int $user_id ): bool {
		if ( 0 === $user_id ) {
			return true;
		}
		$user = get_userdata( $user_id );
		return $user && user_can( $user, self::CAP_MANAGE );
	}

	/**
	 * Users that can be assigned leads.
	 *
	 * @return \WP_User[]
	 */
	public static function assignable_users(): array {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}
		$users = get_users(
			array(
				'capability' => self::CAP_MANAGE,
				'orderby'    => 'display_name',
				'number'     => 200,
				'fields'     => array( 'ID', 'display_name', 'user_email' ),
			)
		);
		$cache = is_array( $users ) ? $users : array();
		return $cache;
	}
}
