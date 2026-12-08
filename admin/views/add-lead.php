<?php
/**
 * Add / Edit lead view.
 *
 * @package WPDesigner\LeadManager
 *
 * @var array<string,mixed>|null $lead Provided by Admin::render() when editing.
 */

use WPDesigner\LeadManager\Admin\Admin;
use WPDesigner\LeadManager\Leads;
use WPDesigner\LeadManager\Settings;

defined( 'ABSPATH' ) || exit;

$wdlm_editing = is_array( $lead );
$wdlm_values  = $wdlm_editing ? $lead : array(
	'name'          => '',
	'email'         => '',
	'phone'         => '',
	'business_name' => '',
	'service'       => '',
	'budget'        => '',
	'description'   => '',
	'source'        => 'manual',
	'status'        => (string) Settings::get( 'default_status', 'new' ),
	'priority'      => 'medium',
	'assigned_to'   => get_current_user_id(),
	'consent'       => 0,
);

// Re-display values and errors after a failed save.
$wdlm_errors = array();
$wdlm_flash  = get_transient( 'wdlm_form_errors_' . get_current_user_id() );
if ( is_array( $wdlm_flash ) ) {
	delete_transient( 'wdlm_form_errors_' . get_current_user_id() );
	$wdlm_errors = (array) ( $wdlm_flash['errors'] ?? array() );
	$wdlm_values = array_merge( $wdlm_values, (array) ( $wdlm_flash['data'] ?? array() ) );
}

$wdlm_services = Settings::lines( 'services' );
if ( $wdlm_values['service'] && ! in_array( $wdlm_values['service'], $wdlm_services, true ) ) {
	$wdlm_services[] = (string) $wdlm_values['service'];
}
$wdlm_budgets = Settings::lines( 'budgets' );
if ( $wdlm_values['budget'] && ! in_array( $wdlm_values['budget'], $wdlm_budgets, true ) ) {
	$wdlm_budgets[] = (string) $wdlm_values['budget'];
}

if ( $wdlm_editing ) {
	$wdlm_back = '<a class="wdlm-btn wdlm-btn-ghost" href="' . esc_url( admin_url( 'admin.php?page=wdlm-leads&action=view&lead_id=' . (int) $lead['id'] ) ) . '"><span class="dashicons dashicons-arrow-left-alt" aria-hidden="true"></span> ' . esc_html__( 'Back to lead', 'wpdesigner-lead-manager' ) . '</a>';
	/* translators: %s: lead name. */
	Admin::header( sprintf( __( 'Edit Lead: %s', 'wpdesigner-lead-manager' ), $lead['name'] ), __( 'Changes are recorded in the activity timeline.', 'wpdesigner-lead-manager' ), $wdlm_back );
} else {
	Admin::header( __( 'Add New Lead', 'wpdesigner-lead-manager' ), __( 'Record an enquiry received by phone, email or in person.', 'wpdesigner-lead-manager' ) );
}
?>

<?php if ( $wdlm_errors ) : ?>
	<div class="wdlm-alert wdlm-alert-error" role="alert">
		<ul>
			<?php foreach ( $wdlm_errors as $wdlm_e ) : ?>
				<li><?php echo esc_html( $wdlm_e ); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wdlm-lead-form" novalidate>
	<input type="hidden" name="action" value="wdlm_save_lead">
	<?php wp_nonce_field( 'wdlm_save_lead', 'wdlm_nonce' ); ?>
	<?php if ( $wdlm_editing ) : ?>
		<input type="hidden" name="lead_id" value="<?php echo esc_attr( (string) (int) $lead['id'] ); ?>">
	<?php endif; ?>

	<div class="wdlm-grid-2">
		<section class="wdlm-card">
			<div class="wdlm-card-head"><h3><?php esc_html_e( 'Customer & contact', 'wpdesigner-lead-manager' ); ?></h3></div>
			<div class="wdlm-form-grid">
				<p><label for="wdlm-name"><?php esc_html_e( 'Customer name', 'wpdesigner-lead-manager' ); ?> <span class="wdlm-req">*</span></label>
					<input type="text" id="wdlm-name" name="name" required maxlength="191" value="<?php echo esc_attr( (string) $wdlm_values['name'] ); ?>"></p>
				<p><label for="wdlm-email"><?php esc_html_e( 'Email', 'wpdesigner-lead-manager' ); ?> <span class="wdlm-req">*</span></label>
					<input type="email" id="wdlm-email" name="email" required maxlength="191" value="<?php echo esc_attr( (string) $wdlm_values['email'] ); ?>"></p>
				<p><label for="wdlm-phone"><?php esc_html_e( 'Phone', 'wpdesigner-lead-manager' ); ?></label>
					<input type="tel" id="wdlm-phone" name="phone" maxlength="50" value="<?php echo esc_attr( (string) $wdlm_values['phone'] ); ?>"></p>
				<p><label for="wdlm-business"><?php esc_html_e( 'Business name', 'wpdesigner-lead-manager' ); ?></label>
					<input type="text" id="wdlm-business" name="business_name" maxlength="191" value="<?php echo esc_attr( (string) $wdlm_values['business_name'] ); ?>"></p>
				<p class="wdlm-full wdlm-checkbox-row"><label><input type="checkbox" name="consent" value="1" <?php checked( ! empty( $wdlm_values['consent'] ) ); ?>> <?php esc_html_e( 'Customer has given privacy consent', 'wpdesigner-lead-manager' ); ?></label></p>
			</div>
		</section>

		<section class="wdlm-card">
			<div class="wdlm-card-head"><h3><?php esc_html_e( 'Pipeline', 'wpdesigner-lead-manager' ); ?></h3></div>
			<div class="wdlm-form-grid">
				<p><label for="wdlm-status"><?php esc_html_e( 'Status', 'wpdesigner-lead-manager' ); ?></label>
					<select id="wdlm-status" name="status"><?php echo Admin::options( Leads::statuses(), (string) $wdlm_values['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></p>
				<p><label for="wdlm-priority"><?php esc_html_e( 'Priority', 'wpdesigner-lead-manager' ); ?></label>
					<select id="wdlm-priority" name="priority"><?php echo Admin::options( Leads::priorities(), (string) $wdlm_values['priority'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></p>
				<p><label for="wdlm-source"><?php esc_html_e( 'Lead source', 'wpdesigner-lead-manager' ); ?></label>
					<select id="wdlm-source" name="source"><?php echo Admin::options( Leads::sources(), (string) $wdlm_values['source'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></p>
				<p><label for="wdlm-assigned"><?php esc_html_e( 'Assigned to', 'wpdesigner-lead-manager' ); ?></label>
					<select id="wdlm-assigned" name="assigned_to"><?php echo Admin::options( Admin::user_options(), (string) (int) $wdlm_values['assigned_to'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></p>
			</div>
		</section>

		<section class="wdlm-card wdlm-span-2">
			<div class="wdlm-card-head"><h3><?php esc_html_e( 'Project requirements', 'wpdesigner-lead-manager' ); ?></h3></div>
			<div class="wdlm-form-grid">
				<p><label for="wdlm-service"><?php esc_html_e( 'Service', 'wpdesigner-lead-manager' ); ?></label>
					<select id="wdlm-service" name="service"><option value=""><?php esc_html_e( '— Select —', 'wpdesigner-lead-manager' ); ?></option><?php echo Admin::options( array_combine( $wdlm_services, $wdlm_services ) ?: array(), (string) $wdlm_values['service'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></p>
				<p><label for="wdlm-budget"><?php esc_html_e( 'Budget', 'wpdesigner-lead-manager' ); ?></label>
					<select id="wdlm-budget" name="budget"><option value=""><?php esc_html_e( '— Select —', 'wpdesigner-lead-manager' ); ?></option><?php echo Admin::options( array_combine( $wdlm_budgets, $wdlm_budgets ) ?: array(), (string) $wdlm_values['budget'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></p>
				<p class="wdlm-full"><label for="wdlm-description"><?php esc_html_e( 'Project description', 'wpdesigner-lead-manager' ); ?></label>
					<textarea id="wdlm-description" name="description" rows="6" maxlength="10000"><?php echo esc_textarea( (string) $wdlm_values['description'] ); ?></textarea></p>
			</div>
		</section>
	</div>

	<div class="wdlm-form-actions">
		<button type="submit" class="wdlm-btn wdlm-btn-primary"><?php echo $wdlm_editing ? esc_html__( 'Update Lead', 'wpdesigner-lead-manager' ) : esc_html__( 'Create Lead', 'wpdesigner-lead-manager' ); ?></button>
		<a class="wdlm-btn wdlm-btn-ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=wdlm-leads' ) ); ?>"><?php esc_html_e( 'Cancel', 'wpdesigner-lead-manager' ); ?></a>
	</div>
</form>
