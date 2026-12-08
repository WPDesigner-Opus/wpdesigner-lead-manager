<?php
/**
 * Follow-ups view.
 *
 * @package WPDesigner\LeadManager
 */

use WPDesigner\LeadManager\Admin\Admin;
use WPDesigner\LeadManager\Followups;
use WPDesigner\LeadManager\Leads;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
$wdlm_view     = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'upcoming';
$wdlm_assigned = isset( $_GET['assigned_to'] ) ? absint( $_GET['assigned_to'] ) : 0;
$wdlm_paged    = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
// phpcs:enable
$wdlm_views = array(
	'upcoming'  => __( 'Upcoming', 'wpdesigner-lead-manager' ),
	'overdue'   => __( 'Overdue', 'wpdesigner-lead-manager' ),
	'completed' => __( 'Completed', 'wpdesigner-lead-manager' ),
	'cancelled' => __( 'Cancelled', 'wpdesigner-lead-manager' ),
	'all'       => __( 'All', 'wpdesigner-lead-manager' ),
);
if ( ! isset( $wdlm_views[ $wdlm_view ] ) ) {
	$wdlm_view = 'upcoming';
}
$wdlm_counts = Followups::counts();
$wdlm_result = Followups::query(
	array(
		'view'        => $wdlm_view,
		'assigned_to' => $wdlm_assigned,
		'page'        => $wdlm_paged,
		'per_page'    => 20,
	)
);
$wdlm_users  = Admin::user_options();
$wdlm_last   = (int) get_option( 'wdlm_last_reminder_run', 0 );

Admin::header( __( 'Follow-ups', 'wpdesigner-lead-manager' ), __( 'Scheduled calls, emails and reminders for your leads.', 'wpdesigner-lead-manager' ) );
?>

<section class="wdlm-stats wdlm-stats-compact">
	<div class="wdlm-stat wdlm-tone-blue"><span class="wdlm-stat-icon dashicons dashicons-calendar-alt" aria-hidden="true"></span><div><div class="wdlm-stat-label"><?php esc_html_e( 'Upcoming', 'wpdesigner-lead-manager' ); ?></div><div class="wdlm-stat-value"><?php echo esc_html( number_format_i18n( $wdlm_counts['upcoming'] ) ); ?></div></div></div>
	<div class="wdlm-stat wdlm-tone-red"><span class="wdlm-stat-icon dashicons dashicons-warning" aria-hidden="true"></span><div><div class="wdlm-stat-label"><?php esc_html_e( 'Overdue', 'wpdesigner-lead-manager' ); ?></div><div class="wdlm-stat-value"><?php echo esc_html( number_format_i18n( $wdlm_counts['overdue'] ) ); ?></div></div></div>
	<div class="wdlm-stat wdlm-tone-slate"><span class="wdlm-stat-icon dashicons dashicons-clock" aria-hidden="true"></span><div><div class="wdlm-stat-label"><?php esc_html_e( 'Reminder processor last ran', 'wpdesigner-lead-manager' ); ?></div><div class="wdlm-stat-value wdlm-stat-value-sm"><?php echo $wdlm_last ? esc_html( sprintf( /* translators: %s: time ago */ __( '%s ago', 'wpdesigner-lead-manager' ), human_time_diff( $wdlm_last ) ) ) : esc_html__( 'Not yet', 'wpdesigner-lead-manager' ); ?></div></div></div>
</section>

<section class="wdlm-card">
	<div class="wdlm-card-head"><h3><?php esc_html_e( 'Schedule a follow-up', 'wpdesigner-lead-manager' ); ?></h3></div>
	<form class="wdlm-inline-form" data-wdlm-followup-standalone>
		<p class="wdlm-grow wdlm-lead-picker">
			<label for="wdlm-lead-search"><?php esc_html_e( 'Lead', 'wpdesigner-lead-manager' ); ?></label>
			<input type="search" id="wdlm-lead-search" autocomplete="off" placeholder="<?php esc_attr_e( 'Search by name, email or #ID…', 'wpdesigner-lead-manager' ); ?>" data-wdlm-lead-search aria-controls="wdlm-lead-results" aria-autocomplete="list">
			<input type="hidden" name="lead_id" value="" data-wdlm-lead-id>
			<span class="wdlm-lead-results" id="wdlm-lead-results" role="listbox" hidden></span>
		</p>
		<p><label for="wdlm-sf-due"><?php esc_html_e( 'Date & time', 'wpdesigner-lead-manager' ); ?></label>
			<input type="datetime-local" id="wdlm-sf-due" name="due_at" required value="<?php echo esc_attr( wp_date( 'Y-m-d\TH:i', time() + DAY_IN_SECONDS ) ); ?>"></p>
		<p><label for="wdlm-sf-assigned"><?php esc_html_e( 'Assign to', 'wpdesigner-lead-manager' ); ?></label>
			<select id="wdlm-sf-assigned" name="assigned_to"><?php echo Admin::options( array_slice( $wdlm_users, 1, null, true ), (string) get_current_user_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></p>
		<p class="wdlm-grow"><label for="wdlm-sf-desc"><?php esc_html_e( 'Reminder description', 'wpdesigner-lead-manager' ); ?></label>
			<input type="text" id="wdlm-sf-desc" name="description" maxlength="2000"></p>
		<p class="wdlm-align-end"><button type="submit" class="wdlm-btn wdlm-btn-primary"><?php esc_html_e( 'Schedule', 'wpdesigner-lead-manager' ); ?></button></p>
	</form>
</section>

<nav class="wdlm-tabs" aria-label="<?php esc_attr_e( 'Follow-up views', 'wpdesigner-lead-manager' ); ?>">
	<?php foreach ( $wdlm_views as $wdlm_k => $wdlm_label ) : ?>
		<a href="<?php echo esc_url( add_query_arg( array( 'view' => $wdlm_k ), admin_url( 'admin.php?page=wdlm-followups' ) ) ); ?>" class="<?php echo $wdlm_view === $wdlm_k ? 'is-active' : ''; ?>"><?php echo esc_html( $wdlm_label ); ?></a>
	<?php endforeach; ?>
	<form method="get" class="wdlm-tabs-filter">
		<input type="hidden" name="page" value="wdlm-followups">
		<input type="hidden" name="view" value="<?php echo esc_attr( $wdlm_view ); ?>">
		<label class="screen-reader-text" for="wdlm-fa"><?php esc_html_e( 'Assigned to', 'wpdesigner-lead-manager' ); ?></label>
		<select id="wdlm-fa" name="assigned_to" onchange="this.form.submit()"><option value="0"><?php esc_html_e( 'Everyone', 'wpdesigner-lead-manager' ); ?></option><?php echo Admin::options( array_slice( $wdlm_users, 1, null, true ), (string) $wdlm_assigned ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
		<noscript><button class="wdlm-btn" type="submit"><?php esc_html_e( 'Filter', 'wpdesigner-lead-manager' ); ?></button></noscript>
	</form>
</nav>

<section class="wdlm-card wdlm-table-card">
	<?php if ( ! $wdlm_result['items'] ) : ?>
		<div class="wdlm-empty-state"><span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span><p><?php esc_html_e( 'No follow-ups in this view.', 'wpdesigner-lead-manager' ); ?></p></div>
	<?php else : ?>
		<div class="wdlm-table-wrap">
			<table class="wdlm-table wdlm-responsive">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Due', 'wpdesigner-lead-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Lead', 'wpdesigner-lead-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Description', 'wpdesigner-lead-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Assigned', 'wpdesigner-lead-manager' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'wpdesigner-lead-manager' ); ?></th>
						<th scope="col" class="wdlm-col-actions"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'wpdesigner-lead-manager' ); ?></span></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $wdlm_result['items'] as $wdlm_row ) : ?>
						<?php $wdlm_f = Followups::present( $wdlm_row ); ?>
						<tr>
							<td data-label="<?php esc_attr_e( 'Due', 'wpdesigner-lead-manager' ); ?>"><?php echo esc_html( $wdlm_f['due_at'] ); ?>
							<?php
							if ( $wdlm_f['overdue'] ) :
								?>
								<span class="wdlm-badge wdlm-badge-danger"><?php esc_html_e( 'Overdue', 'wpdesigner-lead-manager' ); ?></span><?php endif; ?></td>
							<td data-label="<?php esc_attr_e( 'Lead', 'wpdesigner-lead-manager' ); ?>" class="wdlm-col-primary"><a href="<?php echo esc_url( admin_url( 'admin.php?page=wdlm-leads&action=view&lead_id=' . (int) $wdlm_f['lead_id'] ) ); ?>"><?php echo esc_html( $wdlm_f['lead_name'] ? $wdlm_f['lead_name'] : '#' . $wdlm_f['lead_id'] ); ?></a>
								<?php
								if ( ! empty( $wdlm_row['lead_status'] ) ) :
									?>
									<div><?php echo Admin::status_badge( (string) $wdlm_row['lead_status'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div><?php endif; ?></td>
							<td data-label="<?php esc_attr_e( 'Description', 'wpdesigner-lead-manager' ); ?>"><?php echo esc_html( $wdlm_f['description'] ? $wdlm_f['description'] : '—' ); ?></td>
							<td data-label="<?php esc_attr_e( 'Assigned', 'wpdesigner-lead-manager' ); ?>"><?php echo esc_html( $wdlm_f['assignee'] ); ?></td>
							<td data-label="<?php esc_attr_e( 'Status', 'wpdesigner-lead-manager' ); ?>"><span class="wdlm-badge wdlm-fu-<?php echo esc_attr( $wdlm_f['status'] ); ?>"><?php echo esc_html( Followups::statuses()[ $wdlm_f['status'] ] ?? $wdlm_f['status'] ); ?></span>
							<?php
							if ( $wdlm_f['reminded'] ) :
								?>
								<span class="dashicons dashicons-email-alt wdlm-muted" title="<?php esc_attr_e( 'Reminder sent', 'wpdesigner-lead-manager' ); ?>"></span><?php endif; ?></td>
							<td class="wdlm-col-actions">
								<?php if ( 'pending' === $wdlm_f['status'] ) : ?>
									<button type="button" class="wdlm-btn wdlm-btn-sm" data-wdlm-fu-action="completed" data-id="<?php echo esc_attr( (string) $wdlm_f['id'] ); ?>"><?php esc_html_e( 'Complete', 'wpdesigner-lead-manager' ); ?></button>
									<button type="button" class="wdlm-btn wdlm-btn-sm wdlm-btn-ghost" data-wdlm-fu-action="cancelled" data-id="<?php echo esc_attr( (string) $wdlm_f['id'] ); ?>"><?php esc_html_e( 'Cancel', 'wpdesigner-lead-manager' ); ?></button>
								<?php else : ?>
									<button type="button" class="wdlm-btn wdlm-btn-sm wdlm-btn-ghost" data-wdlm-fu-action="pending" data-id="<?php echo esc_attr( (string) $wdlm_f['id'] ); ?>"><?php esc_html_e( 'Reopen', 'wpdesigner-lead-manager' ); ?></button>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
<?php
$wdlm_base = add_query_arg(
	array(
		'view'        => $wdlm_view,
		'assigned_to' => $wdlm_assigned,
	),
	admin_url( 'admin.php?page=wdlm-followups' )
);
echo Admin::pagination( $wdlm_paged, $wdlm_result['pages'], $wdlm_base ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_url()/paginate_links().
