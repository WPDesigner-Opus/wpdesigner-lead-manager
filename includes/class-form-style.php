<?php
/**
 * Form appearance: color settings, presets and CSS custom properties.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

defined( 'ABSPATH' ) || exit;

/**
 * Every visual setting is turned into a CSS custom property on the form
 * wrapper, so no inline CSS rules or user CSS are ever printed.
 */
class Form_Style {

	/**
	 * Color settings: key => [CSS variable, default].
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	public static function colors(): array {
		return array(
			'form_bg'           => array( '--wdlm-form-bg', '#ffffff' ),
			'form_border_color' => array( '--wdlm-form-border', '#e2e8f0' ),
			'title_color'       => array( '--wdlm-title', '#0f172a' ),
			'text_color'        => array( '--wdlm-text', '#0f172a' ),
			'muted_color'       => array( '--wdlm-muted', '#64748b' ),
			'label_color'       => array( '--wdlm-label', '#0f172a' ),
			'input_bg'          => array( '--wdlm-input-bg', '#ffffff' ),
			'input_text'        => array( '--wdlm-input-text', '#0f172a' ),
			'input_border'      => array( '--wdlm-border', '#cbd5e1' ),
			'primary_color'     => array( '--wdlm-primary', '#2563eb' ),
			'button_color'      => array( '--wdlm-button', '#2563eb' ),
			'button_text_color' => array( '--wdlm-button-text', '#ffffff' ),
			'button_hover'      => array( '--wdlm-button-hover', '#1d4ed8' ),
			'button_hover_text' => array( '--wdlm-button-hover-text', '#ffffff' ),
			'error_color'       => array( '--wdlm-error', '#b91c1c' ),
		);
	}

	/**
	 * Translated labels for the color settings.
	 *
	 * @return array<string,string>
	 */
	public static function color_labels(): array {
		return array(
			'form_bg'           => __( 'Form background', 'wpdesigner-lead-manager' ),
			'form_border_color' => __( 'Form border', 'wpdesigner-lead-manager' ),
			'title_color'       => __( 'Title', 'wpdesigner-lead-manager' ),
			'text_color'        => __( 'Text', 'wpdesigner-lead-manager' ),
			'muted_color'       => __( 'Intro and help text', 'wpdesigner-lead-manager' ),
			'label_color'       => __( 'Field labels', 'wpdesigner-lead-manager' ),
			'input_bg'          => __( 'Input background', 'wpdesigner-lead-manager' ),
			'input_text'        => __( 'Input text', 'wpdesigner-lead-manager' ),
			'input_border'      => __( 'Input border', 'wpdesigner-lead-manager' ),
			'primary_color'     => __( 'Accent (focus ring, links, checkboxes)', 'wpdesigner-lead-manager' ),
			'button_color'      => __( 'Button background', 'wpdesigner-lead-manager' ),
			'button_text_color' => __( 'Button text', 'wpdesigner-lead-manager' ),
			'button_hover'      => __( 'Button hover background', 'wpdesigner-lead-manager' ),
			'button_hover_text' => __( 'Button hover text', 'wpdesigner-lead-manager' ),
			'error_color'       => __( 'Errors and required marker', 'wpdesigner-lead-manager' ),
		);
	}

	/**
	 * Layout settings with defaults and [min, max] for numbers.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function layout(): array {
		return array(
			'form_width'    => array(
				'default' => 720,
				'min'     => 280,
				'max'     => 1600,
			),
			'border_radius' => array(
				'default' => 10,
				'min'     => 0,
				'max'     => 40,
			),
			'input_radius'  => array(
				'default' => 6,
				'min'     => 0,
				'max'     => 30,
			),
			'button_radius' => array(
				'default' => 6,
				'min'     => 0,
				'max'     => 40,
			),
			'font_size'     => array(
				'default' => 16,
				'min'     => 12,
				'max'     => 22,
			),
			'form_padding'  => array(
				'default' => 32,
				'min'     => 0,
				'max'     => 80,
			),
		);
	}

	/**
	 * Choice settings: key => [allowed values, default].
	 *
	 * @return array<string,array{0:string[],1:string}>
	 */
	public static function choices(): array {
		return array(
			'form_columns'  => array( array( '1', '2' ), '2' ),
			'button_width'  => array( array( 'auto', 'full' ), 'auto' ),
			'button_align'  => array( array( 'left', 'center', 'right' ), 'left' ),
			'form_shadow'   => array( array( 'none', 'soft', 'strong' ), 'soft' ),
			'show_optional' => array( array( 'yes', 'no' ), 'yes' ),
		);
	}

	/**
	 * Built-in color presets.
	 *
	 * @return array<string,array{label:string,colors:array<string,string>}>
	 */
	public static function presets(): array {
		$base = array_map( static fn( $c ) => $c[1], self::colors() );
		return array(
			'default'  => array(
				'label'  => __( 'Classic Blue', 'wpdesigner-lead-manager' ),
				'colors' => $base,
			),
			'midnight' => array(
				'label'  => __( 'Midnight (dark)', 'wpdesigner-lead-manager' ),
				'colors' => array_merge(
					$base,
					array(
						'form_bg'           => '#0f172a',
						'form_border_color' => '#1e293b',
						'title_color'       => '#f8fafc',
						'text_color'        => '#e2e8f0',
						'muted_color'       => '#94a3b8',
						'label_color'       => '#e2e8f0',
						'input_bg'          => '#1e293b',
						'input_text'        => '#f8fafc',
						'input_border'      => '#334155',
						'primary_color'     => '#38bdf8',
						'button_color'      => '#38bdf8',
						'button_text_color' => '#0f172a',
						'button_hover'      => '#7dd3fc',
						'button_hover_text' => '#0f172a',
						'error_color'       => '#f87171',
					)
				),
			),
			'minimal'  => array(
				'label'  => __( 'Minimal Mono', 'wpdesigner-lead-manager' ),
				'colors' => array_merge(
					$base,
					array(
						'form_border_color' => '#e5e5e5',
						'title_color'       => '#111111',
						'text_color'        => '#262626',
						'muted_color'       => '#737373',
						'label_color'       => '#171717',
						'input_text'        => '#111111',
						'input_border'      => '#d4d4d4',
						'primary_color'     => '#111111',
						'button_color'      => '#111111',
						'button_text_color' => '#ffffff',
						'button_hover'      => '#404040',
						'button_hover_text' => '#ffffff',
					)
				),
			),
			'sunset'   => array(
				'label'  => __( 'Sunset Orange', 'wpdesigner-lead-manager' ),
				'colors' => array_merge(
					$base,
					array(
						'form_bg'           => '#fffaf5',
						'form_border_color' => '#fed7aa',
						'title_color'       => '#7c2d12',
						'text_color'        => '#431407',
						'muted_color'       => '#9a3412',
						'label_color'       => '#7c2d12',
						'input_border'      => '#fdba74',
						'input_text'        => '#431407',
						'primary_color'     => '#ea580c',
						'button_color'      => '#ea580c',
						'button_text_color' => '#ffffff',
						'button_hover'      => '#c2410c',
						'button_hover_text' => '#ffffff',
					)
				),
			),
			'forest'   => array(
				'label'  => __( 'Forest Green', 'wpdesigner-lead-manager' ),
				'colors' => array_merge(
					$base,
					array(
						'form_bg'           => '#f7fdf9',
						'form_border_color' => '#bbf7d0',
						'title_color'       => '#14532d',
						'text_color'        => '#052e16',
						'muted_color'       => '#3f6212',
						'label_color'       => '#14532d',
						'input_border'      => '#86efac',
						'input_text'        => '#052e16',
						'primary_color'     => '#15803d',
						'button_color'      => '#15803d',
						'button_text_color' => '#ffffff',
						'button_hover'      => '#166534',
						'button_hover_text' => '#ffffff',
					)
				),
			),
			'royal'    => array(
				'label'  => __( 'Royal Purple', 'wpdesigner-lead-manager' ),
				'colors' => array_merge(
					$base,
					array(
						'form_bg'           => '#faf5ff',
						'form_border_color' => '#e9d5ff',
						'title_color'       => '#3b0764',
						'text_color'        => '#1e1b4b',
						'muted_color'       => '#6b21a8',
						'label_color'       => '#3b0764',
						'input_border'      => '#d8b4fe',
						'input_text'        => '#1e1b4b',
						'primary_color'     => '#7e22ce',
						'button_color'      => '#7e22ce',
						'button_text_color' => '#ffffff',
						'button_hover'      => '#6b21a8',
						'button_hover_text' => '#ffffff',
					)
				),
			),
			'rose'     => array(
				'label'  => __( 'Rose', 'wpdesigner-lead-manager' ),
				'colors' => array_merge(
					$base,
					array(
						'form_bg'           => '#fff7f9',
						'form_border_color' => '#fecdd3',
						'title_color'       => '#881337',
						'text_color'        => '#4c0519',
						'muted_color'       => '#9f1239',
						'label_color'       => '#881337',
						'input_border'      => '#fda4af',
						'input_text'        => '#4c0519',
						'primary_color'     => '#e11d48',
						'button_color'      => '#e11d48',
						'button_text_color' => '#ffffff',
						'button_hover'      => '#be123c',
						'button_hover_text' => '#ffffff',
						'error_color'       => '#9f1239',
					)
				),
			),
		);
	}

	/**
	 * Defaults for every style setting.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		$out = array( 'style_preset' => 'default' );
		foreach ( self::colors() as $k => $c ) {
			$out[ $k ] = $c[1];
		}
		foreach ( self::layout() as $k => $l ) {
			$out[ $k ] = $l['default'];
		}
		foreach ( self::choices() as $k => $c ) {
			$out[ $k ] = $c[1];
		}
		return $out;
	}

	/**
	 * Sanitize one style setting. Returns null for unknown keys.
	 *
	 * @param string $key Key.
	 * @param mixed  $raw Raw value.
	 * @return mixed
	 */
	public static function sanitize_value( string $key, $raw ) {
		$d = self::defaults();
		if ( isset( self::colors()[ $key ] ) ) {
			$c = sanitize_hex_color( is_scalar( $raw ) ? (string) $raw : '' );
			return $c ? strtolower( $c ) : $d[ $key ];
		}
		if ( isset( self::layout()[ $key ] ) ) {
			$l = self::layout()[ $key ];
			return min( $l['max'], max( $l['min'], (int) $raw ) );
		}
		if ( isset( self::choices()[ $key ] ) ) {
			return in_array( (string) $raw, self::choices()[ $key ][0], true ) ? (string) $raw : self::choices()[ $key ][1];
		}
		if ( 'style_preset' === $key ) {
			$v = sanitize_key( (string) $raw );
			return isset( self::presets()[ $v ] ) || 'custom' === $v ? $v : 'custom';
		}
		return null;
	}

	/**
	 * All style keys.
	 *
	 * @return string[]
	 */
	public static function keys(): array {
		return array_keys( self::defaults() );
	}

	/**
	 * CSS custom properties for the form wrapper's style attribute.
	 *
	 * @param array<string,mixed> $s Settings.
	 */
	public static function css_vars( array $s ): string {
		$css = '';
		foreach ( self::colors() as $k => $c ) {
			$css .= $c[0] . ':' . self::sanitize_value( $k, $s[ $k ] ?? '' ) . ';';
		}
		$px = array(
			'form_width'    => '--wdlm-width',
			'border_radius' => '--wdlm-radius',
			'input_radius'  => '--wdlm-input-radius',
			'button_radius' => '--wdlm-button-radius',
			'font_size'     => '--wdlm-font-size',
			'form_padding'  => '--wdlm-padding',
		);
		foreach ( $px as $k => $var ) {
			$css .= $var . ':' . (int) self::sanitize_value( $k, $s[ $k ] ?? null ) . 'px;';
		}
		return $css;
	}

	/**
	 * Modifier classes for the wrapper.
	 *
	 * @param array<string,mixed> $s Settings.
	 * @return string[]
	 */
	public static function classes( array $s ): array {
		return array(
			'wdlm-cols-' . self::sanitize_value( 'form_columns', $s['form_columns'] ?? '' ),
			'wdlm-btn-' . self::sanitize_value( 'button_width', $s['button_width'] ?? '' ),
			'wdlm-align-' . self::sanitize_value( 'button_align', $s['button_align'] ?? '' ),
			'wdlm-shadow-' . self::sanitize_value( 'form_shadow', $s['form_shadow'] ?? '' ),
		);
	}
}
