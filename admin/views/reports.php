<?php
/**
 * Reports view.
 *
 * @package WPDesigner\LeadManager
 */

use WPDesigner\LeadManager\Admin\Admin;
use WPDesigner\LeadManager\Csv_Export;
use WPDesigner\LeadManager\Security;
use WPDesigner\LeadManager\Stats;

defined( 'ABSPATH' ) || exit;

$wdlm_range               = Admin::range_from_request();
$wdlm_data                = Stats::dashboard( $wdlm_range );
$wdlm_data['by_priority'] = Stats::group_by( 'priority', $wdlm_range );
$wdlm_conv_source         = Stats::conversion_by( 'source', $wdlm_range );
$wdlm_conv_service        = Stats::conversion_by( 'service', $wdlm_range );
$wdlm_s                   = $wdlm_data['summary'];

$wdlm_actions = '';
if ( current_user_can( Security::CAP_EXPORT ) ) {
	$wdlm_export  = wp_nonce_url(
		add_query_arg(
			array(
				'action'    => Csv_Export::ACTION,
				'scope'     => 'filtered',
				'view'      => 'all',
				'date_from' => $wdlm_range['from_local'],
				'date_to'   => $wdlm_range['to_local'],
			),
			admin_url( 'admin-post.php' )
		),
		Csv_Export::ACTION,
		'wdlm_export_nonce'
	);
	$wdlm_actions = '<a class="wdlm-btn" href="' . esc_url( $wdlm_export ) . '"><span class="dashicons dashicons-download" aria-hidden="true"></span> ' . esc_html__( 'Export this period (CSV)', 'wpdesigner-lead-manager' ) . '</a>';
}
Admin::header( __( 'Reports', 'wpdesigner-lead-manager' ), __( 'Performance of your lead pipeline by period, service and source.', 'wpdesigner-lead-manager' ), $wdlm_actions );
?>

<form class="wdlm-card wdlm-filterbar" method="get">
	<input type="hidden" name="page" value="wdlm-reports">
	<label class="wdlm-inline-label" for="wdlm-range"><?php esc_html_e( 'Period', 'wpdesigner-lead-manager' ); ?></label>
	<select name="range" id="wdlm-range" data-wdlm-range-toggle>
		<?php echo Admin::options( Stats::ranges(), $wdlm_range['key'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</select>
	<span class="wdlm-custom-range" <?php echo 'custom' === $wdlm_range['key'] ? '' : 'hidden'; ?>>
		<label class="screen-reader-text" for="wdlm-from"><?php esc_html_e( 'From', 'wpdesigner-lead-manager' ); ?></label>
		<input type="date" id="wdlm-from" name="from" value="<?php echo esc_attr( $wdlm_range['from_local'] ); ?>">
		<span aria-hidden="true">–</span>
		<label class="screen-reader-text" for="wdlm-to"><?php esc_html_e( 'To', 'wpdesigner-lead-manager' ); ?></label>
		<input type="date" id="wdlm-to" name="to" value="<?php echo esc_attr( $wdlm_range['to_local'] ); ?>">
	</span>
	<button type="submit" class="wdlm-btn wdlm-btn-primary"><?php esc_html_e( 'Apply', 'wpdesigner-lead-manager' ); ?></button>
</form>

<section class="wdlm-stats wdlm-stats-compact">
	<div class="wdlm-stat wdlm-tone-blue"><div><div class="wdlm-stat-label"><?php esc_html_e( 'Leads in period', 'wpdesigner-lead-manager' ); ?></div><div class="wdlm-stat-value"><?php echo esc_html( number_format_i18n( $wdlm_s['total'] ) ); ?></div></div></div>
	<div class="wdlm-stat wdlm-tone-green"><div><div class="wdlm-stat-label"><?php esc_html_e( 'Converted', 'wpdesigner-lead-manager' ); ?></div><div class="wdlm-stat-value"><?php echo esc_html( number_format_i18n( $wdlm_s['converted'] ) ); ?></div></div></div>
	<div class="wdlm-stat wdlm-tone-teal"><div><div class="wdlm-stat-label"><?php esc_html_e( 'Conversion rate', 'wpdesigner-lead-manager' ); ?></div><div class="wdlm-stat-value"><?php echo esc_html( number_format_i18n( $wdlm_s['conversion_rate'], 1 ) . '%' ); ?></div></div></div>
	<div class="wdlm-stat wdlm-tone-red"><div><div class="wdlm-stat-label"><?php esc_html_e( 'Lost', 'wpdesigner-lead-manager' ); ?></div><div class="wdlm-stat-value"><?php echo esc_html( number_format_i18n( $wdlm_s['lost'] ) ); ?></div></div></div>
</section>

<section class="wdlm-grid-2">
	<div class="wdlm-card wdlm-span-2">
		<div class="wdlm-card-head"><h3><?php esc_html_e( 'Lead growth', 'wpdesigner-lead-manager' ); ?></h3></div>
		<div class="wdlm-chart" data-wdlm-chart="growth"></div>
	</div>
	<div class="wdlm-card"><div class="wdlm-card-head"><h3><?php esc_html_e( 'By status', 'wpdesigner-lead-manager' ); ?></h3></div><div class="wdlm-chart" data-wdlm-chart="by_status"></div></div>
	<div class="wdlm-card"><div class="wdlm-card-head"><h3><?php esc_html_e( 'By priority', 'wpdesigner-lead-manager' ); ?></h3></div><div class="wdlm-chart" data-wdlm-chart="by_priority"></div></div>
	<div class="wdlm-card"><div class="wdlm-card-head"><h3><?php esc_html_e( 'By service', 'wpdesigner-lead-manager' ); ?></h3></div><div class="wdlm-chart" data-wdlm-chart="by_service"></div></div>
	<div class="wdlm-card"><div class="wdlm-card-head"><h3><?php esc_html_e( 'By source', 'wpdesigner-lead-manager' ); ?></h3></div><div class="wdlm-chart" data-wdlm-chart="by_source"></div></div>
</section>

<?php
$wdlm_tables = array(
	array( __( 'Conversion by source', 'wpdesigner-lead-manager' ), __( 'Source', 'wpdesigner-lead-manager' ), $wdlm_conv_source ),
	array( __( 'Conversion by service', 'wpdesigner-lead-manager' ), __( 'Service', 'wpdesigner-lead-manager' ), $wdlm_conv_service ),
);
?>
<section class="wdlm-grid-2">
	<?php foreach ( $wdlm_tables as $wdlm_t ) : ?>
		<div class="wdlm-card wdlm-table-card">
			<div class="wdlm-card-head"><h3><?php echo esc_html( $wdlm_t[0] ); ?></h3></div>
			<?php if ( ! $wdlm_t[2] ) : ?>
				<p class="wdlm-empty"><?php esc_html_e( 'No data for this period yet.', 'wpdesigner-lead-manager' ); ?></p>
			<?php else : ?>
				<div class="wdlm-table-wrap">
					<table class="wdlm-table wdlm-table-compact">
						<thead><tr><th scope="col"><?php echo esc_html( $wdlm_t[1] ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Leads', 'wpdesigner-lead-manager' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Converted', 'wpdesigner-lead-manager' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Lost', 'wpdesigner-lead-manager' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Rate', 'wpdesigner-lead-manager' ); ?></th></tr></thead>
						<tbody>
							<?php foreach ( $wdlm_t[2] as $wdlm_row ) : ?>
								<tr><td><?php echo esc_html( $wdlm_row['label'] ); ?></td><td class="num"><?php echo esc_html( number_format_i18n( $wdlm_row['total'] ) ); ?></td><td class="num"><?php echo esc_html( number_format_i18n( $wdlm_row['converted'] ) ); ?></td><td class="num"><?php echo esc_html( number_format_i18n( $wdlm_row['lost'] ) ); ?></td><td class="num"><?php echo esc_html( number_format_i18n( $wdlm_row['rate'], 1 ) . '%' ); ?></td></tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
</section>

<script type="application/json" id="wdlm-dashboard-data"><?php echo Admin::json( $wdlm_data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with HEX flags. ?></script>
