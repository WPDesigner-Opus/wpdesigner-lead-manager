<?php
/**
 * Plugin settings: defaults, access and sanitization (Settings API).
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

defined( 'ABSPATH' ) || exit;

/**
 * Stores all settings in a single `wdlm_settings` option.
 */
class Settings {

	public const OPTION = 'wdlm_settings';
	public const GROUP  = 'wdlm_settings_group';

	/**
	 * Set by internal migrations to store already-clean values unchanged.
	 *
	 * @var bool
	 */
	public static bool $trusted_write = false;

	/**
	 * Settings tabs and their field keys.
	 *
	 * @return array<string,string[]>
	 */
	public static function tabs(): array {
		return array(
			'general'       => array( 'business_name', 'admin_email', 'contact_details', 'timezone_display', 'default_status', 'leads_per_page' ),
			'form'          => array( 'form_title', 'form_intro', 'button_label', 'success_message', 'after_submit', 'redirect_url', 'rate_limit_count', 'rate_limit_window', 'duplicate_window', 'min_submit_seconds' ),
			'fields'        => array( 'fields' ),
			'notifications' => array( 'admin_notify', 'notify_email', 'admin_subject', 'admin_template', 'customer_notify', 'customer_subject', 'customer_template', 'reminder_notify', 'reminder_minutes', 'reminder_subject', 'reminder_template' ),
			'privacy'       => array( 'consent_text', 'privacy_url', 'retention_enabled', 'retention_months', 'retention_scope', 'ip_retention_days', 'delete_on_uninstall' ),
			'display'       => Form_Style::keys(),
		);
	}

	/**
	 * Default values.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		$admin_email = (string) get_option( 'admin_email', '' );
		$site_name   = wp_specialchars_decode( (string) get_option( 'blogname', '' ), ENT_QUOTES );
		return array_merge(
			array(
				// General.
				'business_name'       => '' !== $site_name ? $site_name : __( 'Our team', 'wpdesigner-lead-manager' ),
				'admin_email'         => $admin_email,
				'contact_details'     => ( '' !== $site_name ? $site_name . "\n" : '' ) . home_url( '/' ),
				'timezone_display'    => 'site',
				'default_status'      => 'new',
				'leads_per_page'      => 20,
				// Form.
				'form_title'          => __( 'Start Your Project', 'wpdesigner-lead-manager' ),
				'form_intro'          => __( 'Tell us a little about your project and we will get back to you within one business day.', 'wpdesigner-lead-manager' ),
				'button_label'        => __( 'Send Enquiry', 'wpdesigner-lead-manager' ),
				'success_message'     => __( 'Thank you! Your enquiry has been received. We will contact you shortly.', 'wpdesigner-lead-manager' ),
				'services'            => __( "Website Design\nWordPress Development\nE-commerce Website\nWebsite Redesign\nSEO Services\nWebsite Maintenance\nOther", 'wpdesigner-lead-manager' ),
				'budgets'             => __( "Small project\nMedium project\nLarge project\nNot sure yet", 'wpdesigner-lead-manager' ),
				'required_fields'     => array( 'name', 'email', 'description', 'consent' ),
				'rate_limit_count'    => 5,
				'rate_limit_window'   => 60,
				'duplicate_window'    => 24,
				'min_submit_seconds'  => 3,
				'after_submit'        => 'message',
				'redirect_url'        => '',
				'fields'              => array(),
				// Notifications.
				'admin_notify'        => 1,
				'notify_email'        => $admin_email,
				'admin_subject'       => __( 'New enquiry from {customer_name}', 'wpdesigner-lead-manager' ),
				'admin_template'      => __( "<p>You have received a new enquiry.</p>\n<p><strong>Name:</strong> {customer_name}<br>\n<strong>Email:</strong> {customer_email}<br>\n<strong>Phone:</strong> {customer_phone}<br>\n<strong>Business:</strong> {business}<br>\n<strong>Service:</strong> {service}<br>\n<strong>Budget:</strong> {budget}</p>\n<p><strong>Project description:</strong><br>{description}</p>\n{custom_fields}\n<p><a href=\"{admin_link}\">View this lead in the dashboard</a></p>", 'wpdesigner-lead-manager' ),
				'customer_notify'     => 1,
				'customer_subject'    => __( 'We received your enquiry – {site_business_name}', 'wpdesigner-lead-manager' ),
				'customer_template'   => __( "<p>Hi {customer_name},</p>\n<p>Thank you for contacting {site_business_name}. Your enquiry has been received successfully and a member of our team will get back to you soon.</p>\n<p><strong>Service:</strong> {service}</p>\n<p>Kind regards,<br>{contact_details}</p>", 'wpdesigner-lead-manager' ),
				'reminder_notify'     => 1,
				'reminder_minutes'    => 30,
				'reminder_subject'    => __( 'Follow-up reminder: {customer_name}', 'wpdesigner-lead-manager' ),
				'reminder_template'   => __( "<p>This is a reminder for a scheduled follow-up.</p>\n<p><strong>Lead:</strong> {customer_name} ({customer_email})<br>\n<strong>Due:</strong> {due_at}</p>\n<p>{followup_description}</p>\n<p><a href=\"{admin_link}\">Open the lead</a></p>", 'wpdesigner-lead-manager' ),
				// Privacy.
				'consent_text'        => __( 'I agree to the privacy policy and consent to my details being stored so that my enquiry can be answered.', 'wpdesigner-lead-manager' ),
				'privacy_url'         => '',
				'retention_enabled'   => 0,
				'retention_months'    => 24,
				'retention_scope'     => 'closed',
				'ip_retention_days'   => 30,
				'delete_on_uninstall' => 0,
			),
			Form_Style::defaults()
		);
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function all(): array {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * A single setting.
	 *
	 * @param string $key     Key.
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	public static function get( string $key, $default = null ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Newline-separated option list as array.
	 *
	 * @param string $key services|budgets.
	 * @return string[]
	 */
	public static function lines( string $key ): array {
		return Form_Fields::lines( (string) self::get( $key, '' ) );
	}

	/**
	 * Form fields that can be marked as required.
	 *
	 * @return array<string,string>
	 */
	public static function form_fields(): array {
		return array(
			'name'        => __( 'Full Name', 'wpdesigner-lead-manager' ),
			'email'       => __( 'Email', 'wpdesigner-lead-manager' ),
			'phone'       => __( 'Phone', 'wpdesigner-lead-manager' ),
			'business'    => __( 'Business Name', 'wpdesigner-lead-manager' ),
			'service'     => __( 'Service Interested In', 'wpdesigner-lead-manager' ),
			'budget'      => __( 'Budget Range', 'wpdesigner-lead-manager' ),
			'description' => __( 'Project Description', 'wpdesigner-lead-manager' ),
			'consent'     => __( 'Privacy Consent', 'wpdesigner-lead-manager' ),
		);
	}

	/**
	 * Required field keys. Email is always required (needed to reply).
	 *
	 * @return string[]
	 */
	public static function required_fields(): array {
		$req = array();
		foreach ( Form_Fields::config() as $f ) {
			if ( ! $f['custom'] && $f['enabled'] && $f['required'] ) {
				$req[] = $f['key'];
			}
		}
		if ( ! in_array( 'email', $req, true ) ) {
			$req[] = 'email';
		}
		return $req;
	}

	/**
	 * Register with the Settings API.
	 */
	public function register(): void {
		// Let users with the plugin capability save via options.php.
		add_filter( 'option_page_capability_' . self::GROUP, static fn() => Security::CAP_SETTINGS );
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitize a submitted tab, merging with stored values of other tabs.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string,mixed>
	 */
	public function sanitize( $input ): array {
		$current = get_option( self::OPTION, array() );
		$current = is_array( $current ) ? $current : array();

		if ( self::$trusted_write && is_array( $input ) ) {
			return $input;
		}
		if ( ! current_user_can( Security::CAP_SETTINGS ) ) {
			return $current;
		}
		if ( ! is_array( $input ) ) {
			return $current;
		}

		$tab  = isset( $input['_tab'] ) ? sanitize_key( $input['_tab'] ) : '';
		$tabs = self::tabs();
		if ( isset( $tabs[ $tab ] ) ) {
			// A settings-screen tab: every field of the tab is processed so that
			// unchecked checkboxes are saved as "off".
			$keys = $tabs[ $tab ];
		} else {
			// Programmatic update (or WordPress re-sanitizing an already clean
			// value): only process the known keys that are present.
			$known = array_merge( array( 'services', 'budgets', 'required_fields' ), ...array_values( $tabs ) );
			$keys  = array_values( array_intersect( $known, array_keys( $input ) ) );
		}

		$d            = self::defaults();
		$out          = $current;
		$allowed_html = self::email_allowed_html();

		foreach ( $keys as $key ) {
			$raw = $input[ $key ] ?? null;
			if ( in_array( $key, Form_Style::keys(), true ) ) {
				$out[ $key ] = Form_Style::sanitize_value( $key, $raw );
				continue;
			}
			switch ( $key ) {
				case 'fields':
					$clean                  = Form_Fields::sanitize( $raw );
					$out['fields']          = $clean['fields'];
					$out['required_fields'] = $clean['required_fields'];
					if ( null !== $clean['services'] ) {
						$out['services'] = $clean['services'];
					}
					if ( null !== $clean['budgets'] ) {
						$out['budgets'] = $clean['budgets'];
					}
					break;
				case 'after_submit':
					$out[ $key ] = in_array( $raw, array( 'message', 'hide', 'redirect' ), true ) ? $raw : 'message';
					break;
				case 'redirect_url':
					$url         = esc_url_raw( trim( (string) $raw ), array( 'http', 'https' ) );
					$out[ $key ] = $url ? mb_substr( $url, 0, 2048 ) : '';
					break;
				case 'admin_email':
				case 'notify_email':
					$email       = sanitize_email( (string) $raw );
					$out[ $key ] = is_email( $email ) ? $email : $d[ $key ];
					break;
				case 'timezone_display':
					$out[ $key ] = in_array( $raw, array( 'site', 'utc' ), true ) ? $raw : 'site';
					break;
				case 'default_status':
					$out[ $key ] = array_key_exists( (string) $raw, Leads::statuses() ) ? (string) $raw : 'new';
					break;
				case 'retention_scope':
					$out[ $key ] = in_array( $raw, array( 'closed', 'archived', 'all' ), true ) ? $raw : 'closed';
					break;
				case 'leads_per_page':
					$out[ $key ] = min( 200, max( 5, max( 0, (int) $raw ) ) );
					break;
				case 'rate_limit_count':
					$out[ $key ] = min( 1000, max( 0, (int) $raw ) );
					break;
				case 'rate_limit_window':
					$out[ $key ] = min( 10080, max( 1, max( 0, (int) $raw ) ) );
					break;
				case 'duplicate_window':
					$out[ $key ] = min( 720, max( 0, (int) $raw ) );
					break;
				case 'min_submit_seconds':
					$out[ $key ] = min( 60, max( 0, (int) $raw ) );
					break;
				case 'reminder_minutes':
					$out[ $key ] = min( 10080, max( 0, (int) $raw ) );
					break;
				case 'retention_months':
					$out[ $key ] = min( 240, max( 1, max( 0, (int) $raw ) ) );
					break;
				case 'ip_retention_days':
					$out[ $key ] = min( 3650, max( 0, (int) $raw ) );
					break;
				case 'admin_notify':
				case 'customer_notify':
				case 'reminder_notify':
				case 'retention_enabled':
				case 'delete_on_uninstall':
					$out[ $key ] = empty( $raw ) ? 0 : 1;
					break;
				case 'privacy_url':
					$out[ $key ] = esc_url_raw( (string) $raw, array( 'http', 'https' ) );
					break;
				case 'required_fields':
					// Legacy (v1.0) key, still accepted for programmatic updates.
					$raw         = is_array( $raw ) ? array_map( 'sanitize_key', $raw ) : array();
					$out[ $key ] = array_values( array_intersect( array_keys( self::form_fields() ), $raw ) );
					if ( ! empty( $out['fields'] ) && is_array( $out['fields'] ) && ! in_array( 'fields', $keys, true ) ) {
						foreach ( $out['fields'] as &$wdlm_field ) {
							if ( is_array( $wdlm_field ) && isset( self::form_fields()[ $wdlm_field['key'] ?? '' ] ) ) {
								$wdlm_field['required'] = 'email' === $wdlm_field['key'] || in_array( $wdlm_field['key'], $out[ $key ], true );
							}
						}
						unset( $wdlm_field );
					}
					break;
				case 'services':
				case 'budgets':
				case 'contact_details':
				case 'form_intro':
				case 'consent_text':
					$out[ $key ] = sanitize_textarea_field( (string) $raw );
					break;
				case 'admin_template':
				case 'customer_template':
				case 'reminder_template':
					$out[ $key ] = wp_kses( (string) $raw, $allowed_html );
					break;
				default:
					$out[ $key ] = Security::header_safe( sanitize_text_field( (string) $raw ) );
			}
		}

		Stats::flush_cache();
		return $out;
	}

	/**
	 * HTML allowed in editable email templates.
	 *
	 * @return array<string,array<string,bool>>
	 */
	public static function email_allowed_html(): array {
		return array(
			'p'      => array( 'style' => true ),
			'br'     => array(),
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'u'      => array(),
			'a'      => array(
				'href'   => true,
				'style'  => true,
				'target' => true,
			),
			'ul'     => array(),
			'ol'     => array(),
			'li'     => array(),
			'h2'     => array( 'style' => true ),
			'h3'     => array( 'style' => true ),
			'hr'     => array(),
			'span'   => array( 'style' => true ),
			'div'    => array( 'style' => true ),
		);
	}
}
