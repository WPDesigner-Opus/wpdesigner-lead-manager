<?php
/**
 * Form field builder (Settings → Form Fields). Drag rows to reorder; every
 * change is saved through the Settings API and validated on the server.
 *
 * Expects $wdlm_name (field-name helper) from settings.php.
 *
 * @package WPDesigner\LeadManager
 */

use WPDesigner\LeadManager\Form_Fields;

defined( 'ABSPATH' ) || exit;

$wdlm_fb_types = Form_Fields::custom_types();
$wdlm_fb_core  = Form_Fields::core();

/**
 * Print one builder row.
 *
 * @param array<string,mixed> $f     Field (normalized).
 * @param string              $index Row index or the template token.
 */
$wdlm_fb_row = static function ( array $f, string $index ) use ( $wdlm_name, $wdlm_fb_types, $wdlm_fb_core ): void {
	$base      = $wdlm_name( 'fields' ) . '[' . $index . ']';
	$is_core   = isset( $wdlm_fb_core[ $f['key'] ] );
	$locked    = 'email' === $f['key'];
	$rid       = 'wdlm-fb-' . $f['key'];
	$type      = (string) $f['type'];
	$has_opts  = in_array( $type, array( 'select', 'radio' ), true );
	$type_text = $is_core ? __( 'Built-in', 'wpdesigner-lead-manager' ) : ( $wdlm_fb_types[ $type ] ?? $type );
	?>
	<li class="wdlm-fb-row<?php echo $f['enabled'] ? '' : ' is-disabled'; ?>" data-key="<?php echo esc_attr( $f['key'] ); ?>" data-custom="<?php echo $is_core ? '0' : '1'; ?>">
		<div class="wdlm-fb-bar">
			<span class="wdlm-fb-handle" draggable="true" title="<?php esc_attr_e( 'Drag to reorder', 'wpdesigner-lead-manager' ); ?>" aria-hidden="true"><span class="dashicons dashicons-move"></span></span>
			<span class="wdlm-fb-title">
				<strong class="wdlm-fb-label-text"><?php echo esc_html( $f['label'] ); ?></strong>
				<span class="wdlm-fb-type"><?php echo esc_html( $type_text ); ?></span>
			</span>
			<label class="wdlm-fb-toggle"><input type="checkbox" name="<?php echo esc_attr( $base . '[enabled]' ); ?>" value="1" data-fb="enabled" <?php checked( $f['enabled'] ); ?> <?php disabled( $locked ); ?>> <?php esc_html_e( 'Show', 'wpdesigner-lead-manager' ); ?></label>
			<label class="wdlm-fb-toggle"><input type="checkbox" name="<?php echo esc_attr( $base . '[required]' ); ?>" value="1" data-fb="required" <?php checked( $f['required'] ); ?> <?php disabled( $locked ); ?>> <?php esc_html_e( 'Required', 'wpdesigner-lead-manager' ); ?></label>
			<?php if ( $locked ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $base . '[enabled]' ); ?>" value="1">
				<input type="hidden" name="<?php echo esc_attr( $base . '[required]' ); ?>" value="1">
			<?php endif; ?>
			<span class="wdlm-fb-move">
				<button type="button" class="wdlm-icon-btn" data-fb-move="-1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: field label. */ __( 'Move %s up', 'wpdesigner-lead-manager' ), $f['label'] ) ); ?>"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>
				<button type="button" class="wdlm-icon-btn" data-fb-move="1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: field label. */ __( 'Move %s down', 'wpdesigner-lead-manager' ), $f['label'] ) ); ?>"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>
			</span>
			<button type="button" class="wdlm-icon-btn" data-fb-edit aria-expanded="false" aria-controls="<?php echo esc_attr( $rid ); ?>-panel" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: field label. */ __( 'Edit %s', 'wpdesigner-lead-manager' ), $f['label'] ) ); ?>"><span class="dashicons dashicons-edit" aria-hidden="true"></span></button>
		</div>
		<div class="wdlm-fb-panel" id="<?php echo esc_attr( $rid ); ?>-panel" hidden>
			<input type="hidden" name="<?php echo esc_attr( $base . '[key]' ); ?>" value="<?php echo esc_attr( $f['key'] ); ?>">
			<div class="wdlm-fb-grid">
				<p><label for="<?php echo esc_attr( $rid ); ?>-label"><?php esc_html_e( 'Label', 'wpdesigner-lead-manager' ); ?></label>
					<input type="text" id="<?php echo esc_attr( $rid ); ?>-label" class="widefat" data-fb="label" name="<?php echo esc_attr( $base . '[label]' ); ?>" value="<?php echo esc_attr( $f['label'] ); ?>" maxlength="120"></p>
				<?php if ( ! $is_core ) : ?>
					<p><label for="<?php echo esc_attr( $rid ); ?>-type"><?php esc_html_e( 'Field type', 'wpdesigner-lead-manager' ); ?></label>
						<select id="<?php echo esc_attr( $rid ); ?>-type" class="widefat" data-fb="type" name="<?php echo esc_attr( $base . '[type]' ); ?>">
							<?php foreach ( $wdlm_fb_types as $wdlm_t => $wdlm_t_label ) : ?>
								<option value="<?php echo esc_attr( $wdlm_t ); ?>" <?php selected( $type, $wdlm_t ); ?>><?php echo esc_html( $wdlm_t_label ); ?></option>
							<?php endforeach; ?>
						</select></p>
				<?php endif; ?>
				<?php if ( 'consent' !== $type ) : ?>
					<p class="wdlm-fb-ph"><label for="<?php echo esc_attr( $rid ); ?>-placeholder"><?php esc_html_e( 'Placeholder', 'wpdesigner-lead-manager' ); ?></label>
						<input type="text" id="<?php echo esc_attr( $rid ); ?>-placeholder" class="widefat" name="<?php echo esc_attr( $base . '[placeholder]' ); ?>" value="<?php echo esc_attr( $f['placeholder'] ); ?>" maxlength="191"></p>
				<?php endif; ?>
				<p><label for="<?php echo esc_attr( $rid ); ?>-help"><?php esc_html_e( 'Help text', 'wpdesigner-lead-manager' ); ?></label>
					<input type="text" id="<?php echo esc_attr( $rid ); ?>-help" class="widefat" name="<?php echo esc_attr( $base . '[help]' ); ?>" value="<?php echo esc_attr( $f['help'] ); ?>" maxlength="300"></p>
				<p><label for="<?php echo esc_attr( $rid ); ?>-width"><?php esc_html_e( 'Width', 'wpdesigner-lead-manager' ); ?></label>
					<select id="<?php echo esc_attr( $rid ); ?>-width" class="widefat" name="<?php echo esc_attr( $base . '[width]' ); ?>">
						<option value="half" <?php selected( $f['width'], 'half' ); ?>><?php esc_html_e( 'Half width', 'wpdesigner-lead-manager' ); ?></option>
						<option value="full" <?php selected( $f['width'], 'full' ); ?>><?php esc_html_e( 'Full width', 'wpdesigner-lead-manager' ); ?></option>
					</select></p>
				<p class="wdlm-fb-options wdlm-fb-span"<?php echo $has_opts ? '' : ' hidden'; ?>><label for="<?php echo esc_attr( $rid ); ?>-options"><?php esc_html_e( 'Options (one per line)', 'wpdesigner-lead-manager' ); ?></label>
					<textarea id="<?php echo esc_attr( $rid ); ?>-options" class="widefat" rows="5" name="<?php echo esc_attr( $base . '[options]' ); ?>"><?php echo esc_textarea( implode( "\n", $f['options'] ) ); ?></textarea>
					<?php if ( $is_core ) : ?>
						<span class="description"><?php esc_html_e( 'Leave empty to hide this field.', 'wpdesigner-lead-manager' ); ?></span>
					<?php endif; ?>
				</p>
				<?php if ( 'consent' === $type ) : ?>
					<p class="wdlm-fb-span description"><?php esc_html_e( 'The consent wording and privacy policy link are set on the Privacy tab.', 'wpdesigner-lead-manager' ); ?></p>
				<?php endif; ?>
				<?php if ( $locked ) : ?>
					<p class="wdlm-fb-span description"><?php esc_html_e( 'Email is always shown and required so you can reply.', 'wpdesigner-lead-manager' ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( ! $is_core ) : ?>
				<p class="wdlm-fb-remove"><button type="button" class="wdlm-btn wdlm-btn-danger" data-fb-remove><span class="dashicons dashicons-trash" aria-hidden="true"></span> <?php esc_html_e( 'Remove field', 'wpdesigner-lead-manager' ); ?></button>
				<span class="description"><?php esc_html_e( 'Answers already stored with leads are kept.', 'wpdesigner-lead-manager' ); ?></span></p>
			<?php endif; ?>
		</div>
	</li>
	<?php
};
?>
<div class="wdlm-fb" data-wdlm-field-builder data-max="<?php echo esc_attr( (string) Form_Fields::MAX_CUSTOM ); ?>">
	<div class="wdlm-fb-intro">
		<p><?php esc_html_e( 'Drag fields by the handle (or use the arrow buttons) to change their order on the form. Untick "Show" to hide a field, tick "Required" to make it mandatory, and use the pencil to change labels, placeholders and options. The server checks every submission against these settings.', 'wpdesigner-lead-manager' ); ?></p>
	</div>
	<ol class="wdlm-fb-list" data-fb-list aria-label="<?php esc_attr_e( 'Form fields', 'wpdesigner-lead-manager' ); ?>">
		<?php
		foreach ( Form_Fields::config() as $wdlm_i => $wdlm_field ) {
			$wdlm_fb_row( $wdlm_field, (string) $wdlm_i );
		}
		?>
	</ol>
	<p class="wdlm-fb-add">
		<button type="button" class="wdlm-btn" data-fb-add><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> <?php esc_html_e( 'Add custom field', 'wpdesigner-lead-manager' ); ?></button>
		<span class="description" data-fb-limit hidden><?php echo esc_html( sprintf( /* translators: %d: maximum number of custom fields. */ __( 'You can add up to %d custom fields.', 'wpdesigner-lead-manager' ), Form_Fields::MAX_CUSTOM ) ); ?></span>
	</p>
	<p class="wdlm-sr-only" aria-live="polite" data-fb-live></p>
	<template data-fb-template>
		<?php
		$wdlm_fb_row(
			array(
				'key'         => 'cf___KEY__',
				'type'        => 'text',
				'label'       => __( 'New field', 'wpdesigner-lead-manager' ),
				'placeholder' => '',
				'help'        => '',
				'required'    => false,
				'enabled'     => true,
				'width'       => 'half',
				'options'     => array(),
			),
			'__INDEX__'
		);
		?>
	</template>
</div>
