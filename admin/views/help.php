<?php
/**
 * Help view: usage, cron and email troubleshooting, system status.
 *
 * @package WPDesigner\LeadManager
 */

use WPDesigner\LeadManager\Admin\Admin;
use WPDesigner\LeadManager\Database;
use WPDesigner\LeadManager\Notifications;
use WPDesigner\LeadManager\Plugin;

defined( 'ABSPATH' ) || exit;

$wdlm_tables   = Database::tables_status();
$wdlm_next_rem = wp_next_scheduled( Plugin::CRON_REMINDERS );
$wdlm_next_mnt = wp_next_scheduled( Plugin::CRON_MAINTENANCE );
$wdlm_log      = get_option( Notifications::LOG_OPTION, array() );
$wdlm_log      = is_array( $wdlm_log ) ? $wdlm_log : array();
$wdlm_cron_off = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;

Admin::header( __( 'Help', 'wpdesigner-lead-manager' ), __( 'How to use Lead Manager and fix common problems.', 'wpdesigner-lead-manager' ) );
?>
<div class="wdlm-grid-2 wdlm-help">
	<section class="wdlm-card">
		<div class="wdlm-card-head"><h3><?php esc_html_e( 'Add the enquiry form', 'wpdesigner-lead-manager' ); ?></h3></div>
		<p><?php esc_html_e( 'Paste this shortcode into any page, post or widget:', 'wpdesigner-lead-manager' ); ?></p>
		<p><code class="wdlm-code">[wpdesigner_lead_form]</code></p>
		<p><?php esc_html_e( 'Optional attributes:', 'wpdesigner-lead-manager' ); ?></p>
		<p><code class="wdlm-code">[wpdesigner_lead_form title="Get a quote" button_text="Request Quote" show_title="yes" show_intro="no" preset="midnight" class="my-form"]</code></p>
		<p class="wdlm-muted"><?php esc_html_e( 'preset: default, midnight, minimal, sunset, forest, royal or rose. class: extra CSS class names for your theme.', 'wpdesigner-lead-manager' ); ?></p>
		<h4><?php esc_html_e( 'Block editor', 'wpdesigner-lead-manager' ); ?></h4>
		<p><?php esc_html_e( 'Add the “Lead Form” block (search for "lead" in the block inserter). Its sidebar has the same options as the shortcode.', 'wpdesigner-lead-manager' ); ?></p>
		<h4><?php esc_html_e( 'Elementor', 'wpdesigner-lead-manager' ); ?></h4>
		<p><?php esc_html_e( 'Drag the Elementor “Shortcode” widget onto your page and paste the shortcode. No Elementor add-on is required.', 'wpdesigner-lead-manager' ); ?></p>
	</section>

	<section class="wdlm-card">
		<div class="wdlm-card-head"><h3><?php esc_html_e( 'System status', 'wpdesigner-lead-manager' ); ?></h3></div>
		<dl class="wdlm-dl">
			<dt><?php esc_html_e( 'Plugin version', 'wpdesigner-lead-manager' ); ?></dt><dd><?php echo esc_html( WDLM_VERSION ); ?></dd>
			<dt><?php esc_html_e( 'Database version', 'wpdesigner-lead-manager' ); ?></dt><dd><?php echo esc_html( (string) get_option( Database::VERSION_OPTION, '—' ) ); ?></dd>
			<dt><?php esc_html_e( 'Tables', 'wpdesigner-lead-manager' ); ?></dt>
			<dd>
			<?php
			foreach ( $wdlm_tables as $wdlm_t => $wdlm_ok ) :
				?>
				<span class="wdlm-badge <?php echo $wdlm_ok ? 'wdlm-badge-success' : 'wdlm-badge-danger'; ?>"><?php echo esc_html( $wdlm_t ); ?></span> <?php endforeach; ?></dd>
			<dt><?php esc_html_e( 'Reminder processor', 'wpdesigner-lead-manager' ); ?></dt><dd><?php echo $wdlm_next_rem ? esc_html( sprintf( /* translators: %s: date */ __( 'Next run: %s', 'wpdesigner-lead-manager' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $wdlm_next_rem ) ) ) : esc_html__( 'Not scheduled (deactivate and reactivate the plugin)', 'wpdesigner-lead-manager' ); ?></dd>
			<dt><?php esc_html_e( 'Daily maintenance', 'wpdesigner-lead-manager' ); ?></dt><dd><?php echo $wdlm_next_mnt ? esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $wdlm_next_mnt ) ) : '—'; ?></dd>
			<dt><?php esc_html_e( 'WP-Cron', 'wpdesigner-lead-manager' ); ?></dt><dd><?php echo $wdlm_cron_off ? esc_html__( 'DISABLE_WP_CRON is set: make sure a real server cron job calls wp-cron.php.', 'wpdesigner-lead-manager' ) : esc_html__( 'Enabled (runs on page visits)', 'wpdesigner-lead-manager' ); ?></dd>
			<dt><?php esc_html_e( 'Timezone', 'wpdesigner-lead-manager' ); ?></dt><dd><?php echo esc_html( wp_timezone_string() ); ?></dd>
		</dl>
	</section>

	<section class="wdlm-card">
		<div class="wdlm-card-head"><h3><?php esc_html_e( 'Reliable reminders: real server cron', 'wpdesigner-lead-manager' ); ?></h3></div>
		<p><?php esc_html_e( 'WP-Cron only runs when someone visits your site, so on quiet sites reminders can be late. For punctual reminders:', 'wpdesigner-lead-manager' ); ?></p>
		<ol>
			<li><?php echo wp_kses( __( 'Add <code>define( \'DISABLE_WP_CRON\', true );</code> to <code>wp-config.php</code>.', 'wpdesigner-lead-manager' ), array( 'code' => array() ) ); ?></li>
			<li><?php esc_html_e( 'Create a cron job in your hosting control panel that runs every 5 minutes:', 'wpdesigner-lead-manager' ); ?>
				<pre class="wdlm-code">*/5 * * * * wget -q -O - <?php echo esc_html( site_url( 'wp-cron.php?doing_wp_cron' ) ); ?> &gt;/dev/null 2&gt;&amp;1</pre>
				<?php esc_html_e( 'or, with WP-CLI:', 'wpdesigner-lead-manager' ); ?>
				<pre class="wdlm-code">*/5 * * * * cd <?php echo esc_html( untrailingslashit( ABSPATH ) ); ?> &amp;&amp; wp cron event run --due-now &gt;/dev/null 2&gt;&amp;1</pre>
			</li>
		</ol>
		<p><?php esc_html_e( 'Each follow-up reminder is sent only once: it is claimed atomically in the database before the email is sent.', 'wpdesigner-lead-manager' ); ?></p>
	</section>

	<section class="wdlm-card" id="email-troubleshooting">
		<div class="wdlm-card-head"><h3><?php esc_html_e( 'Email troubleshooting', 'wpdesigner-lead-manager' ); ?></h3></div>
		<p><?php esc_html_e( 'Emails are sent with WordPress’s wp_mail() function. “Sent” means the message was handed to your server’s mail system; delivery to the inbox is not guaranteed.', 'wpdesigner-lead-manager' ); ?></p>
		<ul class="wdlm-bullets">
			<li><?php esc_html_e( 'Use Settings → Notifications → “Send test email” to check delivery.', 'wpdesigner-lead-manager' ); ?></li>
			<li><?php esc_html_e( 'Install an SMTP plugin and send through a real mailbox or a transactional email service.', 'wpdesigner-lead-manager' ); ?></li>
			<li><?php esc_html_e( 'Set up SPF, DKIM and DMARC records for your domain.', 'wpdesigner-lead-manager' ); ?></li>
			<li><?php esc_html_e( 'Check spam/junk folders and that the notification address is correct.', 'wpdesigner-lead-manager' ); ?></li>
		</ul>
		<h4><?php esc_html_e( 'Recent email attempts', 'wpdesigner-lead-manager' ); ?></h4>
		<?php if ( ! $wdlm_log ) : ?>
			<p class="wdlm-muted"><?php esc_html_e( 'No emails sent yet.', 'wpdesigner-lead-manager' ); ?></p>
		<?php else : ?>
			<div class="wdlm-table-wrap">
				<table class="wdlm-table wdlm-table-compact">
					<thead><tr><th scope="col"><?php esc_html_e( 'Time', 'wpdesigner-lead-manager' ); ?></th><th scope="col"><?php esc_html_e( 'Type', 'wpdesigner-lead-manager' ); ?></th><th scope="col"><?php esc_html_e( 'Result', 'wpdesigner-lead-manager' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( array_slice( $wdlm_log, 0, 10 ) as $wdlm_e ) : ?>
						<tr>
							<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $wdlm_e['time'] ) ); ?></td>
							<td><?php echo esc_html( (string) $wdlm_e['type'] ); ?></td>
							<td><?php echo ! empty( $wdlm_e['ok'] ) ? '<span class="wdlm-badge wdlm-badge-success">' . esc_html__( 'Handed to mail system', 'wpdesigner-lead-manager' ) . '</span>' : '<span class="wdlm-badge wdlm-badge-danger">' . esc_html__( 'Failed', 'wpdesigner-lead-manager' ) . '</span> <span class="wdlm-small">' . esc_html( (string) $wdlm_e['error'] ) . '</span>'; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>

	<section class="wdlm-card wdlm-span-2">
		<div class="wdlm-card-head"><h3><?php esc_html_e( 'Privacy, data and uninstall', 'wpdesigner-lead-manager' ); ?></h3></div>
		<ul class="wdlm-bullets">
			<li><?php esc_html_e( 'Leads are stored in four custom tables in your WordPress database. Full IP addresses are never stored.', 'wpdesigner-lead-manager' ); ?></li>
			<li><?php esc_html_e( 'Internal notes are only visible to users with the “wdlm_manage_leads” capability and are never sent to customers.', 'wpdesigner-lead-manager' ); ?></li>
			<li><?php esc_html_e( 'Deactivating the plugin stops scheduled tasks but keeps all data.', 'wpdesigner-lead-manager' ); ?></li>
			<li><?php esc_html_e( 'Deleting the plugin keeps your data unless “Delete all data on uninstall” is enabled under Settings → Privacy.', 'wpdesigner-lead-manager' ); ?></li>
			<li><?php esc_html_e( 'Updates never remove existing leads: database changes are additive and versioned.', 'wpdesigner-lead-manager' ); ?></li>
		</ul>
	</section>
</div>
