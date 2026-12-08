<?php
/**
 * Form field builder configuration: core and custom fields, order,
 * labels, required flags and server-side sanitization of the config.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

defined( 'ABSPATH' ) || exit;

/**
 * The saved field list (`fields` inside the `wdlm_settings` option) is the
 * single source of truth for how the public form renders AND how the server
 * validates a submission.
 */
class Form_Fields {

	/**
	 * Maximum number of custom fields.
	 */
	public const MAX_CUSTOM = 20;

	/**
	 * Built-in fields. Each maps to a column of the leads table.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function core(): array {
		return array(
			'name'        => array(
				'type'   => 'text',
				'label'  => __( 'Full Name', 'wpdesigner-lead-manager' ),
				'max'    => 191,
				'width'  => 'half',
				'locked' => false,
			),
			'email'       => array(
				'type'   => 'email',
				'label'  => __( 'Email', 'wpdesigner-lead-manager' ),
				'max'    => 191,
				'width'  => 'half',
				'locked' => true, // Always shown and required: needed to reply.
			),
			'phone'       => array(
				'type'   => 'tel',
				'label'  => __( 'Phone', 'wpdesigner-lead-manager' ),
				'max'    => 50,
				'width'  => 'half',
				'locked' => false,
			),
			'business'    => array(
				'type'   => 'text',
				'label'  => __( 'Business Name', 'wpdesigner-lead-manager' ),
				'max'    => 191,
				'width'  => 'half',
				'locked' => false,
			),
			'service'     => array(
				'type'   => 'select',
				'label'  => __( 'Service Interested In', 'wpdesigner-lead-manager' ),
				'max'    => 191,
				'width'  => 'half',
				'locked' => false,
			),
			'budget'      => array(
				'type'   => 'select',
				'label'  => __( 'Budget Range', 'wpdesigner-lead-manager' ),
				'max'    => 100,
				'width'  => 'half',
				'locked' => false,
			),
			'description' => array(
				'type'   => 'textarea',
				'label'  => __( 'Project Description', 'wpdesigner-lead-manager' ),
				'max'    => 5000,
				'width'  => 'full',
				'locked' => false,
			),
			'consent'     => array(
				'type'   => 'consent',
				'label'  => __( 'Privacy Consent', 'wpdesigner-lead-manager' ),
				'max'    => 1,
				'width'  => 'full',
				'locked' => false,
			),
		);
	}

	/**
	 * Types available for custom fields.
	 *
	 * @return array<string,string>
	 */
	public static function custom_types(): array {
		return array(
			'text'     => __( 'Single line text', 'wpdesigner-lead-manager' ),
			'textarea' => __( 'Paragraph text', 'wpdesigner-lead-manager' ),
			'email'    => __( 'Email', 'wpdesigner-lead-manager' ),
			'tel'      => __( 'Phone', 'wpdesigner-lead-manager' ),
			'number'   => __( 'Number', 'wpdesigner-lead-manager' ),
			'url'      => __( 'Website URL', 'wpdesigner-lead-manager' ),
			'date'     => __( 'Date', 'wpdesigner-lead-manager' ),
			'select'   => __( 'Dropdown', 'wpdesigner-lead-manager' ),
			'radio'    => __( 'Radio buttons', 'wpdesigner-lead-manager' ),
			'checkbox' => __( 'Single checkbox', 'wpdesigner-lead-manager' ),
		);
	}

	/**
	 * Default configuration, built from the v1.0 settings so that existing
	 * sites keep exactly the same form after upgrading.
	 *
	 * @param array<string,mixed> $s Settings (without `fields`).
	 * @return array<int,array<string,mixed>>
	 */
	public static function default_config( array $s ): array {
		$required = isset( $s['required_fields'] ) && is_array( $s['required_fields'] ) ? $s['required_fields'] : array( 'name', 'email', 'description', 'consent' );
		$out      = array();
		foreach ( self::core() as $key => $def ) {
			$out[] = array(
				'key'         => $key,
				'type'        => $def['type'],
				'label'       => $def['label'],
				'placeholder' => '',
				'help'        => '',
				'required'    => 'email' === $key || in_array( $key, $required, true ),
				'enabled'     => true,
				'width'       => $def['width'],
				'options'     => array(),
			);
		}
		return $out;
	}

	/**
	 * The active configuration (saved, or derived from v1.0 settings).
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function config(): array {
		$s   = Settings::all();
		$cfg = isset( $s['fields'] ) && is_array( $s['fields'] ) && $s['fields'] ? $s['fields'] : self::default_config( $s );
		return self::normalize( $cfg, $s );
	}

	/**
	 * Fields that are shown on the form, in order. Select fields with no
	 * options are skipped (matches the v1.0 behaviour of hiding them).
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function enabled(): array {
		$out = array();
		foreach ( self::config() as $f ) {
			if ( ! $f['enabled'] ) {
				continue;
			}
			if ( in_array( $f['type'], array( 'select', 'radio' ), true ) && ! $f['options'] ) {
				continue;
			}
			$out[] = $f;
		}
		return $out;
	}

	/**
	 * Custom field definitions keyed by field key (enabled or not).
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function custom_definitions(): array {
		$out = array();
		foreach ( self::config() as $f ) {
			if ( ! isset( self::core()[ $f['key'] ] ) ) {
				$out[ $f['key'] ] = $f;
			}
		}
		return $out;
	}

	/**
	 * Fill in missing core fields, attach service/budget options from the
	 * dedicated settings and enforce invariants (email always on + required).
	 *
	 * @param array<int,mixed>    $cfg Config.
	 * @param array<string,mixed> $s   Settings.
	 * @return array<int,array<string,mixed>>
	 */
	public static function normalize( array $cfg, array $s ): array {
		$core = self::core();
		$seen = array();
		$out  = array();
		foreach ( $cfg as $f ) {
			if ( ! is_array( $f ) || empty( $f['key'] ) || isset( $seen[ $f['key'] ] ) ) {
				continue;
			}
			$key = (string) $f['key'];
			if ( ! isset( $core[ $key ] ) && ! self::is_custom_key( $key ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$type         = isset( $core[ $key ] ) ? $core[ $key ]['type'] : (string) ( $f['type'] ?? 'text' );
			if ( ! isset( $core[ $key ] ) && ! isset( self::custom_types()[ $type ] ) ) {
				$type = 'text';
			}
			$row = array(
				'key'         => $key,
				'type'        => $type,
				'label'       => (string) ( $f['label'] ?? '' ),
				'placeholder' => (string) ( $f['placeholder'] ?? '' ),
				'help'        => (string) ( $f['help'] ?? '' ),
				'required'    => ! empty( $f['required'] ),
				'enabled'     => ! array_key_exists( 'enabled', $f ) || ! empty( $f['enabled'] ),
				'width'       => in_array( $f['width'] ?? '', array( 'half', 'full' ), true ) ? $f['width'] : ( $core[ $key ]['width'] ?? 'half' ),
				'options'     => isset( $f['options'] ) && is_array( $f['options'] ) ? array_values( array_map( 'strval', $f['options'] ) ) : array(),
				'custom'      => ! isset( $core[ $key ] ),
			);
			if ( '' === trim( $row['label'] ) ) {
				$row['label'] = $core[ $key ]['label'] ?? $key;
			}
			$out[] = $row;
		}
		// Core fields missing from a saved config are appended (disabled), so
		// they can always be re-enabled from the builder.
		foreach ( $core as $key => $def ) {
			if ( ! isset( $seen[ $key ] ) ) {
				$out[] = array(
					'key'         => $key,
					'type'        => $def['type'],
					'label'       => $def['label'],
					'placeholder' => '',
					'help'        => '',
					'required'    => 'email' === $key,
					'enabled'     => 'email' === $key,
					'width'       => $def['width'],
					'options'     => array(),
					'custom'      => false,
				);
			}
		}
		foreach ( $out as &$row ) {
			if ( 'email' === $row['key'] ) {
				$row['enabled']  = true;
				$row['required'] = true;
			}
			if ( 'service' === $row['key'] ) {
				$row['options'] = self::lines( (string) ( $s['services'] ?? '' ) );
			}
			if ( 'budget' === $row['key'] ) {
				$row['options'] = self::lines( (string) ( $s['budgets'] ?? '' ) );
			}
		}
		unset( $row );
		return $out;
	}

	/**
	 * Whether a key is a valid custom field key.
	 *
	 * @param string $key Key.
	 */
	public static function is_custom_key( string $key ): bool {
		return (bool) preg_match( '/^cf_[a-z0-9_]{1,30}$/', $key );
	}

	/**
	 * Split newline text into unique trimmed lines.
	 *
	 * @param string $raw Raw text.
	 * @return string[]
	 */
	public static function lines( string $raw ): array {
		$lines = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $raw ) ?: array() ), 'strlen' );
		return array_values( array_unique( $lines ) );
	}

	/**
	 * Sanitize the builder submission.
	 *
	 * Returns the clean field list plus the derived legacy settings
	 * (`required_fields`, `services`, `budgets`) so older code paths and
	 * add-ons keep working.
	 *
	 * @param mixed $raw Raw `fields` input (list of rows, in display order).
	 * @return array{fields: array<int,array<string,mixed>>, required_fields: string[], services: ?string, budgets: ?string}
	 */
	public static function sanitize( $raw ): array {
		$core     = self::core();
		$types    = self::custom_types();
		$fields   = array();
		$seen     = array();
		$required = array();
		$services = null;
		$budgets  = null;
		$customs  = 0;

		if ( ! is_array( $raw ) ) {
			$raw = array();
		}
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$key = isset( $row['key'] ) ? sanitize_key( (string) $row['key'] ) : '';
			if ( '' === $key || isset( $seen[ $key ] ) ) {
				continue;
			}
			$is_core = isset( $core[ $key ] );
			if ( ! $is_core ) {
				if ( ! self::is_custom_key( $key ) || $customs >= self::MAX_CUSTOM ) {
					continue;
				}
				++$customs;
			}
			$type = $is_core ? $core[ $key ]['type'] : sanitize_key( (string) ( $row['type'] ?? 'text' ) );
			if ( ! $is_core && ! isset( $types[ $type ] ) ) {
				$type = 'text';
			}
			$label = mb_substr( sanitize_text_field( (string) ( $row['label'] ?? '' ) ), 0, 120 );
			if ( '' === $label ) {
				$label = $is_core ? $core[ $key ]['label'] : __( 'Untitled field', 'wpdesigner-lead-manager' );
			}
			$options     = array();
			$options_raw = isset( $row['options'] ) && is_scalar( $row['options'] ) ? sanitize_textarea_field( (string) $row['options'] ) : '';
			if ( in_array( $type, array( 'select', 'radio' ), true ) ) {
				$options = array_slice( array_map( static fn( $o ) => mb_substr( $o, 0, 191 ), self::lines( $options_raw ) ), 0, 100 );
			}
			$enabled      = 'email' === $key || ! empty( $row['enabled'] );
			$is_req       = 'email' === $key || ! empty( $row['required'] );
			$fields[]     = array(
				'key'         => $key,
				'type'        => $type,
				'label'       => $label,
				'placeholder' => mb_substr( sanitize_text_field( (string) ( $row['placeholder'] ?? '' ) ), 0, 191 ),
				'help'        => mb_substr( sanitize_text_field( (string) ( $row['help'] ?? '' ) ), 0, 300 ),
				'required'    => $is_req,
				'enabled'     => $enabled,
				'width'       => in_array( $row['width'] ?? '', array( 'half', 'full' ), true ) ? (string) $row['width'] : ( $is_core ? $core[ $key ]['width'] : 'half' ),
				'options'     => $is_core ? array() : $options,
			);
			$seen[ $key ] = true;
			if ( $is_core && $is_req ) {
				$required[] = $key;
			}
			if ( 'service' === $key ) {
				$services = implode( "\n", $options );
			}
			if ( 'budget' === $key ) {
				$budgets = implode( "\n", $options );
			}
		}

		// Email can never be removed.
		if ( ! isset( $seen['email'] ) ) {
			$fields[]   = array(
				'key'         => 'email',
				'type'        => 'email',
				'label'       => $core['email']['label'],
				'placeholder' => '',
				'help'        => '',
				'required'    => true,
				'enabled'     => true,
				'width'       => 'half',
				'options'     => array(),
			);
			$required[] = 'email';
		}

		return array(
			'fields'          => $fields,
			'required_fields' => array_values( array_unique( $required ) ),
			'services'        => $services,
			'budgets'         => $budgets,
		);
	}

	/**
	 * Sanitize and validate one custom field value from a submission.
	 *
	 * @param array<string,mixed> $f   Field definition.
	 * @param mixed               $raw Raw value.
	 * @return array{0:string,1:string} [clean value, error message or ''].
	 */
	public static function validate_custom( array $f, $raw ): array {
		$value = is_scalar( $raw ) ? (string) $raw : '';
		$err   = '';
		switch ( $f['type'] ) {
			case 'textarea':
				$value = mb_substr( sanitize_textarea_field( $value ), 0, 5000 );
				break;
			case 'email':
				$value = sanitize_email( $value );
				if ( '' !== $value && ! is_email( $value ) ) {
					$err = __( 'Please enter a valid email address.', 'wpdesigner-lead-manager' );
				}
				break;
			case 'tel':
				$value = mb_substr( sanitize_text_field( $value ), 0, 50 );
				if ( '' !== $value && ! preg_match( '/^[0-9+\-().\s]{5,50}$/', $value ) ) {
					$err = __( 'Please enter a valid phone number.', 'wpdesigner-lead-manager' );
				}
				break;
			case 'number':
				$value = trim( sanitize_text_field( $value ) );
				if ( '' !== $value && ( ! is_numeric( $value ) || strlen( $value ) > 30 ) ) {
					$err = __( 'Please enter a number.', 'wpdesigner-lead-manager' );
				}
				break;
			case 'url':
				$value = trim( sanitize_text_field( $value ) );
				if ( '' !== $value ) {
					if ( ! preg_match( '#^https?://#i', $value ) ) {
						$value = 'https://' . $value;
					}
					$clean = esc_url_raw( $value, array( 'http', 'https' ) );
					if ( '' === $clean || ! str_contains( (string) wp_parse_url( $clean, PHP_URL_HOST ), '.' ) ) {
						$err = __( 'Please enter a valid web address.', 'wpdesigner-lead-manager' );
					}
					$value = mb_substr( $clean, 0, 2048 );
				}
				break;
			case 'date':
				$value = trim( sanitize_text_field( $value ) );
				if ( '' !== $value ) {
					$d = \DateTimeImmutable::createFromFormat( '!Y-m-d', $value );
					if ( ! $d || $d->format( 'Y-m-d' ) !== $value ) {
						$err = __( 'Please enter a valid date.', 'wpdesigner-lead-manager' );
					}
				}
				break;
			case 'select':
			case 'radio':
				$value = sanitize_text_field( $value );
				if ( '' !== $value && ! in_array( $value, $f['options'], true ) ) {
					$err = __( 'Please choose an option from the list.', 'wpdesigner-lead-manager' );
				}
				break;
			case 'checkbox':
				$value = '' === $value || '0' === $value ? '' : '1';
				break;
			default:
				$value = mb_substr( sanitize_text_field( $value ), 0, 500 );
		}
		if ( '' === $err && ! empty( $f['required'] ) && '' === trim( $value ) ) {
			$err = 'checkbox' === $f['type']
				? __( 'Please tick this box to continue.', 'wpdesigner-lead-manager' )
				: __( 'This field is required.', 'wpdesigner-lead-manager' );
		}
		return array( $value, $err );
	}

	/**
	 * Human-readable value of a stored custom field.
	 *
	 * @param array<string,mixed> $item Stored item {label, value, type}.
	 */
	public static function display_value( array $item ): string {
		$v = (string) ( $item['value'] ?? '' );
		if ( 'checkbox' === ( $item['type'] ?? '' ) ) {
			return '1' === $v ? __( 'Yes', 'wpdesigner-lead-manager' ) : __( 'No', 'wpdesigner-lead-manager' );
		}
		return $v;
	}
}
