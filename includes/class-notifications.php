<?php
/**
 * Email notifications via wp_mail().
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

defined( 'ABSPATH' ) || exit;

/**
 * Builds and sends admin, customer and reminder emails. Delivery depends on
 * the server's mail configuration; failures are logged for troubleshooting.
 */
class Notifications {

	public const LOG_OPTION = 'wdlm_mail_log';

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'wdlm_form_lead_created', array( __CLASS__, 'on_form_lead_created' ), 10, 1 );
	}

	/**
	 * Send emails for a lead submitted through the public form.
	 *
	 * @param int $lead_id Lead ID.
	 */
	public static function on_form_lead_created( int $lead_id ): void {
		$lead = Leads::get( $lead_id );
		if ( ! $lead ) {
			return;
		}
		if ( Settings::get( 'admin_notify', 1 ) ) {
			$ok = self::send_admin_notification( $lead );
			Activities::log( $lead_id, $ok ? 'email_admin_sent' : 'email_admin_failed', $ok ? __( 'Administrator notification email handed to the mail system.', 'wpdesigner-lead-manager' ) : __( 'Administrator notification email failed.', 'wpdesigner-lead-manager' ) );
		}
		if ( Settings::get( 'customer_notify', 1 ) ) {
			$ok = self::send_customer_confirmation( $lead );
			Activities::log( $lead_id, $ok ? 'email_customer_sent' : 'email_customer_failed', $ok ? __( 'Customer confirmation email handed to the mail system.', 'wpdesigner-lead-manager' ) : __( 'Customer confirmation email failed.', 'wpdesigner-lead-manager' ) );
		}
	}

	/**
	 * Placeholder values for a lead (HTML-escaped).
	 *
	 * @param array<string,mixed>  $lead  Lead row.
	 * @param array<string,string> $extra Extra raw values.
	 * @return array<string,string>
	 */
	public static function placeholders( array $lead, array $extra = array() ): array {
		$values = array(
			'{customer_name}'      => (string) $lead['name'],
			'{customer_email}'     => (string) $lead['email'],
			'{customer_phone}'     => '' !== (string) $lead['phone'] ? (string) $lead['phone'] : '—',
			'{business}'           => '' !== (string) $lead['business_name'] ? (string) $lead['business_name'] : '—',
			'{service}'            => '' !== (string) $lead['service'] ? (string) $lead['service'] : '—',
			'{budget}'             => '' !== (string) $lead['budget'] ? (string) $lead['budget'] : '—',
			'{lead_id}'            => (string) $lead['id'],
			'{site_name}'          => wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ),
			'{site_business_name}' => (string) Settings::get( 'business_name', '' ),
		);
		$values = array_merge( $values, $extra );
		$out    = array_map( 'esc_html', $values );

		// Multi-line values keep their line breaks.
		$out['{description}']     = nl2br( esc_html( '' !== (string) $lead['description'] ? (string) $lead['description'] : '—' ) );
		$out['{contact_details}'] = nl2br( esc_html( (string) Settings::get( 'contact_details', '' ) ) );
		$out['{admin_link}']      = esc_url( admin_url( 'admin.php?page=wdlm-leads&action=view&lead_id=' . (int) $lead['id'] ) );

		// Custom form fields: one block with all of them, plus {cf_key} each.
		$custom = Leads::custom_fields( $lead );
		$block  = '';
		foreach ( $custom as $key => $item ) {
			$value                   = Form_Fields::display_value( $item );
			$out[ '{' . $key . '}' ] = nl2br( esc_html( $value ) );
			$block                  .= '<strong>' . esc_html( $item['label'] ) . ':</strong> ' . nl2br( esc_html( $value ) ) . '<br>';
		}
		$out['{custom_fields}'] = '' !== $block ? '<p>' . $block . '</p>' : '';
		return $out;
	}

	/**
	 * Make sure custom field answers reach the administrator even when an
	 * older template has no {custom_fields} placeholder.
	 *
	 * @param string               $template Template.
	 * @param array<string,string> $ph       Placeholders.
	 */
	private static function with_custom_fields( string $template, array $ph ): string {
		if ( '' !== ( $ph['{custom_fields}'] ?? '' ) && ! str_contains( $template, '{custom_fields}' ) && ! preg_match( '/\{cf_[a-z0-9_]+\}/', $template ) ) {
			$template .= "\n{custom_fields}";
		}
		return $template;
	}

	/**
	 * Replace placeholders in a subject (plain text).
	 *
	 * @param string               $subject Template.
	 * @param array<string,string> $ph      Escaped placeholders.
	 */
	private static function subject( string $subject, array $ph ): string {
		$s = strtr( $subject, $ph );
		$s = wp_specialchars_decode( wp_strip_all_tags( $s ), ENT_QUOTES );
		return Security::header_safe( mb_substr( $s, 0, 200 ) );
	}

	/**
	 * Render the HTML email wrapper.
	 *
	 * @param string $heading Heading.
	 * @param string $content Already safe HTML.
	 */
	public static function render( string $heading, string $content ): string {
		$template = WDLM_PATH . 'templates/emails/layout.php';
		$template = (string) apply_filters( 'wdlm_email_layout_template', $template );
		$brand    = (string) Settings::get( 'business_name', '' );
		$color    = (string) Settings::get( 'primary_color', '#2563eb' );
		ob_start();
		include $template;
		return (string) ob_get_clean();
	}

	/**
	 * Low-level send with HTML headers and failure capture.
	 *
	 * @param string   $to       Recipient.
	 * @param string   $subject  Subject.
	 * @param string   $html     Body.
	 * @param string[] $headers  Extra headers.
	 * @param string   $type     Log type.
	 */
	public static function send( string $to, string $subject, string $html, array $headers = array(), string $type = 'general' ): bool {
		$to = sanitize_email( $to );
		if ( ! is_email( $to ) ) {
			self::log( $type, false, 'Invalid recipient address.' );
			return false;
		}
		$headers[] = 'Content-Type: text/html; charset=UTF-8';
		$error     = '';
		$catch     = static function ( $wp_error ) use ( &$error ) {
			if ( is_wp_error( $wp_error ) ) {
				$error = $wp_error->get_error_message();
			}
		};
		add_action( 'wp_mail_failed', $catch );
		$ok = wp_mail( $to, $subject, $html, $headers );
		remove_action( 'wp_mail_failed', $catch );
		self::log( $type, (bool) $ok, $error );
		return (bool) $ok;
	}

	/**
	 * Administrator notification for a new enquiry.
	 *
	 * @param array<string,mixed> $lead Lead.
	 */
	public static function send_admin_notification( array $lead ): bool {
		$to = (string) Settings::get( 'notify_email', '' );
		if ( ! is_email( $to ) ) {
			$to = (string) Settings::get( 'admin_email', get_option( 'admin_email' ) );
		}
		$ph      = self::placeholders( $lead );
		$subject = self::subject( (string) Settings::get( 'admin_subject' ), $ph );
		$body    = self::render( __( 'New enquiry received', 'wpdesigner-lead-manager' ), wp_kses( strtr( self::with_custom_fields( (string) Settings::get( 'admin_template' ), $ph ), $ph ), Settings::email_allowed_html() ) );
		$headers = array();
		if ( is_email( $lead['email'] ) ) {
			$headers[] = 'Reply-To: ' . Security::header_safe( sanitize_text_field( $lead['name'] ) ) . ' <' . sanitize_email( $lead['email'] ) . '>';
		}
		return self::send( $to, $subject, $body, $headers, 'admin' );
	}

	/**
	 * Customer confirmation.
	 *
	 * @param array<string,mixed> $lead Lead.
	 */
	public static function send_customer_confirmation( array $lead ): bool {
		$ph      = self::placeholders( $lead );
		$subject = self::subject( (string) Settings::get( 'customer_subject' ), $ph );
		$body    = self::render( __( 'Thank you for your enquiry', 'wpdesigner-lead-manager' ), wp_kses( strtr( (string) Settings::get( 'customer_template' ), $ph ), Settings::email_allowed_html() ) );
		$headers = array();
		$reply   = (string) Settings::get( 'admin_email', '' );
		if ( is_email( $reply ) ) {
			$headers[] = 'Reply-To: ' . Security::header_safe( (string) Settings::get( 'business_name', '' ) ) . ' <' . $reply . '>';
		}
		return self::send( (string) $lead['email'], $subject, $body, $headers, 'customer' );
	}

	/**
	 * Follow-up reminder to the assigned administrator.
	 *
	 * @param array<string,mixed> $followup Follow-up row.
	 * @param array<string,mixed> $lead     Lead row.
	 */
	public static function send_followup_reminder( array $followup, array $lead ): bool {
		$user                         = get_userdata( (int) $followup['assigned_to'] );
		$to                           = $user ? $user->user_email : (string) Settings::get( 'notify_email', get_option( 'admin_email' ) );
		$ph                           = self::placeholders(
			$lead,
			array(
				'{due_at}' => Leads::format_date( $followup['due_at'] ),
			)
		);
		$ph['{followup_description}'] = nl2br( esc_html( (string) $followup['description'] ) );
		$subject                      = self::subject( (string) Settings::get( 'reminder_subject' ), $ph );
		$body                         = self::render( __( 'Follow-up reminder', 'wpdesigner-lead-manager' ), wp_kses( strtr( (string) Settings::get( 'reminder_template' ), $ph ), Settings::email_allowed_html() ) );
		return self::send( (string) $to, $subject, $body, array(), 'reminder' );
	}

	/**
	 * Keep a short rolling log (no message bodies or addresses) for the Help screen.
	 *
	 * @param string $type  Email type.
	 * @param bool   $ok    Result.
	 * @param string $error Error message.
	 */
	private static function log( string $type, bool $ok, string $error = '' ): void {
		$log = get_option( self::LOG_OPTION, array() );
		$log = is_array( $log ) ? $log : array();
		array_unshift(
			$log,
			array(
				'time'  => time(),
				'type'  => $type,
				'ok'    => $ok,
				'error' => mb_substr( sanitize_text_field( $error ), 0, 300 ),
			)
		);
		update_option( self::LOG_OPTION, array_slice( $log, 0, 20 ), false );
	}
}
