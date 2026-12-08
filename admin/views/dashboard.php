<?php
/**
 * Dashboard view.
 *
 * @package WPDesigner\LeadManager
 */

use WPDesigner\LeadManager\Admin\Admin;
use WPDesigner\LeadManager\Followups;
use WPDesigner\LeadManager\Leads;
use WPDesigner\LeadManager\Stats;

defined( 'ABSPATH' ) || exit;

$wdlm_range    = Admin::range_from_request();
$wdlm_data     = Stats::dashboard( $wdlm_range );
$wdlm_recent   = Leads::query(
	array(
		'per_page' => 6,
		'view'     => 'all',
	)
)['items'];
$wdlm_upcoming = Followups::query(
	array(
		'view'     => 'upcoming',
		'per_page' => 5,
	)
)['items'];
$wdlm_overdue  = Followups::query(
	array(
		'view'     => 'overdue',
		'per_page' => 5,
	)
)['items'];

$wdlm_actions = '<button type="button" class="wdlm-btn wdlm-btn-primary" data-wdlm-modal-open="wdlm-quick-add"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' . esc_html__( 'Quick Add Lead', 'wpdesigner-lead-manager' ) . '</button>';
Admin::header( __( 'Dashboard', 'wpdesigner-lead-manager' ), __( 'Your lead pipeline at a glance.', 'wpdesigner-lead-manager' ), $wdlm_actions );
?>

<form class="wdlm-card wdlm-filterbar" method="get" data-wdlm-range-form>
	<input type="hidden" name="page" value="wdlm-dashboard">
	<label class="wdlm-inline-label" for="wdlm-range"><?php esc_html_e( 'Period', 'wpdesigner-lead-manager' ); ?></label>
	<select name="range" id="wdlm-range" data-wdlm-range>
		<?php echo Admin::options( Stats::ranges(), $wdlm_range['key'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</select>
	<span class="wdlm-custom-range" <?php echo 'custom' === $wdlm_range['key'] ? '' : 'hidden'; ?>>
		<label class="screen-reader-text" for="wdlm-from"><?php esc_html_e( 'From', 'wpdesigner-lead-manager' ); ?></label>
		<input type="date" id="wdlm-from" name="from" value="<?php echo esc_attr( $wdlm_range['from_local'] ); ?>">
		<span aria-hidden="true">–</span>
		<label class="screen-reader-text" for="wdlm-to"><?php esc_html_e( 'To', 'wpdesigner-lead-manager' ); ?></label>
		<input type="date" id="wdlm-to" name="to" value="<?php echo esc_attr( $wdlm_range['to_local'] ); ?>">
	</span>
	<button type="submit" class="wdlm-btn"><?php esc_html_e( 'Apply', 'wpdesigner-lead-manager' ); ?></button>
	<span class="wdlm-muted wdlm-range-label" data-wdlm-range-label>
		<?php
		echo esc_html(
			sprintf(
				/* translators: 1: start date, 2: end date. */
				__( '%1$s to %2$s', 'wpdesigner-lead-manager' ),
				wp_date( get_option( 'date_format' ), strtotime( $wdlm_range['from_local'] . ' 12:00:00' ) ),
				wp_date( get_option( 'date_format' ), strtotime( $wdlm_range['to_local'] . ' 12:00:00' ) )
			)
		);
		?>
	</span>
</form>

<?php
$wdlm_s     = $wdlm_data['summary'];
$wdlm_cards = array(
	'total'           => array( __( 'Total Leads', 'wpdesigner-lead-manager' ), 'groups', 'blue' ),
	'new'             => array( __( 'New Leads', 'wpdesigner-lead-manager' ), 'star-filled', 'sky' ),
	'contacted'       => array( __( 'Contacted', 'wpdesigner-lead-manager' ), 'phone', 'indigo' ),
	'qualified'       => array( __( 'Qualified', 'wpdesigner-lead-manager' ), 'yes-alt', 'violet' ),
	'converted'       => array( __( 'Converted', 'wpdesigner-lead-manager' ), 'awards', 'green' ),
	'lost'            => array( __( 'Lost', 'wpdesigner-lead-manager' ), 'dismiss', 'red' ),
	'conversion_rate' => array( __( 'Conversion Rate', 'wpdesigner-lead-manager' ), 'chart-line', 'teal' ),
	'this_month'      => array( __( 'Leads This Month', 'wpdesigner-lead-manager' ), 'calendar', 'amber' ),
	'last_30'         => array( __( 'Last 30 Days', 'wpdesigner-lead-manager' ), 'clock', 'slate' ),
	'last_12m'        => array( __( 'Last 12 Months', 'wpdesigner-lead-manager' ), 'backup', 'slate' ),
);
?>
<section class="wdlm-stats" aria-label="<?php esc_attr_e( 'Key figures', 'wpdesigner-lead-manager' ); ?>">
	<?php foreach ( $wdlm_cards as $wdlm_key => $wdlm_card ) : ?>
		<div class="wdlm-stat wdlm-tone-<?php echo esc_attr( $wdlm_card[2] ); ?>">
			<span class="wdlm-stat-icon dashicons dashicons-<?php echo esc_attr( $wdlm_card[1] ); ?>" aria-hidden="true"></span>
			<div>
				<div class="wdlm-stat-label"><?php echo esc_html( $wdlm_card[0] ); ?></div>
				<div class="wdlm-stat-value" data-wdlm-stat="<?php echo esc_attr( $wdlm_key ); ?>">
					<?php echo esc_html( 'conversion_rate' === $wdlm_key ? number_format_i18n( (float) $wdlm_s[ $wdlm_key ], 1 ) . '%' : number_format_i18n( (int) $wdlm_s[ $wdlm_key ] ) ); ?>
				</div>
				<?php if ( in_array( $wdlm_key, array( 'this_month', 'last_30', 'last_12m' ), true ) ) : ?>
					<div class="wdlm-stat-hint"><?php esc_html_e( 'Fixed period', 'wpdesigner-lead-manager' ); ?></div>
				<?php else : ?>
					<div class="wdlm-stat-hint"><?php esc_html_e( 'Selected period', 'wpdesigner-lead-manager' ); ?></div>
				<?php endif; ?>
			</div>
		</div>
	<?php endforeach; ?>
</section>

<section class="wdlm-grid-2">
	<div class="wdlm-card wdlm-span-2">
		<div class="wdlm-card-head"><h3><?php esc_html_e( 'Lead growth', 'wpdesigner-lead-manager' ); ?></h3></div>
		<div class="wdlm-chart" data-wdlm-chart="growth" role="img" aria-label="<?php esc_attr_e( 'Lead growth over time', 'wpdesigner-lead-manager' ); ?>"></div>
	</div>
	<div class="wdlm-card">
		<div class="wdlm-card-head"><h3><?php esc_html_e( 'Leads by status', 'wpdesigner-lead-manager' ); ?></h3></div>
		<div class="wdlm-chart" data-wdlm-chart="by_status"></div>
	</div>
	<div class="wdlm-card">
		<div class="wdlm-card-head"><h3><?php esc_html_e( 'Leads by service', 'wpdesigner-lead-manager' ); ?></h3></div>
		<div class="wdlm-chart" data-wdlm-chart="by_service"></div>
	</div>
	<div class="wdlm-card">
		<div class="wdlm-card-head"><h3><?php esc_html_e( 'Leads by source', 'wpdesigner-lead-manager' ); ?></h3></div>
		<div class="wdlm-chart" data-wdlm-chart="by_source"></div>
	</div>
	<div class="wdlm-card">
		<div class="wdlm-card-head">
			<h3><?php esc_html_e( 'Recent leads', 'wpdesigner-lead-manager' ); ?></h3>
			<a class="wdlm-link" href="<?php echo esc_url( admin_url( 'admin.php?page=wdlm-leads' ) ); ?>"><?php esc_html_e( 'View all', 'wpdesigner-lead-manager' ); ?></a>
		</div>
		<?php if ( ! $wdlm_recent ) : ?>
			<p class="wdlm-empty"><?php esc_html_e( 'No leads yet. Add the [wpdesigner_lead_form] shortcode to a page or add a lead manually.', 'wpdesigner-lead-manager' ); ?></p>
		<?php else : ?>
			<ul class="wdlm-list">
				<?php foreach ( $wdlm_recent as $wdlm_lead ) : ?>
					<li>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wdlm-leads&action=view&lead_id=' . (int) $wdlm_lead['id'] ) ); ?>">
							<strong><?php echo esc_html( $wdlm_lead['name'] ); ?></strong>
							<span class="wdlm-muted"><?php echo esc_html( $wdlm_lead['service'] ? $wdlm_lead['service'] : $wdlm_lead['email'] ); ?></span>
						</a>
						<span class="wdlm-list-meta"><?php echo Admin::status_badge( $wdlm_lead['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><small><?php echo esc_html( human_time_diff( strtotime( $wdlm_lead['created_at'] . ' UTC' ) ) ); ?></small></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<div class="wdlm-card">
		<div class="wdlm-card-head">
			<h3><?php esc_html_e( 'Upcoming follow-ups', 'wpdesigner-lead-manager' ); ?> <span class="wdlm-count" data-wdlm-stat-f="upcoming"><?php echo esc_html( number_format_i18n( $wdlm_data['followups']['upcoming'] ) ); ?></span></h3>
			<a class="wdlm-link" href="<?php echo esc_url( admin_url( 'admin.php?page=wdlm-followups' ) ); ?>"><?php esc_html_e( 'View all', 'wpdesigner-lead-manager' ); ?></a>
		</div>
		<?php if ( ! $wdlm_upcoming ) : ?>
			<p class="wdlm-empty"><?php esc_html_e( 'Nothing scheduled.', 'wpdesigner-lead-manager' ); ?></p>
		<?php else : ?>
			<ul class="wdlm-list">
				<?php foreach ( $wdlm_upcoming as $wdlm_f ) : ?>
					<li>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wdlm-leads&action=view&lead_id=' . (int) $wdlm_f['lead_id'] ) ); ?>">
							<strong><?php echo esc_html( (string) $wdlm_f['lead_name'] ); ?></strong>
							<span class="wdlm-muted"><?php echo esc_html( wp_trim_words( (string) $wdlm_f['description'], 10 ) ); ?></span>
						</a>
						<span class="wdlm-list-meta"><small><?php echo esc_html( Leads::format_date( $wdlm_f['due_at'] ) ); ?></small></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<div class="wdlm-card">
		<div class="wdlm-card-head">
			<h3><?php esc_html_e( 'Overdue follow-ups', 'wpdesigner-lead-manager' ); ?> <span class="wdlm-count wdlm-count-danger" data-wdlm-stat-f="overdue"><?php echo esc_html( number_format_i18n( $wdlm_data['followups']['overdue'] ) ); ?></span></h3>
			<a class="wdlm-link" href="<?php echo esc_url( admin_url( 'admin.php?page=wdlm-followups&view=overdue' ) ); ?>"><?php esc_html_e( 'View all', 'wpdesigner-lead-manager' ); ?></a>
		</div>
		<?php if ( ! $wdlm_overdue ) : ?>
			<p class="wdlm-empty"><?php esc_html_e( 'No overdue follow-ups. Nice work!', 'wpdesigner-lead-manager' ); ?></p>
		<?php else : ?>
			<ul class="wdlm-list">
				<?php foreach ( $wdlm_overdue as $wdlm_f ) : ?>
					<li>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wdlm-leads&action=view&lead_id=' . (int) $wdlm_f['lead_id'] ) ); ?>">
							<strong><?php echo esc_html( (string) $wdlm_f['lead_name'] ); ?></strong>
							<span class="wdlm-muted"><?php echo esc_html( wp_trim_words( (string) $wdlm_f['description'], 10 ) ); ?></span>
						</a>
						<span class="wdlm-list-meta"><span class="wdlm-badge wdlm-badge-danger"><?php esc_html_e( 'Overdue', 'wpdesigner-lead-manager' ); ?></span><small><?php echo esc_html( Leads::format_date( $wdlm_f['due_at'] ) ); ?></small></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</section>

<script type="application/json" id="wdlm-dashboard-data"><?php echo Admin::json( $wdlm_data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with HEX flags. ?></script>

<?php require WDLM_PATH . 'admin/views/partials/quick-add.php'; ?>
