<?php
/**
 * Public-facing bootstrap.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager\Front;

defined( 'ABSPATH' ) || exit;

/**
 * Registers (but does not enqueue) frontend assets, the shortcode and the
 * AJAX form handler. Assets are enqueued only when the shortcode renders.
 */
class Frontend {

	/**
	 * Hooks.
	 */
	public function init(): void {
		add_action( 'init', array( $this, 'register_assets' ) );
		( new Shortcode() )->init();
		( new Form_Handler() )->init();
	}

	/**
	 * Register CSS/JS handles.
	 */
	public function register_assets(): void {
		wp_register_style( 'wdlm-form', WDLM_URL . 'public/assets/css/form.css', array(), WDLM_VERSION );
		wp_register_script(
			'wdlm-form',
			WDLM_URL . 'public/assets/js/form.js',
			array(),
			WDLM_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
}
