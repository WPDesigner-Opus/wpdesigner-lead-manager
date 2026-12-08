<?php
/**
 * Quick Add Lead modal.
 *
 * @package WPDesigner\LeadManager
 */

use WPDesigner\LeadManager\Admin\Admin;
use WPDesigner\LeadManager\Leads;
use WPDesigner\LeadManager\Settings;

defined( 'ABSPATH' ) || exit;
?>
<div class="wdlm-modal" id="wdlm-quick-add" role="dialog" aria-modal="true" aria-labelledby="wdlm-quick-add-title" hidden>
	<div class="wdlm-modal-backdrop" data-wdlm-modal-close></div>
	<div class="wdlm-modal-panel">
		<div class="wdlm-modal-head">
			<h3 id="wdlm-quick-add-title"><?php esc_html_e( 'Quick Add Lead', 'wpdesigner-lead-manager' ); ?></h3>
			<button type="button" class="wdlm-icon-btn" data-wdlm-modal-close aria-label="<?php esc_attr_e( 'Close', 'wpdesigner-lead-manager' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
		</div>
		<form data-wdlm-quick-add novalidate>
			<div class="wdlm-form-grid">
				<p><label for="wdlm-qa-name"><?php esc_html_e( 'Customer name', 'wpdesigner-lead-manager' ); ?> *</label><input id="wdlm-qa-name" name="name" type="text" required maxlength="191"></p>
				<p><label for="wdlm-qa-email"><?php esc_html_e( 'Email', 'wpdesigner-lead-manager' ); ?> *</label><input id="wdlm-qa-email" name="email" type="email" required maxlength="191"></p>
				<p><label for="wdlm-qa-phone"><?php esc_html_e( 'Phone', 'wpdesigner-lead-manager' ); ?></label><input id="wdlm-qa-phone" name="phone" type="tel" maxlength="50"></p>
				<p><label for="wdlm-qa-service"><?php esc_html_e( 'Service', 'wpdesigner-lead-manager' ); ?></label>
					<select id="wdlm-qa-service" name="service"><option value=""><?php esc_html_e( '— Select —', 'wpdesigner-lead-manager' ); ?></option><?php echo Admin::options( array_combine( Settings::lines( 'services' ), Settings::lines( 'services' ) ) ?: array(), '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></p>
				<p><label for="wdlm-qa-source"><?php esc_html_e( 'Source', 'wpdesigner-lead-manager' ); ?></label>
					<select id="wdlm-qa-source" name="source"><?php echo Admin::options( Leads::sources(), 'manual' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></p>
				<p><label for="wdlm-qa-priority"><?php esc_html_e( 'Priority', 'wpdesigner-lead-manager' ); ?></label>
					<select id="wdlm-qa-priority" name="priority"><?php echo Admin::options( Leads::priorities(), 'medium' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></p>
				<p class="wdlm-full"><label for="wdlm-qa-description"><?php esc_html_e( 'Project description', 'wpdesigner-lead-manager' ); ?></label><textarea id="wdlm-qa-description" name="description" rows="3"></textarea></p>
			</div>
			<p class="wdlm-form-error" role="alert" hidden></p>
			<div class="wdlm-modal-foot">
				<button type="button" class="wdlm-btn" data-wdlm-modal-close><?php esc_html_e( 'Cancel', 'wpdesigner-lead-manager' ); ?></button>
				<button type="submit" class="wdlm-btn wdlm-btn-primary"><?php esc_html_e( 'Save Lead', 'wpdesigner-lead-manager' ); ?></button>
			</div>
		</form>
	</div>
</div>
