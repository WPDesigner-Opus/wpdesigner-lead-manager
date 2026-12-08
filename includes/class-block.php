<?php
/**
 * "Lead Form" block for the block editor (server-rendered).
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

use WPDesigner\LeadManager\Front\Shortcode;

defined( 'ABSPATH' ) || exit;

/**
 * Registers a dynamic block that renders the same form as the shortcode.
 */
class Block {

	/**
	 * Hooks. Runs after the frontend assets are registered (priority 10).
	 */
	public function init(): void {
		add_action( 'init', array( $this, 'register' ), 20 );
	}

	/**
	 * Register the editor script and the block.
	 */
	public function register(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script(
			'wdlm-block-editor',
			WDLM_URL . 'blocks/lead-form/editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			WDLM_VERSION,
			true
		);
		wp_localize_script(
			'wdlm-block-editor',
			'wdlmBlock',
			array( 'presets' => wp_list_pluck( Form_Style::presets(), 'label' ) )
		);
		wp_set_script_translations( 'wdlm-block-editor', 'wpdesigner-lead-manager', WDLM_PATH . 'languages' );

		register_block_type(
			WDLM_PATH . 'blocks/lead-form',
			array( 'render_callback' => array( $this, 'render' ) )
		);
	}

	/**
	 * Render callback.
	 *
	 * @param array<string,mixed> $attributes Block attributes.
	 */
	public function render( $attributes ): string {
		$a    = is_array( $attributes ) ? $attributes : array();
		$atts = array(
			'show_title' => empty( $a['showTitle'] ) && isset( $a['showTitle'] ) ? 'no' : 'yes',
			'show_intro' => empty( $a['showIntro'] ) && isset( $a['showIntro'] ) ? 'no' : 'yes',
			'preset'     => isset( $a['preset'] ) ? sanitize_key( (string) $a['preset'] ) : '',
		);
		if ( ! empty( $a['title'] ) ) {
			$atts['title'] = sanitize_text_field( (string) $a['title'] );
		}
		if ( ! empty( $a['buttonText'] ) ) {
			$atts['button_text'] = sanitize_text_field( (string) $a['buttonText'] );
		}
		// Wrapper attributes exist only while WordPress renders a block (not when called directly).
		$wrapper = function_exists( 'get_block_wrapper_attributes' ) && class_exists( '\WP_Block_Supports' ) && ! empty( \WP_Block_Supports::$block_to_render )
			? get_block_wrapper_attributes()
			: 'class="wp-block-wpdesigner-lead-manager-lead-form"';
		return '<div ' . $wrapper . '>' . ( new Shortcode() )->render( $atts ) . '</div>'; // get_block_wrapper_attributes() output is escaped by core.
	}
}
