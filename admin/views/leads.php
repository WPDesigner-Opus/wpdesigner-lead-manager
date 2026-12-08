<?php
/**
 * All Leads view: search, filters, sorting, pagination, bulk actions.
 *
 * @package WPDesigner\LeadManager
 */

use WPDesigner\LeadManager\Admin\Admin;
use WPDesigner\LeadManager\Csv_Export;
use WPDesigner\LeadManager\Leads;
use WPDesigner\LeadManager\Security;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only list filters.
$wdlm_raw = array();
foreach ( array( 'search', 'status', 'priority', 'source', 'service', 'assigned_to', 'date_from', 'date_to', 'view', 'orderby', 'order' ) as $wdlm_k ) {
	if ( isset( $_GET[ $wdlm_k ] ) && is_string( $_GET[ $wdlm_k ] ) ) {
		$wdlm_raw[ $wdlm_k ] = sanitize_text_field( wp_unslash( $_GET[ $wdlm_k ] ) );
	}
}
$wdlm_raw['page'] = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1;
// phpcs:enable

$wdlm_result = Leads::query( $wdlm_raw );
$wdlm_a      = $wdlm_result['args'];
$wdlm_users  = Admin::user_options();

// URL of the current filtered list (used for sorting/pagination/export).
$wdlm_filter_args = array_filter(
	array(
		'search'      => $wdlm_a['search'],
		'status'      => $wdlm_a['status'],
		'priority'    => $wdlm_a['priority'],
		'source'      => $wdlm_a['source'],
		'service'     => $wdlm_a['service'],
		'assigned_to' => $wdlm_a['assigned_to'] >= 0 ? (string) $wdlm_a['assigned_to'] : '',
		'date_from'   => $wdlm_a['date_from'],
		'date_to'     => $wdlm_a['date_to'],
		'view'        => 'active' !== $wdlm_a['view'] ? $wdlm_a['view'] : '',
	),
	'strlen'
);
$wdlm_base        = add_query_arg( array_merge( array( 'page' => 'wdlm-leads' ), $wdlm_filter_args ), admin_url( 'admin.php' ) );
$wdlm_sort_url    = static function ( string $col ) use ( $wdlm_base, $wdlm_a ): string {
	$order = ( $wdlm_a['orderby'] === $col && 'DESC' === $wdlm_a['order'] ) ? 'asc' : 'desc';
	return add_query_arg(
		array(
			'orderby' => $col,
			'order'   => $order,
		),
		$wdlm_base
	);
};
$wdlm_sort_attr   = static function ( string $col ) use ( $wdlm_a ): string {
	if ( $wdlm_a['orderby'] !== $col ) {
		return 'aria-sort="none"';
	}
	return 'ASC' === $wdlm_a['order'] ? 'aria-sort="ascending"' : 'aria-sort="descending"';
};
$wdlm_sort_icon   = static function ( string $col ) use ( $wdlm_a ): string {
	if ( $wdlm_a['orderby'] !== $col ) {
		return '<span class="wdlm-sort dashicons dashicons-sort" aria-hidden="true"></span>';
	}
	return 'ASC' === $wdlm_a['order'] ? '<span class="wdlm-sort dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span>' : '<span class="wdlm-sort dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>';
};

$wdlm_actions = '<a class="wdlm-btn wdlm-btn-primary" href="' . esc_url( admin_url( 'admin.php?page=wdlm-add-lead' ) ) . '"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' . esc_html__( 'Add New Lead', 'wpdesigner-lead-manager' ) . '</a>';
if ( current_user_can( Security::CAP_EXPORT ) ) {
	$wdlm_export_url = wp_nonce_url(
		add_query_arg(
			array_merge(
				array(
					'action' => Csv_Export::ACTION,
					'scope'  => 'filtered',
				),
				$wdlm_filter_args
			),
			admin_url( 'admin-post.php' )
		),
		Csv_Export::ACTION,
		'wdlm_export_nonce'
	);
	$wdlm_all_url    = wp_nonce_url(
		add_query_arg(
			array(
				'action' => Csv_Export::ACTION,
				'scope'  => 'all',
			),
			admin_url( 'admin-post.php' )
		),
		Csv_Export::ACTION,
		'wdlm_export_nonce'
	);
	$wdlm_actions   .= ' <a class="wdlm-btn" href="' . esc_url( $wdlm_export_url ) . '"><span class="dashicons dashicons-download" aria-hidden="true"></span> ' . esc_html__( 'Export filtered', 'wpdesigner-lead-manager' ) . '</a>';
	$wdlm_actions   .= ' <a class="wdlm-btn wdlm-btn-ghost" href="' . esc_url( $wdlm_all_url ) . '">' . esc_html__( 'Export all', 'wpdesigner-lead-manager' ) . '</a>';
}
Admin::header(
	__( 'All Leads', 'wpdesigner-lead-manager' ),
	/* translators: %s: number of leads. */
	sprintf( _n( '%s lead found', '%s leads found', $wdlm_result['total'], 'wpdesigner-lead-manager' ), number_format_i18n( $wdlm_result['total'] ) ),
	$wdlm_actions
);
?>

<nav class="wdlm-tabs" aria-label="<?php esc_attr_e( 'Lead views', 'wpdesigner-lead-manager' ); ?>">
	<?php
	foreach ( array(
		'active'   => __( 'Active', 'wpdesigner-lead-manager' ),
		'archived' => __( 'Archived', 'wpdesigner-lead-manager' ),
		'all'      => __( 'All', 'wpdesigner-lead-manager' ),
	) as $wdlm_view => $wdlm_label ) :
		$wdlm_url = add_query_arg( 'view', $wdlm_view, admin_url( 'admin.php?page=wdlm-leads' ) );
		?>
		<a href="<?php echo esc_url( $wdlm_url ); ?>" class="<?php echo $wdlm_a['view'] === $wdlm_view ? 'is-active' : ''; ?>"><?php echo esc_html( $wdlm_label ); ?></a>
	<?php endforeach; ?>
</nav>

<form class="wdlm-card wdlm-filters" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
	<input type="hidden" name="page" value="wdlm-leads">
	<?php if ( 'active' !== $wdlm_a['view'] ) : ?>
		<input type="hidden" name="view" value="<?php echo esc_attr( $wdlm_a['view'] ); ?>">
	<?php endif; ?>
	<div class="wdlm-search">
		<label class="screen-reader-text" for="wdlm-search"><?php esc_html_e( 'Search leads', 'wpdesigner-lead-manager' ); ?></label>
		<span class="dashicons dashicons-search" aria-hidden="true"></span>
		<input type="search" id="wdlm-search" name="search" value="<?php echo esc_attr( $wdlm_a['search'] ); ?>" placeholder="<?php esc_attr_e( 'Search name, email, phone, business…', 'wpdesigner-lead-manager' ); ?>">
	</div>
	<label class="screen-reader-text" for="wdlm-f-status"><?php esc_html_e( 'Status', 'wpdesigner-lead-manager' ); ?></label>
	<select id="wdlm-f-status" name="status"><option value=""><?php esc_html_e( 'All statuses', 'wpdesigner-lead-manager' ); ?></option><?php echo Admin::options( Leads::statuses(), $wdlm_a['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
	<label class="screen-reader-text" for="wdlm-f-priority"><?php esc_html_e( 'Priority', 'wpdesigner-lead-manager' ); ?></label>
	<select id="wdlm-f-priority" name="priority"><option value=""><?php esc_html_e( 'All priorities', 'wpdesigner-lead-manager' ); ?></option><?php echo Admin::options( Leads::priorities(), $wdlm_a['priority'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
	<label class="screen-reader-text" for="wdlm-f-source"><?php esc_html_e( 'Source', 'wpdesigner-lead-manager' ); ?></label>
	<select id="wdlm-f-source" name="source"><option value=""><?php esc_html_e( 'All sources', 'wpdesigner-lead-manager' ); ?></option><?php echo Admin::options( Leads::sources(), $wdlm_a['source'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
	<label class="screen-reader-text" for="wdlm-f-service"><?php esc_html_e( 'Service', 'wpdesigner-lead-manager' ); ?></label>
	<?php $wdlm_services = Leads::distinct_services(); ?>
	<select id="wdlm-f-service" name="service"><option value=""><?php esc_html_e( 'All services', 'wpdesigner-lead-manager' ); ?></option><?php echo Admin::options( array_combine( $wdlm_services, $wdlm_services ) ?: array(), $wdlm_a['service'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
	<label class="screen-reader-text" for="wdlm-f-assigned"><?php esc_html_e( 'Assigned to', 'wpdesigner-lead-manager' ); ?></label>
	<select id="wdlm-f-assigned" name="assigned_to"><option value=""><?php esc_html_e( 'Anyone', 'wpdesigner-lead-manager' ); ?></option><?php echo Admin::options( $wdlm_users, $wdlm_a['assigned_to'] >= 0 ? (string) $wdlm_a['assigned_to'] : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
	<span class="wdlm-daterange">
		<label for="wdlm-f-from" class="screen-reader-text"><?php esc_html_e( 'From date', 'wpdesigner-lead-manager' ); ?></label>
		<input type="date" id="wdlm-f-from" name="date_from" value="<?php echo esc_attr( $wdlm_a['date_from'] ); ?>" title="<?php esc_attr_e( 'From date', 'wpdesigner-lead-manager' ); ?>">
		<label for="wdlm-f-to" class="screen-reader-text"><?php esc_html_e( 'To date', 'wpdesigner-lead-manager' ); ?></label>
		<input type="date" id="wdlm-f-to" name="date_to" value="<?php echo esc_attr( $wdlm_a['date_to'] ); ?>" title="<?php esc_attr_e( 'To date', 'wpdesigner-lead-manager' ); ?>">
	</span>
	<button type="submit" class="wdlm-btn wdlm-btn-primary"><?php esc_html_e( 'Filter', 'wpdesigner-lead-manager' ); ?></button>
	<?php if ( $wdlm_filter_args ) : ?>
		<a class="wdlm-btn wdlm-btn-ghost" href="<?php echo esc_url( admin_url( 'admin.php?page=wdlm-leads' ) ); ?>"><?php esc_html_e( 'Reset', 'wpdesigner-lead-manager' ); ?></a>
	<?php endif; ?>
</form>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wdlm-card wdlm-table-card" data-wdlm-bulk-form>
	<input type="hidden" name="action" value="wdlm_bulk">
	<?php wp_nonce_field( 'wdlm_bulk', 'wdlm_bulk_nonce' ); ?>
	<div class="wdlm-bulkbar">
		<label class="screen-reader-text" for="wdlm-bulk-action"><?php esc_html_e( 'Bulk action', 'wpdesigner-lead-manager' ); ?></label>
		<select name="bulk_action" id="wdlm-bulk-action">
			<option value=""><?php esc_html_e( 'Bulk actions', 'wpdesigner-lead-manager' ); ?></option>
			<optgroup label="<?php esc_attr_e( 'Change status', 'wpdesigner-lead-manager' ); ?>">
				<?php foreach ( Leads::statuses() as $wdlm_k => $wdlm_l ) : ?>
					<option value="status:<?php echo esc_attr( $wdlm_k ); ?>"><?php echo esc_html( $wdlm_l ); ?></option>
				<?php endforeach; ?>
			</optgroup>
			<optgroup label="<?php esc_attr_e( 'Change priority', 'wpdesigner-lead-manager' ); ?>">
				<?php foreach ( Leads::priorities() as $wdlm_k => $wdlm_l ) : ?>
					<option value="priority:<?php echo esc_attr( $wdlm_k ); ?>"><?php echo esc_html( $wdlm_l ); ?></option>
				<?php endforeach; ?>
			</optgroup>
			<optgroup label="<?php esc_attr_e( 'Other', 'wpdesigner-lead-manager' ); ?>">
				<option value="archive"><?php esc_html_e( 'Archive', 'wpdesigner-lead-manager' ); ?></option>
				<option value="restore"><?php esc_html_e( 'Restore from archive', 'wpdesigner-lead-manager' ); ?></option>
				<?php if ( current_user_can( Security::CAP_EXPORT ) ) : ?>
					<option value="export"><?php esc_html_e( 'Export selected (CSV)', 'wpdesigner-lead-manager' ); ?></option>
				<?php endif; ?>
				<?php if ( current_user_can( Security::CAP_DELETE ) ) : ?>
					<option value="delete"><?php esc_html_e( 'Delete permanently', 'wpdesigner-lead-manager' ); ?></option>
				<?php endif; ?>
			</optgroup>
		</select>
		<button type="submit" class="wdlm-btn"><?php esc_html_e( 'Apply', 'wpdesigner-lead-manager' ); ?></button>
		<span class="wdlm-muted" data-wdlm-selected-count></span>
	</div>

	<?php if ( ! $wdlm_result['items'] ) : ?>
		<div class="wdlm-empty-state">
			<span class="dashicons dashicons-search" aria-hidden="true"></span>
			<p><?php esc_html_e( 'No leads match your filters.', 'wpdesigner-lead-manager' ); ?></p>
		</div>
	<?php else : ?>
		<div class="wdlm-table-wrap">
			<table class="wdlm-table wdlm-responsive">
				<thead>
					<tr>
						<td class="wdlm-col-cb"><label class="screen-reader-text" for="wdlm-select-all"><?php esc_html_e( 'Select all', 'wpdesigner-lead-manager' ); ?></label><input type="checkbox" id="wdlm-select-all" data-wdlm-select-all></td>
						<th scope="col" <?php echo $wdlm_sort_attr( 'name' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><a href="<?php echo esc_url( $wdlm_sort_url( 'name' ) ); ?>"><?php esc_html_e( 'Customer', 'wpdesigner-lead-manager' ); ?><?php echo $wdlm_sort_icon( 'name' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></th>
						<th scope="col" <?php echo $wdlm_sort_attr( 'service' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><a href="<?php echo esc_url( $wdlm_sort_url( 'service' ) ); ?>"><?php esc_html_e( 'Service', 'wpdesigner-lead-manager' ); ?><?php echo $wdlm_sort_icon( 'service' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></th>
						<th scope="col" <?php echo $wdlm_sort_attr( 'source' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><a href="<?php echo esc_url( $wdlm_sort_url( 'source' ) ); ?>"><?php esc_html_e( 'Source', 'wpdesigner-lead-manager' ); ?><?php echo $wdlm_sort_icon( 'source' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></th>
						<th scope="col" <?php echo $wdlm_sort_attr( 'status' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><a href="<?php echo esc_url( $wdlm_sort_url( 'status' ) ); ?>"><?php esc_html_e( 'Status', 'wpdesigner-lead-manager' ); ?><?php echo $wdlm_sort_icon( 'status' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></th>
						<th scope="col" <?php echo $wdlm_sort_attr( 'priority' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><a href="<?php echo esc_url( $wdlm_sort_url( 'priority' ) ); ?>"><?php esc_html_e( 'Priority', 'wpdesigner-lead-manager' ); ?><?php echo $wdlm_sort_icon( 'priority' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></th>
						<th scope="col"><?php esc_html_e( 'Assigned', 'wpdesigner-lead-manager' ); ?></th>
						<th scope="col" <?php echo $wdlm_sort_attr( 'created_at' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><a href="<?php echo esc_url( $wdlm_sort_url( 'created_at' ) ); ?>"><?php esc_html_e( 'Created', 'wpdesigner-lead-manager' ); ?><?php echo $wdlm_sort_icon( 'created_at' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></th>
						<th scope="col" class="wdlm-col-actions"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'wpdesigner-lead-manager' ); ?></span></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $wdlm_result['items'] as $wdlm_lead ) : ?>
						<?php
						$wdlm_id       = (int) $wdlm_lead['id'];
						$wdlm_view_url = admin_url( 'admin.php?page=wdlm-leads&action=view&lead_id=' . $wdlm_id );
						?>
						<tr data-lead-id="<?php echo esc_attr( (string) $wdlm_id ); ?>" class="<?php echo $wdlm_lead['is_archived'] ? 'is-archived' : ''; ?>">
							<td class="wdlm-col-cb"><label class="screen-reader-text" for="wdlm-cb-<?php echo esc_attr( (string) $wdlm_id ); ?>"><?php echo esc_html( sprintf( /* translators: %s: name */ __( 'Select %s', 'wpdesigner-lead-manager' ), $wdlm_lead['name'] ) ); ?></label><input type="checkbox" id="wdlm-cb-<?php echo esc_attr( (string) $wdlm_id ); ?>" name="ids[]" value="<?php echo esc_attr( (string) $wdlm_id ); ?>" data-wdlm-row-cb></td>
							<td data-label="<?php esc_attr_e( 'Customer', 'wpdesigner-lead-manager' ); ?>" class="wdlm-col-primary">
								<a class="wdlm-lead-name" href="<?php echo esc_url( $wdlm_view_url ); ?>"><?php echo esc_html( $wdlm_lead['name'] ); ?></a>
								<?php
								if ( $wdlm_lead['is_archived'] ) :
									?>
									<span class="wdlm-badge wdlm-badge-muted"><?php esc_html_e( 'Archived', 'wpdesigner-lead-manager' ); ?></span><?php endif; ?>
								<div class="wdlm-muted wdlm-small"><?php echo esc_html( $wdlm_lead['email'] ); ?><?php echo $wdlm_lead['business_name'] ? ' · ' . esc_html( $wdlm_lead['business_name'] ) : ''; ?></div>
							</td>
							<td data-label="<?php esc_attr_e( 'Service', 'wpdesigner-lead-manager' ); ?>"><?php echo esc_html( $wdlm_lead['service'] ? $wdlm_lead['service'] : '—' ); ?></td>
							<td data-label="<?php esc_attr_e( 'Source', 'wpdesigner-lead-manager' ); ?>"><?php echo esc_html( Leads::label( 'source', $wdlm_lead['source'] ) ); ?></td>
							<td data-label="<?php esc_attr_e( 'Status', 'wpdesigner-lead-manager' ); ?>">
								<label class="screen-reader-text" for="wdlm-st-<?php echo esc_attr( (string) $wdlm_id ); ?>"><?php esc_html_e( 'Status', 'wpdesigner-lead-manager' ); ?></label>
								<select id="wdlm-st-<?php echo esc_attr( (string) $wdlm_id ); ?>" class="wdlm-inline-select wdlm-status-<?php echo esc_attr( $wdlm_lead['status'] ); ?>" data-wdlm-inline="status" data-lead-id="<?php echo esc_attr( (string) $wdlm_id ); ?>"><?php echo Admin::options( Leads::statuses(), $wdlm_lead['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
							</td>
							<td data-label="<?php esc_attr_e( 'Priority', 'wpdesigner-lead-manager' ); ?>">
								<label class="screen-reader-text" for="wdlm-pr-<?php echo esc_attr( (string) $wdlm_id ); ?>"><?php esc_html_e( 'Priority', 'wpdesigner-lead-manager' ); ?></label>
								<select id="wdlm-pr-<?php echo esc_attr( (string) $wdlm_id ); ?>" class="wdlm-inline-select wdlm-priority-<?php echo esc_attr( $wdlm_lead['priority'] ); ?>" data-wdlm-inline="priority" data-lead-id="<?php echo esc_attr( (string) $wdlm_id ); ?>"><?php echo Admin::options( Leads::priorities(), $wdlm_lead['priority'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select>
							</td>
							<td data-label="<?php esc_attr_e( 'Assigned', 'wpdesigner-lead-manager' ); ?>"><?php echo esc_html( $wdlm_users[ (string) $wdlm_lead['assigned_to'] ] ?? '—' ); ?></td>
							<td data-label="<?php esc_attr_e( 'Created', 'wpdesigner-lead-manager' ); ?>"><span title="<?php echo esc_attr( Leads::format_date( $wdlm_lead['created_at'] ) ); ?>"><?php echo esc_html( Leads::format_date( $wdlm_lead['created_at'], get_option( 'date_format' ) ) ); ?></span></td>
							<td class="wdlm-col-actions">
								<a class="wdlm-icon-btn" href="<?php echo esc_url( $wdlm_view_url ); ?>" title="<?php esc_attr_e( 'View', 'wpdesigner-lead-manager' ); ?>"><span class="dashicons dashicons-visibility" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'View', 'wpdesigner-lead-manager' ); ?></span></a>
								<a class="wdlm-icon-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=wdlm-leads&action=edit&lead_id=' . $wdlm_id ) ); ?>" title="<?php esc_attr_e( 'Edit', 'wpdesigner-lead-manager' ); ?>"><span class="dashicons dashicons-edit" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Edit', 'wpdesigner-lead-manager' ); ?></span></a>
								<?php if ( current_user_can( Security::CAP_DELETE ) ) : ?>
									<a class="wdlm-icon-btn wdlm-danger" data-wdlm-confirm="delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wdlm_lead_action&do=delete&lead_id=' . $wdlm_id ), 'wdlm_lead_action_' . $wdlm_id ) ); ?>" title="<?php esc_attr_e( 'Delete', 'wpdesigner-lead-manager' ); ?>"><span class="dashicons dashicons-trash" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Delete', 'wpdesigner-lead-manager' ); ?></span></a>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</form>

<?php
$wdlm_page_base = $wdlm_base;
if ( 'created_at' !== $wdlm_a['orderby'] || 'DESC' !== $wdlm_a['order'] ) {
	$wdlm_page_base = add_query_arg(
		array(
			'orderby' => $wdlm_a['orderby'],
			'order'   => strtolower( $wdlm_a['order'] ),
		),
		$wdlm_base
	);
}
echo Admin::pagination( $wdlm_a['page'], $wdlm_result['pages'], $wdlm_page_base ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
