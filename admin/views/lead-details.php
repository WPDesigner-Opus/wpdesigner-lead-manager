<?php
/**
 * Lead details view.
 *
 * @package WPDesigner\LeadManager
 *
 * @var array<string,mixed> $lead Provided by Admin::render().
 */

use WPDesigner\LeadManager\Activities;
use WPDesigner\LeadManager\Admin\Admin;
use WPDesigner\LeadManager\Followups;
use WPDesigner\LeadManager\Form_Fields;
use WPDesigner\LeadManager\Leads;
use WPDesigner\LeadManager\Notes;
use WPDesigner\LeadManager\Security;

defined( 'ABSPATH' ) || exit;

$wdlm_id      = (int) $lead['id'];
$wdlm_initial = array(
	'leadId'     => $wdlm_id,
	'notes'      => array_map( array( Notes::class, 'present' ), Notes::for_lead( $wdlm_id ) ),
	'activities' => array_map( array( Activities::class, 'present' ), Activities::for_lead( $wdlm_id ) ),
	'followups'  => array_map(
		array( Followups::class, 'present' ),
		Followups::query(
			array(
				'view'     => 'all',
				'lead_id'  => $wdlm_id,
				'per_page' => 100,
			)
		)['items']
	),
);
$wdlm_users   = Admin::user_options();
$wdlm_action  = static fn( string $do ) => wp_nonce_url( admin_url( 'admin-post.php?action=wdlm_lead_action&do=' . $do . '&lead_id=' . $wdlm_id ), 'wdlm_lead_action_' . $wdlm_id );

$wdlm_buttons  = '<a class="wdlm-btn wdlm-btn-ghost" href="' . esc_url( admin_url( 'admin.php?page=wdlm-leads' ) ) . '"><span class="dashicons dashicons-arrow-left-alt" aria-hidden="true"></span> ' . esc_html__( 'All leads', 'wpdesigner-lead-manager' ) . '</a>';
$wdlm_buttons .= ' <a class="wdlm-btn" href="' . esc_url( admin_url( 'admin.php?page=wdlm-leads&action=edit&lead_id=' . $wdlm_id ) ) . '"><span class="dashicons dashicons-edit" aria-hidden="true"></span> ' . esc_html__( 'Edit', 'wpdesigner-lead-manager' ) . '</a>';
if ( $lead['is_archived'] ) {
	$wdlm_buttons .= ' <a class="wdlm-btn" href="' . esc_url( $wdlm_action( 'restore' ) ) . '">' . esc_html__( 'Restore', 'wpdesigner-lead-manager' ) . '</a>';
} else {
	$wdlm_buttons .= ' <a class="wdlm-btn" href="' . esc_url( $wdlm_action( 'archive' ) ) . '" data-wdlm-confirm="archive"><span class="dashicons dashicons-archive" aria-hidden="true"></span> ' . esc_html__( 'Archive', 'wpdesigner-lead-manager' ) . '</a>';
}
if ( current_user_can( Security::CAP_DELETE ) ) {
	$wdlm_buttons .= ' <a class="wdlm-btn wdlm-btn-danger" href="' . esc_url( $wdlm_action( 'delete' ) ) . '" data-wdlm-confirm="delete"><span class="dashicons dashicons-trash" aria-hidden="true"></span> ' . esc_html__( 'Delete', 'wpdesigner-lead-manager' ) . '</a>';
}

Admin::header(
	(string) $lead['name'],
	/* translators: 1: lead ID, 2: created date. */
	sprintf( __( 'Lead #%1$d · created %2$s', 'wpdesigner-lead-manager' ), $wdlm_id, Leads::format_date( $lead['created_at'] ) ),
	$wdlm_buttons
);
?>

<?php if ( $lead['is_archived'] ) : ?>
	<div class="wdlm-alert wdlm-alert-info"><?php esc_html_e( 'This lead is archived. It is hidden from the active lead list but still counted in reports.', 'wpdesigner-lead-manager' ); ?></div>
<?php endif; ?>

<div class="wdlm-details" data-wdlm-lead="<?php echo esc_attr( (string) $wdlm_id ); ?>">
	<div class="wdlm-details-main">
		<section class="wdlm-card wdlm-quickbar" aria-label="<?php esc_attr_e( 'Quick update', 'wpdesigner-lead-manager' ); ?>">
			<div>
				<label for="wdlm-q-status"><?php esc_html_e( 'Status', 'wpdesigner-lead-manager' ); ?></label>
				<select id="wdlm-q-status" data-wdlm-quick="status"><?php echo Admin::options( Leads::statuses(), (string) $lead['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
			</div>
			<div>
				<label for="wdlm-q-priority"><?php esc_html_e( 'Priority', 'wpdesigner-lead-manager' ); ?></label>
				<select id="wdlm-q-priority" data-wdlm-quick="priority"><?php echo Admin::options( Leads::priorities(), (string) $lead['priority'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
			</div>
			<div>
				<label for="wdlm-q-assigned"><?php esc_html_e( 'Assigned to', 'wpdesigner-lead-manager' ); ?></label>
				<select id="wdlm-q-assigned" data-wdlm-quick="assigned_to"><?php echo Admin::options( $wdlm_users, (string) (int) $lead['assigned_to'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
			</div>
		</section>

		<div class="wdlm-grid-2">
			<section class="wdlm-card">
				<div class="wdlm-card-head"><h3><?php esc_html_e( 'Customer information', 'wpdesigner-lead-manager' ); ?></h3></div>
				<dl class="wdlm-dl">
					<dt><?php esc_html_e( 'Name', 'wpdesigner-lead-manager' ); ?></dt><dd><?php echo esc_html( (string) $lead['name'] ); ?></dd>
					<dt><?php esc_html_e( 'Business', 'wpdesigner-lead-manager' ); ?></dt><dd><?php echo esc_html( $lead['business_name'] ? (string) $lead['business_name'] : '—' ); ?></dd>
					<dt><?php esc_html_e( 'Consent', 'wpdesigner-lead-manager' ); ?></dt><dd><?php echo $lead['consent'] ? esc_html( sprintf( /* translators: %s: date */ __( 'Given (%s)', 'wpdesigner-lead-manager' ), Leads::format_date( $lead['consent_at'] ) ) ) : esc_html__( 'Not recorded', 'wpdesigner-lead-manager' ); ?></dd>
					<dt><?php esc_html_e( 'Source', 'wpdesigner-lead-manager' ); ?></dt><dd><?php echo esc_html( Leads::label( 'source', (string) $lead['source'] ) ); ?></dd>
					<?php if ( $lead['page_url'] ) : ?>
						<dt><?php esc_html_e( 'Submitted from', 'wpdesigner-lead-manager' ); ?></dt><dd class="wdlm-break"><a href="<?php echo esc_url( (string) $lead['page_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( (string) $lead['page_url'] ); ?></a></dd>
					<?php endif; ?>
					<?php if ( $lead['referrer'] ) : ?>
						<dt><?php esc_html_e( 'Referrer', 'wpdesigner-lead-manager' ); ?></dt><dd class="wdlm-break"><?php echo esc_html( (string) $lead['referrer'] ); ?></dd>
					<?php endif; ?>
					<dt><?php esc_html_e( 'Last updated', 'wpdesigner-lead-manager' ); ?></dt><dd><?php echo esc_html( Leads::format_date( $lead['updated_at'] ) ); ?></dd>
				</dl>
			</section>
			<section class="wdlm-card">
				<div class="wdlm-card-head"><h3><?php esc_html_e( 'Contact information', 'wpdesigner-lead-manager' ); ?></h3></div>
				<dl class="wdlm-dl">
					<dt><?php esc_html_e( 'Email', 'wpdesigner-lead-manager' ); ?></dt><dd class="wdlm-break"><a href="<?php echo esc_url( 'mailto:' . (string) $lead['email'] ); ?>"><?php echo esc_html( (string) $lead['email'] ); ?></a></dd>
					<dt><?php esc_html_e( 'Phone', 'wpdesigner-lead-manager' ); ?></dt><dd><?php echo $lead['phone'] ? '<a href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', (string) $lead['phone'] ) ) . '">' . esc_html( (string) $lead['phone'] ) . '</a>' : '—'; ?></dd>
				</dl>
				<div class="wdlm-contact-actions">
					<a class="wdlm-btn" href="<?php echo esc_url( 'mailto:' . (string) $lead['email'] ); ?>"><span class="dashicons dashicons-email" aria-hidden="true"></span> <?php esc_html_e( 'Email', 'wpdesigner-lead-manager' ); ?></a>
					<?php if ( $lead['phone'] ) : ?>
						<a class="wdlm-btn" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', (string) $lead['phone'] ) ); ?>"><span class="dashicons dashicons-phone" aria-hidden="true"></span> <?php esc_html_e( 'Call', 'wpdesigner-lead-manager' ); ?></a>
					<?php endif; ?>
				</div>
			</section>
			<section class="wdlm-card wdlm-span-2">
				<div class="wdlm-card-head"><h3><?php esc_html_e( 'Project requirements', 'wpdesigner-lead-manager' ); ?></h3></div>
				<dl class="wdlm-dl wdlm-dl-inline">
					<dt><?php esc_html_e( 'Service', 'wpdesigner-lead-manager' ); ?></dt><dd><?php echo esc_html( $lead['service'] ? (string) $lead['service'] : '—' ); ?></dd>
					<dt><?php esc_html_e( 'Budget', 'wpdesigner-lead-manager' ); ?></dt><dd><?php echo esc_html( $lead['budget'] ? (string) $lead['budget'] : '—' ); ?></dd>
				</dl>
				<div class="wdlm-description"><?php echo $lead['description'] ? nl2br( esc_html( (string) $lead['description'] ) ) : '<span class="wdlm-muted">' . esc_html__( 'No description provided.', 'wpdesigner-lead-manager' ) . '</span>'; ?></div>
				<?php $wdlm_custom = Leads::custom_fields( $lead ); ?>
				<?php if ( $wdlm_custom ) : ?>
					<h4 class="wdlm-subhead"><?php esc_html_e( 'Additional details', 'wpdesigner-lead-manager' ); ?></h4>
					<dl class="wdlm-dl wdlm-dl-inline wdlm-custom-fields">
						<?php foreach ( $wdlm_custom as $wdlm_item ) : ?>
							<dt><?php echo esc_html( $wdlm_item['label'] ); ?></dt>
							<dd>
							<?php
							$wdlm_val = Form_Fields::display_value( $wdlm_item );
							if ( 'date' === $wdlm_item['type'] && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $wdlm_val ) ) {
								$wdlm_val = date_i18n( (string) get_option( 'date_format' ), (int) strtotime( $wdlm_val . ' 12:00:00' ) );
							}
							if ( 'url' === $wdlm_item['type'] && wp_http_validate_url( $wdlm_val ) ) {
								echo '<a href="' . esc_url( $wdlm_val ) . '" target="_blank" rel="noopener noreferrer nofollow">' . esc_html( $wdlm_val ) . '</a>';
							} else {
								echo nl2br( esc_html( $wdlm_val ) );
							}
							?>
							</dd>
						<?php endforeach; ?>
					</dl>
				<?php endif; ?>
			</section>
		</div>

		<section class="wdlm-card">
			<div class="wdlm-card-head"><h3><?php esc_html_e( 'Follow-ups', 'wpdesigner-lead-manager' ); ?></h3></div>
			<form class="wdlm-inline-form" data-wdlm-followup-form>
				<p><label for="wdlm-f-due"><?php esc_html_e( 'Date & time', 'wpdesigner-lead-manager' ); ?></label>
					<input type="datetime-local" id="wdlm-f-due" name="due_at" required value="<?php echo esc_attr( wp_date( 'Y-m-d\TH:i', time() + DAY_IN_SECONDS ) ); ?>"></p>
				<p><label for="wdlm-f-assigned"><?php esc_html_e( 'Assign to', 'wpdesigner-lead-manager' ); ?></label>
					<select id="wdlm-f-assigned" name="assigned_to"><?php echo Admin::options( array_slice( $wdlm_users, 1, null, true ), (string) get_current_user_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></p>
				<p class="wdlm-grow"><label for="wdlm-f-desc"><?php esc_html_e( 'Reminder description', 'wpdesigner-lead-manager' ); ?></label>
					<input type="text" id="wdlm-f-desc" name="description" maxlength="2000" placeholder="<?php esc_attr_e( 'e.g. Send proposal and pricing', 'wpdesigner-lead-manager' ); ?>"></p>
				<p class="wdlm-align-end"><button type="submit" class="wdlm-btn wdlm-btn-primary"><?php esc_html_e( 'Schedule', 'wpdesigner-lead-manager' ); ?></button></p>
			</form>
			<p class="wdlm-muted wdlm-small"><?php echo esc_html( sprintf( /* translators: %s: timezone */ __( 'Times are in %s.', 'wpdesigner-lead-manager' ), wp_timezone_string() ) ); ?></p>
			<ul class="wdlm-followups" data-wdlm-followups></ul>
		</section>
	</div>

	<aside class="wdlm-details-side">
		<section class="wdlm-card">
			<div class="wdlm-card-head"><h3><?php esc_html_e( 'Internal notes', 'wpdesigner-lead-manager' ); ?></h3><span class="wdlm-badge wdlm-badge-muted"><?php esc_html_e( 'Private', 'wpdesigner-lead-manager' ); ?></span></div>
			<form data-wdlm-note-form>
				<label class="screen-reader-text" for="wdlm-note"><?php esc_html_e( 'Add a note', 'wpdesigner-lead-manager' ); ?></label>
				<textarea id="wdlm-note" name="note" rows="3" maxlength="5000" placeholder="<?php esc_attr_e( 'Add an internal note (never shown to the customer)…', 'wpdesigner-lead-manager' ); ?>" required></textarea>
				<button type="submit" class="wdlm-btn wdlm-btn-primary"><?php esc_html_e( 'Add Note', 'wpdesigner-lead-manager' ); ?></button>
			</form>
			<ul class="wdlm-notes" data-wdlm-notes></ul>
		</section>
		<section class="wdlm-card">
			<div class="wdlm-card-head"><h3><?php esc_html_e( 'Activity timeline', 'wpdesigner-lead-manager' ); ?></h3></div>
			<ol class="wdlm-timeline" data-wdlm-activities></ol>
		</section>
	</aside>
</div>

<script type="application/json" id="wdlm-lead-data"><?php echo Admin::json( $wdlm_initial ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with HEX flags. ?></script>
