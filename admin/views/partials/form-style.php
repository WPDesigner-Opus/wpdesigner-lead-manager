<?php
/**
 * Form style settings (Settings → Form Style) with presets and a live preview.
 *
 * Expects $wdlm_name and $wdlm_s from settings.php.
 *
 * @package WPDesigner\LeadManager
 */

use WPDesigner\LeadManager\Form_Style;
use WPDesigner\LeadManager\Front\Shortcode;

defined( 'ABSPATH' ) || exit;

$wdlm_colors  = Form_Style::colors();
$wdlm_clabels = Form_Style::color_labels();
$wdlm_layout  = Form_Style::layout();
$wdlm_presets = Form_Style::presets();
$wdlm_vars    = array();
foreach ( $wdlm_colors as $wdlm_k => $wdlm_c ) {
	$wdlm_vars[ $wdlm_k ] = $wdlm_c[0];
}
$wdlm_layout_labels = array(
	'form_width'    => __( 'Maximum form width (px)', 'wpdesigner-lead-manager' ),
	'border_radius' => __( 'Form corner radius (px)', 'wpdesigner-lead-manager' ),
	'input_radius'  => __( 'Input corner radius (px)', 'wpdesigner-lead-manager' ),
	'button_radius' => __( 'Button corner radius (px)', 'wpdesigner-lead-manager' ),
	'font_size'     => __( 'Base font size (px)', 'wpdesigner-lead-manager' ),
	'form_padding'  => __( 'Inner padding (px)', 'wpdesigner-lead-manager' ),
);
$wdlm_layout_vars   = array(
	'form_width'    => '--wdlm-width',
	'border_radius' => '--wdlm-radius',
	'input_radius'  => '--wdlm-input-radius',
	'button_radius' => '--wdlm-button-radius',
	'font_size'     => '--wdlm-font-size',
	'form_padding'  => '--wdlm-padding',
);
$wdlm_choice_ui     = array(
	'form_columns'  => array(
		__( 'Columns', 'wpdesigner-lead-manager' ),
		array(
			'2' => __( 'Two columns (half-width fields side by side)', 'wpdesigner-lead-manager' ),
			'1' => __( 'One column (every field full width)', 'wpdesigner-lead-manager' ),
		),
	),
	'button_width'  => array(
		__( 'Button width', 'wpdesigner-lead-manager' ),
		array(
			'auto' => __( 'Fit text', 'wpdesigner-lead-manager' ),
			'full' => __( 'Full width', 'wpdesigner-lead-manager' ),
		),
	),
	'button_align'  => array(
		__( 'Button alignment', 'wpdesigner-lead-manager' ),
		array(
			'left'   => __( 'Left', 'wpdesigner-lead-manager' ),
			'center' => __( 'Center', 'wpdesigner-lead-manager' ),
			'right'  => __( 'Right', 'wpdesigner-lead-manager' ),
		),
	),
	'form_shadow'   => array(
		__( 'Shadow', 'wpdesigner-lead-manager' ),
		array(
			'none'   => __( 'None', 'wpdesigner-lead-manager' ),
			'soft'   => __( 'Soft', 'wpdesigner-lead-manager' ),
			'strong' => __( 'Strong', 'wpdesigner-lead-manager' ),
		),
	),
	'show_optional' => array(
		__( '"(optional)" tag', 'wpdesigner-lead-manager' ),
		array(
			'yes' => __( 'Show next to optional fields', 'wpdesigner-lead-manager' ),
			'no'  => __( 'Hide', 'wpdesigner-lead-manager' ),
		),
	),
);
$wdlm_choice_class  = array(
	'form_columns' => 'wdlm-cols-',
	'button_width' => 'wdlm-btn-',
	'button_align' => 'wdlm-align-',
	'form_shadow'  => 'wdlm-shadow-',
);
?>
<div class="wdlm-style" data-wdlm-style data-presets="<?php echo esc_attr( (string) wp_json_encode( wp_list_pluck( $wdlm_presets, 'colors' ) ) ); ?>" data-vars="<?php echo esc_attr( (string) wp_json_encode( $wdlm_vars ) ); ?>">
	<div class="wdlm-style-controls">
		<fieldset class="wdlm-style-group">
			<legend><?php esc_html_e( 'Color presets', 'wpdesigner-lead-manager' ); ?></legend>
			<p class="description"><?php esc_html_e( 'Pick a preset to fill in all colors, then fine-tune any color below. Changes show in the preview straight away; click Save Settings to publish them.', 'wpdesigner-lead-manager' ); ?></p>
			<div class="wdlm-presets">
				<?php foreach ( $wdlm_presets as $wdlm_pk => $wdlm_p ) : ?>
					<label class="wdlm-preset">
						<input type="radio" name="<?php echo esc_attr( $wdlm_name( 'style_preset' ) ); ?>" value="<?php echo esc_attr( $wdlm_pk ); ?>" <?php checked( $wdlm_s['style_preset'], $wdlm_pk ); ?> data-preset>
						<span class="wdlm-preset-swatch" aria-hidden="true">
							<span style="background:<?php echo esc_attr( $wdlm_p['colors']['form_bg'] ); ?>"></span>
							<span style="background:<?php echo esc_attr( $wdlm_p['colors']['label_color'] ); ?>"></span>
							<span style="background:<?php echo esc_attr( $wdlm_p['colors']['input_border'] ); ?>"></span>
							<span style="background:<?php echo esc_attr( $wdlm_p['colors']['button_color'] ); ?>"></span>
						</span>
						<span class="wdlm-preset-name"><?php echo esc_html( $wdlm_p['label'] ); ?></span>
					</label>
				<?php endforeach; ?>
				<label class="wdlm-preset">
					<input type="radio" name="<?php echo esc_attr( $wdlm_name( 'style_preset' ) ); ?>" value="custom" <?php checked( $wdlm_s['style_preset'], 'custom' ); ?> data-preset-custom>
					<span class="wdlm-preset-swatch wdlm-preset-custom" aria-hidden="true"><span class="dashicons dashicons-art"></span></span>
					<span class="wdlm-preset-name"><?php esc_html_e( 'Custom', 'wpdesigner-lead-manager' ); ?></span>
				</label>
			</div>
		</fieldset>

		<fieldset class="wdlm-style-group">
			<legend><?php esc_html_e( 'Colors', 'wpdesigner-lead-manager' ); ?></legend>
			<div class="wdlm-color-grid">
				<?php foreach ( $wdlm_colors as $wdlm_k => $wdlm_c ) : ?>
					<p class="wdlm-color">
						<input type="color" id="wdlm-<?php echo esc_attr( $wdlm_k ); ?>" name="<?php echo esc_attr( $wdlm_name( $wdlm_k ) ); ?>" value="<?php echo esc_attr( Form_Style::sanitize_value( $wdlm_k, $wdlm_s[ $wdlm_k ] ?? '' ) ); ?>" data-color="<?php echo esc_attr( $wdlm_k ); ?>">
						<label for="wdlm-<?php echo esc_attr( $wdlm_k ); ?>"><?php echo esc_html( $wdlm_clabels[ $wdlm_k ] ); ?></label>
					</p>
				<?php endforeach; ?>
			</div>
			<p class="wdlm-contrast" data-contrast hidden></p>
		</fieldset>

		<fieldset class="wdlm-style-group">
			<legend><?php esc_html_e( 'Layout', 'wpdesigner-lead-manager' ); ?></legend>
			<div class="wdlm-layout-grid">
				<?php foreach ( $wdlm_layout as $wdlm_k => $wdlm_l ) : ?>
					<p><label for="wdlm-<?php echo esc_attr( $wdlm_k ); ?>"><?php echo esc_html( $wdlm_layout_labels[ $wdlm_k ] ); ?></label>
						<input type="number" class="small-text" id="wdlm-<?php echo esc_attr( $wdlm_k ); ?>" min="<?php echo esc_attr( (string) $wdlm_l['min'] ); ?>" max="<?php echo esc_attr( (string) $wdlm_l['max'] ); ?>" name="<?php echo esc_attr( $wdlm_name( $wdlm_k ) ); ?>" value="<?php echo esc_attr( (string) Form_Style::sanitize_value( $wdlm_k, $wdlm_s[ $wdlm_k ] ?? null ) ); ?>" data-var="<?php echo esc_attr( $wdlm_layout_vars[ $wdlm_k ] ); ?>"></p>
				<?php endforeach; ?>
				<?php foreach ( $wdlm_choice_ui as $wdlm_k => $wdlm_ui ) : ?>
					<p><label for="wdlm-<?php echo esc_attr( $wdlm_k ); ?>"><?php echo esc_html( $wdlm_ui[0] ); ?></label>
						<select id="wdlm-<?php echo esc_attr( $wdlm_k ); ?>" name="<?php echo esc_attr( $wdlm_name( $wdlm_k ) ); ?>"<?php echo isset( $wdlm_choice_class[ $wdlm_k ] ) ? ' data-class-prefix="' . esc_attr( $wdlm_choice_class[ $wdlm_k ] ) . '"' : ''; ?>>
							<?php foreach ( $wdlm_ui[1] as $wdlm_v => $wdlm_vl ) : ?>
								<option value="<?php echo esc_attr( (string) $wdlm_v ); ?>" <?php selected( (string) Form_Style::sanitize_value( $wdlm_k, $wdlm_s[ $wdlm_k ] ?? '' ), (string) $wdlm_v ); ?>><?php echo esc_html( $wdlm_vl ); ?></option>
							<?php endforeach; ?>
						</select></p>
				<?php endforeach; ?>
			</div>
			<p class="description">
			<?php
			echo wp_kses(
				sprintf(
					/* translators: %s: example shortcode. */
					__( 'Use a different preset on one page with %s. The block editor\'s Lead Form block has the same option.', 'wpdesigner-lead-manager' ),
					'<code>[wpdesigner_lead_form preset="midnight"]</code>'
				),
				array( 'code' => array() )
			);
			?>
			</p>
		</fieldset>
	</div>

	<div class="wdlm-style-preview">
		<h3><?php esc_html_e( 'Live preview', 'wpdesigner-lead-manager' ); ?></h3>
		<div class="wdlm-preview-frame" data-preview inert>
			<?php
			// The preview sits inside the settings form, so it must not contain a
			// nested <form> or any named inputs (they would be posted with the
			// settings). It is inert and its script is not loaded.
			$wdlm_preview = ( new Shortcode() )->render( array() );
			$wdlm_preview = (string) preg_replace( '/<form\b/', '<div', $wdlm_preview );
			$wdlm_preview = str_replace( '</form>', '</div>', $wdlm_preview );
			$wdlm_preview = (string) preg_replace( '/\s(name|id|for|aria-required|maxlength)="[^"]*"/', '', $wdlm_preview );
			$wdlm_preview = (string) preg_replace( '/\srequired(?=[\s>])/', '', $wdlm_preview );
			$wdlm_preview = str_replace( 'type="submit"', 'type="button" tabindex="-1"', $wdlm_preview );
			$wdlm_preview = (string) preg_replace( '/<input type="hidden"[^>]*>/', '', $wdlm_preview );
			echo $wdlm_preview; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Shortcode::render() escapes all output; only attributes are removed here.
			wp_dequeue_script( 'wdlm-form' );
			?>
		</div>
	</div>
</div>
