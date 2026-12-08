<?php
/**
 * AJAX handler for the public enquiry form.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager\Front;

use WPDesigner\LeadManager\Form_Fields;
use WPDesigner\LeadManager\Leads;
use WPDesigner\LeadManager\Security;
use WPDesigner\LeadManager\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Validates and stores submissions. Responses never contain database records.
 */
class Form_Handler {

	public const ACTION       = 'wdlm_submit_lead';
	public const TOKEN_ACTION = 'wdlm_form_token';

	/**
	 * Hooks.
	 */
	public function init(): void {
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'handle' ) );
		add_action( 'wp_ajax_nopriv_' . self::ACTION, array( $this, 'handle' ) );
		add_action( 'wp_ajax_' . self::TOKEN_ACTION, array( $this, 'token' ) );
		add_action( 'wp_ajax_nopriv_' . self::TOKEN_ACTION, array( $this, 'token' ) );
	}

	/**
	 * Signed timestamp token used for the minimum-fill-time check.
	 *
	 * @param int|null $time Timestamp (defaults to now).
	 */
	public static function time_token( ?int $time = null ): string {
		$time = $time ?? time();
		return $time . '.' . substr( hash_hmac( 'sha256', (string) $time, wp_salt( 'nonce' ) . 'wdlm_ts' ), 0, 20 );
	}

	/**
	 * Verify a time token; returns its timestamp or 0 when invalid.
	 *
	 * @param string $token Token.
	 */
	public static function verify_time_token( string $token ): int {
		if ( ! preg_match( '/^(\d{9,11})\.([a-f0-9]{20})$/', $token, $m ) ) {
			return 0;
		}
		$expected = substr( hash_hmac( 'sha256', $m[1], wp_salt( 'nonce' ) . 'wdlm_ts' ), 0, 20 );
		return hash_equals( $expected, $m[2] ) ? (int) $m[1] : 0;
	}

	/**
	 * Fresh nonce + time token. Lets the form keep working on pages served
	 * from a full-page cache, where the embedded nonce may have expired.
	 */
	public function token(): void {
		nocache_headers();
		wp_send_json_success(
			array(
				'nonce' => wp_create_nonce( self::ACTION ),
				'ts'    => self::time_token(),
			)
		);
	}

	/**
	 * Send a JSON error and stop.
	 *
	 * @param string               $message Message.
	 * @param int                  $status  HTTP status.
	 * @param array<string,string> $fields  Field errors.
	 */
	private function fail( string $message, int $status = 400, array $fields = array() ): void {
		wp_send_json_error(
			array(
				'message' => $message,
				'fields'  => (object) $fields,
			),
			$status
		);
	}

	/**
	 * Handle a submission.
	 */
	public function handle(): void {
		nocache_headers();
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '';
		if ( 'POST' !== $method ) {
			$this->fail( __( 'Invalid request.', 'wpdesigner-lead-manager' ), 405 );
		}

		if ( ! check_ajax_referer( self::ACTION, 'nonce', false ) ) {
			$this->fail( __( 'Your session has expired. Please reload the page and try again.', 'wpdesigner-lead-manager' ), 403 );
		}

		$s       = Settings::all();
		$success = (string) $s['success_message'];

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified above.
		$post = wp_unslash( $_POST );
		// phpcs:enable

		// Honeypot: bots fill hidden fields. Pretend success, store nothing.
		if ( ! empty( $post['website'] ) ) {
			wp_send_json_success( array( 'message' => $success ) );
		}

		// Minimum fill time (signed token, cannot be forged by the client).
		$ts  = self::verify_time_token( is_string( $post['ts'] ?? null ) ? $post['ts'] : '' );
		$min = (int) $s['min_submit_seconds'];
		if ( 0 === $ts || ( time() - $ts ) > DAY_IN_SECONDS ) {
			$this->fail( __( 'Your session has expired. Please reload the page and try again.', 'wpdesigner-lead-manager' ), 403 );
		}
		if ( $min > 0 && ( time() - $ts ) < $min ) {
			$this->fail( __( 'That was quick! Please wait a few seconds and submit again.', 'wpdesigner-lead-manager' ), 429 );
		}

		// Rate limiting per hashed IP.
		if ( ! Security::rate_limit( 'form', (int) $s['rate_limit_count'], (int) $s['rate_limit_window'] * MINUTE_IN_SECONDS ) ) {
			$this->fail( __( 'Too many submissions. Please try again later.', 'wpdesigner-lead-manager' ), 429 );
		}

		$data = $this->validate( $post, $s );
		if ( isset( $data['_errors'] ) ) {
			$this->fail( __( 'Please correct the highlighted fields.', 'wpdesigner-lead-manager' ), 422, $data['_errors'] );
		}

		// Duplicate submission prevention.
		$basis = strtolower( $data['email'] ) . '|' . strtolower( $data['service'] ) . '|' . strtolower( preg_replace( '/\s+/', ' ', $data['description'] ) );
		if ( $data['custom_fields'] ) {
			$basis .= '|' . wp_json_encode( wp_list_pluck( $data['custom_fields'], 'value' ) );
		}
		$hash = hash( 'sha256', $basis );
		if ( Leads::find_recent_duplicate( $hash, (int) $s['duplicate_window'] * HOUR_IN_SECONDS ) ) {
			wp_send_json_success(
				array(
					'message'   => __( 'We have already received this enquiry and will be in touch soon.', 'wpdesigner-lead-manager' ),
					'duplicate' => true,
				)
			);
		}

		$extra = array( 'submission_hash' => $hash );
		if ( (int) $s['ip_retention_days'] > 0 ) {
			$extra['ip_hash'] = Security::ip_hash();
		}

		$id = Leads::create(
			array(
				'name'          => $data['name'],
				'email'         => $data['email'],
				'phone'         => $data['phone'],
				'business_name' => $data['business'],
				'service'       => $data['service'],
				'budget'        => $data['budget'],
				'description'   => $data['description'],
				'consent'       => $data['consent'],
				'source'        => 'website_form',
				'priority'      => 'medium',
				'page_url'      => $data['page_url'],
				'referrer'      => $data['referrer'],
				'custom_fields' => $data['custom_fields'],
			),
			$extra
		);

		if ( is_wp_error( $id ) ) {
			$this->fail( __( 'Sorry, we could not save your enquiry. Please try again later.', 'wpdesigner-lead-manager' ), 500 );
		}

		/**
		 * Fires after a website enquiry is stored (emails are sent from here).
		 *
		 * @param int $id Lead ID.
		 */
		do_action( 'wdlm_form_lead_created', (int) $id );

		wp_send_json_success( $this->success_payload( $s ) );
	}

	/**
	 * Success response including the configured after-submit behaviour.
	 *
	 * @param array<string,mixed> $s Settings.
	 * @return array<string,mixed>
	 */
	private function success_payload( array $s ): array {
		$out = array( 'message' => (string) $s['success_message'] );
		if ( 'redirect' === ( $s['after_submit'] ?? '' ) && ! empty( $s['redirect_url'] ) ) {
			$out['redirect'] = esc_url_raw( (string) $s['redirect_url'], array( 'http', 'https' ) );
		}
		return $out;
	}

	/**
	 * Server-side validation (never trust client-side checks).
	 *
	 * @param array<string,mixed> $post Unslashed POST.
	 * @param array<string,mixed> $s    Settings.
	 * @return array<string,mixed>
	 */
	public function validate( array $post, array $s ): array {
		$errors  = array();
		$str     = static fn( $k ) => isset( $post[ $k ] ) && is_scalar( $post[ $k ] ) ? (string) $post[ $k ] : '';
		$enabled = array();
		foreach ( Form_Fields::enabled() as $f ) {
			$enabled[ $f['key'] ] = $f;
		}
		$on  = static fn( string $k ): bool => isset( $enabled[ $k ] );
		$req = static fn( string $k ): bool => isset( $enabled[ $k ] ) && ! empty( $enabled[ $k ]['required'] );

		// Fields that are switched off in the builder are ignored even if posted.
		$data = array(
			'name'          => $on( 'name' ) ? mb_substr( sanitize_text_field( $str( 'name' ) ), 0, 191 ) : '',
			'email'         => sanitize_email( $str( 'email' ) ),
			'phone'         => $on( 'phone' ) ? mb_substr( sanitize_text_field( $str( 'phone' ) ), 0, 50 ) : '',
			'business'      => $on( 'business' ) ? mb_substr( sanitize_text_field( $str( 'business' ) ), 0, 191 ) : '',
			'service'       => $on( 'service' ) ? sanitize_text_field( $str( 'service' ) ) : '',
			'budget'        => $on( 'budget' ) ? sanitize_text_field( $str( 'budget' ) ) : '',
			'description'   => $on( 'description' ) ? mb_substr( sanitize_textarea_field( $str( 'description' ) ), 0, 5000 ) : '',
			'consent'       => $on( 'consent' ) && ! empty( $post['consent'] ) ? 1 : 0,
			'custom_fields' => array(),
			'page_url'      => '',
			'referrer'      => '',
		);

		$msg_required = __( 'This field is required.', 'wpdesigner-lead-manager' );
		foreach ( array( 'name', 'phone', 'business', 'service', 'budget', 'description' ) as $field ) {
			if ( $req( $field ) && '' === trim( $data[ $field ] ) ) {
				$errors[ $field ] = $msg_required;
			}
		}
		if ( '' === $data['email'] || ! is_email( $data['email'] ) ) {
			$errors['email'] = __( 'Please enter a valid email address.', 'wpdesigner-lead-manager' );
		}
		if ( '' !== $data['phone'] && ! preg_match( '/^[0-9+\-().\s]{5,50}$/', $data['phone'] ) ) {
			$errors['phone'] = __( 'Please enter a valid phone number.', 'wpdesigner-lead-manager' );
		}
		// Only accept configured options for select fields.
		if ( '' !== $data['service'] && ! in_array( $data['service'], $enabled['service']['options'] ?? array(), true ) ) {
			$errors['service'] = __( 'Please choose a service from the list.', 'wpdesigner-lead-manager' );
		}
		if ( '' !== $data['budget'] && ! in_array( $data['budget'], $enabled['budget']['options'] ?? array(), true ) ) {
			$errors['budget'] = __( 'Please choose a budget from the list.', 'wpdesigner-lead-manager' );
		}
		if ( $req( 'consent' ) && ! $data['consent'] ) {
			$errors['consent'] = __( 'Please accept the privacy consent to continue.', 'wpdesigner-lead-manager' );
		}

		// Custom fields: validated against the saved builder config only.
		foreach ( $enabled as $key => $f ) {
			if ( empty( $f['custom'] ) ) {
				continue;
			}
			list( $value, $err ) = Form_Fields::validate_custom( $f, $post[ $key ] ?? '' );
			if ( '' !== $err ) {
				$errors[ $key ] = $err;
			}
			if ( '' !== $value ) {
				$data['custom_fields'][ $key ] = array(
					'label' => $f['label'],
					'type'  => $f['type'],
					'value' => $value,
				);
			}
		}

		if ( '' === $data['name'] && ! isset( $errors['name'] ) ) {
			// The CRM needs a display name; fall back to the email's local part.
			$data['name'] = mb_substr( (string) strstr( $data['email'], '@', true ), 0, 191 );
		}

		// Page URL: only URLs on this site are stored.
		$page = esc_url_raw( $str( 'page_url' ), array( 'http', 'https' ) );
		if ( $page && wp_parse_url( $page, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST ) ) {
			$data['page_url'] = mb_substr( $page, 0, 2048 );
		}
		// Referrer: keep scheme, host and path only (drop query strings that may carry personal data).
		$ref = esc_url_raw( $str( 'referrer' ), array( 'http', 'https' ) );
		if ( $ref ) {
			$parts = wp_parse_url( $ref );
			if ( ! empty( $parts['host'] ) ) {
				$data['referrer'] = mb_substr( ( $parts['scheme'] ?? 'https' ) . '://' . $parts['host'] . ( $parts['path'] ?? '' ), 0, 2048 );
			}
		}

		if ( $errors ) {
			$data['_errors'] = $errors;
		}
		return $data;
	}
}
