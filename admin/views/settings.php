<?php
/**
 * Settings view (Settings API, tabbed).
 *
 * @package WPDesigner\LeadManager
 */

use WPDesigner\LeadManager\Admin\Admin;
use WPDesigner\LeadManager\Leads;
use WPDesigner\LeadManager\Settings;

defined( 'ABSPATH' ) || exit;

$wdlm_tabs = array(
	'general'       => __( 'General', 'wpdesigner-lead-manager' ),
	'form'          => __( 'Form', 'wpdesigner-lead-manager' ),
	'fields'        => __( 'Form Fields', 'wpdesigner-lead-manager' ),
	'display'       => __( 'Form Style', 'wpdesigner-lead-manager' ),
	'notifications' => __( 'Notifications', 'wpdesigner-lead-manager' ),
	'privacy'       => __( 'Privacy', 'wpdesigner-lead-manager' ),
);
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- tab switch only.
$wdlm_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
if ( ! isset( $wdlm_tabs[ $wdlm_tab ] ) ) {
	$wdlm_tab = 'general';
}
$wdlm_s = Settings::all();
$wdlm_n = Settings::OPTION;

/**
 * Field name helper.
 *
 * @param string $key Key.
 */
$wdlm_name = static fn( string $key ): string => $wdlm_n . '[' . $key . ']';

Admin::header( __( 'Settings', 'wpdesigner-lead-manager' ), __( 'Configure the enquiry form, notifications, privacy and appearance.', 'wpdesigner-lead-manager' ) );
?>

<nav class="wdlm-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wpdesigner-lead-manager' ); ?>">
	<?php foreach ( $wdlm_tabs as $wdlm_k => $wdlm_label ) : ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wdlm-settings&tab=' . $wdlm_k ) ); ?>" class="<?php echo $wdlm_tab === $wdlm_k ? 'is-active' : ''; ?>"><?php echo esc_html( $wdlm_label ); ?></a>
	<?php endforeach; ?>
</nav>

<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="wdlm-card wdlm-settings-form">
	<?php settings_fields( Settings::GROUP ); ?>
	<input type="hidden" name="<?php echo esc_attr( $wdlm_name( '_tab' ) ); ?>" value="<?php echo esc_attr( $wdlm_tab ); ?>">

	<table class="form-table wdlm-form-table" role="presentation">
	<?php if ( 'general' === $wdlm_tab ) : ?>
		<tr><th scope="row"><label for="wdlm-business_name"><?php esc_html_e( 'Business name', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><input type="text" class="regular-text" id="wdlm-business_name" name="<?php echo esc_attr( $wdlm_name( 'business_name' ) ); ?>" value="<?php echo esc_attr( $wdlm_s['business_name'] ); ?>"></td></tr>
		<tr><th scope="row"><label for="wdlm-admin_email"><?php esc_html_e( 'Admin email', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><input type="email" class="regular-text" id="wdlm-admin_email" name="<?php echo esc_attr( $wdlm_name( 'admin_email' ) ); ?>" value="<?php echo esc_attr( $wdlm_s['admin_email'] ); ?>">
			<p class="description"><?php esc_html_e( 'Used as the Reply-To address on customer emails.', 'wpdesigner-lead-manager' ); ?></p></td></tr>
		<tr><th scope="row"><label for="wdlm-contact_details"><?php esc_html_e( 'Contact details', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><textarea class="large-text" rows="3" id="wdlm-contact_details" name="<?php echo esc_attr( $wdlm_name( 'contact_details' ) ); ?>"><?php echo esc_textarea( $wdlm_s['contact_details'] ); ?></textarea>
			<p class="description"><?php esc_html_e( 'Shown in the customer confirmation email ({contact_details}).', 'wpdesigner-lead-manager' ); ?></p></td></tr>
		<tr><th scope="row"><label for="wdlm-timezone_display"><?php esc_html_e( 'Date display', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><select id="wdlm-timezone_display" name="<?php echo esc_attr( $wdlm_name( 'timezone_display' ) ); ?>">
				<?php
				// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Admin::options() escapes every value.
				echo Admin::options(
					array(
						/* translators: %s: timezone name. */
						'site' => sprintf( __( 'Site timezone (%s)', 'wpdesigner-lead-manager' ), wp_timezone_string() ),
						'utc'  => __( 'UTC', 'wpdesigner-lead-manager' ),
					),
					$wdlm_s['timezone_display']
				);
				// phpcs:enable
				?>
			</select>
			<p class="description"><?php esc_html_e( 'Dates are always stored in UTC. Change the site timezone under Settings → General.', 'wpdesigner-lead-manager' ); ?></p></td></tr>
		<tr><th scope="row"><label for="wdlm-default_status"><?php esc_html_e( 'Default lead status', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><select id="wdlm-default_status" name="<?php echo esc_attr( $wdlm_name( 'default_status' ) ); ?>"><?php echo Admin::options( Leads::statuses(), $wdlm_s['default_status'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></select></td></tr>
		<tr><th scope="row"><label for="wdlm-leads_per_page"><?php esc_html_e( 'Leads per page', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><input type="number" min="5" max="200" class="small-text" id="wdlm-leads_per_page" name="<?php echo esc_attr( $wdlm_name( 'leads_per_page' ) ); ?>" value="<?php echo esc_attr( (string) $wdlm_s['leads_per_page'] ); ?>"></td></tr>

	<?php elseif ( 'form' === $wdlm_tab ) : ?>
		<tr><th scope="row"><label for="wdlm-form_title"><?php esc_html_e( 'Form title', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><input type="text" class="regular-text" id="wdlm-form_title" name="<?php echo esc_attr( $wdlm_name( 'form_title' ) ); ?>" value="<?php echo esc_attr( $wdlm_s['form_title'] ); ?>"></td></tr>
		<tr><th scope="row"><label for="wdlm-form_intro"><?php esc_html_e( 'Intro text', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><textarea class="large-text" rows="2" id="wdlm-form_intro" name="<?php echo esc_attr( $wdlm_name( 'form_intro' ) ); ?>"><?php echo esc_textarea( $wdlm_s['form_intro'] ); ?></textarea></td></tr>
		<tr><th scope="row"><label for="wdlm-button_label"><?php esc_html_e( 'Button label', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><input type="text" class="regular-text" id="wdlm-button_label" name="<?php echo esc_attr( $wdlm_name( 'button_label' ) ); ?>" value="<?php echo esc_attr( $wdlm_s['button_label'] ); ?>"></td></tr>
		<tr><th scope="row"><label for="wdlm-success_message"><?php esc_html_e( 'Success message', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><input type="text" class="large-text" id="wdlm-success_message" name="<?php echo esc_attr( $wdlm_name( 'success_message' ) ); ?>" value="<?php echo esc_attr( $wdlm_s['success_message'] ); ?>"></td></tr>
		<tr><th scope="row"><label for="wdlm-after_submit"><?php esc_html_e( 'After a successful submission', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><select id="wdlm-after_submit" name="<?php echo esc_attr( $wdlm_name( 'after_submit' ) ); ?>">
				<?php
				// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Admin::options() escapes every value.
				echo Admin::options(
					array(
						'message'  => __( 'Show the success message and keep the form', 'wpdesigner-lead-manager' ),
						'hide'     => __( 'Show the success message and hide the form', 'wpdesigner-lead-manager' ),
						'redirect' => __( 'Redirect to a page (e.g. a thank-you page)', 'wpdesigner-lead-manager' ),
					),
					(string) $wdlm_s['after_submit']
				);
				// phpcs:enable
				?>
			</select>
			<p><label for="wdlm-redirect_url"><?php esc_html_e( 'Redirect URL', 'wpdesigner-lead-manager' ); ?></label><br>
			<input type="url" class="large-text" id="wdlm-redirect_url" name="<?php echo esc_attr( $wdlm_name( 'redirect_url' ) ); ?>" value="<?php echo esc_attr( (string) $wdlm_s['redirect_url'] ); ?>" placeholder="<?php echo esc_attr( home_url( '/thank-you/' ) ); ?>"></p>
			<p class="description"><?php esc_html_e( 'Used only when "Redirect" is selected. Thank-you pages make it easy to track conversions in analytics tools.', 'wpdesigner-lead-manager' ); ?></p></td></tr>
		<tr><th scope="row"><?php esc_html_e( 'Fields', 'wpdesigner-lead-manager' ); ?></th>
			<td><p class="description">
			<?php
			echo wp_kses(
				sprintf(
					/* translators: %s: link to the Form Fields tab. */
					__( 'Add, remove, reorder and relabel fields, choose required fields and edit dropdown options on the <a href="%s">Form Fields</a> tab.', 'wpdesigner-lead-manager' ),
					esc_url( admin_url( 'admin.php?page=wdlm-settings&tab=fields' ) )
				),
				array( 'a' => array( 'href' => true ) )
			);
			?>
			</p></td></tr>
		<tr><th scope="row"><?php esc_html_e( 'Rate limiting', 'wpdesigner-lead-manager' ); ?></th>
			<td>
				<?php
				printf(
					/* translators: 1: count input, 2: minutes input. */
					esc_html__( 'Allow %1$s submissions per visitor every %2$s minutes.', 'wpdesigner-lead-manager' ),
					'<input type="number" min="0" max="1000" class="small-text" aria-label="' . esc_attr__( 'Submissions', 'wpdesigner-lead-manager' ) . '" name="' . esc_attr( $wdlm_name( 'rate_limit_count' ) ) . '" value="' . esc_attr( (string) $wdlm_s['rate_limit_count'] ) . '">',
					'<input type="number" min="1" max="10080" class="small-text" aria-label="' . esc_attr__( 'Minutes', 'wpdesigner-lead-manager' ) . '" name="' . esc_attr( $wdlm_name( 'rate_limit_window' ) ) . '" value="' . esc_attr( (string) $wdlm_s['rate_limit_window'] ) . '">'
				);
				?>
				<p class="description"><?php esc_html_e( 'Visitors are identified by a salted hash of their IP address. Set the count to 0 to disable.', 'wpdesigner-lead-manager' ); ?></p></td></tr>
		<tr><th scope="row"><label for="wdlm-duplicate_window"><?php esc_html_e( 'Duplicate window (hours)', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><input type="number" min="0" max="720" class="small-text" id="wdlm-duplicate_window" name="<?php echo esc_attr( $wdlm_name( 'duplicate_window' ) ); ?>" value="<?php echo esc_attr( (string) $wdlm_s['duplicate_window'] ); ?>">
			<p class="description"><?php esc_html_e( 'Identical enquiries (same email, service and description) within this window are not stored twice. 0 disables the check.', 'wpdesigner-lead-manager' ); ?></p></td></tr>
		<tr><th scope="row"><label for="wdlm-min_submit_seconds"><?php esc_html_e( 'Minimum fill time (seconds)', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><input type="number" min="0" max="60" class="small-text" id="wdlm-min_submit_seconds" name="<?php echo esc_attr( $wdlm_name( 'min_submit_seconds' ) ); ?>" value="<?php echo esc_attr( (string) $wdlm_s['min_submit_seconds'] ); ?>">
			<p class="description"><?php esc_html_e( 'Submissions faster than this are treated as automated. 0 disables the check.', 'wpdesigner-lead-manager' ); ?></p></td></tr>

	<?php elseif ( 'notifications' === $wdlm_tab ) : ?>
		<tr><th scope="row"><?php esc_html_e( 'Administrator notification', 'wpdesigner-lead-manager' ); ?></th>
			<td><label><input type="checkbox" name="<?php echo esc_attr( $wdlm_name( 'admin_notify' ) ); ?>" value="1" <?php checked( (int) $wdlm_s['admin_notify'], 1 ); ?>> <?php esc_html_e( 'Email me when a new enquiry arrives', 'wpdesigner-lead-manager' ); ?></label></td></tr>
		<tr><th scope="row"><label for="wdlm-notify_email"><?php esc_html_e( 'Notification email address', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><input type="email" class="regular-text" id="wdlm-notify_email" name="<?php echo esc_attr( $wdlm_name( 'notify_email' ) ); ?>" value="<?php echo esc_attr( $wdlm_s['notify_email'] ); ?>"></td></tr>
		<tr><th scope="row"><label for="wdlm-admin_subject"><?php esc_html_e( 'Admin email subject', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><input type="text" class="large-text" id="wdlm-admin_subject" name="<?php echo esc_attr( $wdlm_name( 'admin_subject' ) ); ?>" value="<?php echo esc_attr( $wdlm_s['admin_subject'] ); ?>"></td></tr>
		<tr><th scope="row"><label for="wdlm-admin_template"><?php esc_html_e( 'Admin email template', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><textarea class="large-text code" rows="10" id="wdlm-admin_template" name="<?php echo esc_attr( $wdlm_name( 'admin_template' ) ); ?>"><?php echo esc_textarea( $wdlm_s['admin_template'] ); ?></textarea></td></tr>
		<tr><th scope="row"><?php esc_html_e( 'Customer confirmation', 'wpdesigner-lead-manager' ); ?></th>
			<td><label><input type="checkbox" name="<?php echo esc_attr( $wdlm_name( 'customer_notify' ) ); ?>" value="1" <?php checked( (int) $wdlm_s['customer_notify'], 1 ); ?>> <?php esc_html_e( 'Send a confirmation email to the customer', 'wpdesigner-lead-manager' ); ?></label></td></tr>
		<tr><th scope="row"><label for="wdlm-customer_subject"><?php esc_html_e( 'Customer email subject', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><input type="text" class="large-text" id="wdlm-customer_subject" name="<?php echo esc_attr( $wdlm_name( 'customer_subject' ) ); ?>" value="<?php echo esc_attr( $wdlm_s['customer_subject'] ); ?>"></td></tr>
		<tr><th scope="row"><label for="wdlm-customer_template"><?php esc_html_e( 'Customer email template', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><textarea class="large-text code" rows="8" id="wdlm-customer_template" name="<?php echo esc_attr( $wdlm_name( 'customer_template' ) ); ?>"><?php echo esc_textarea( $wdlm_s['customer_template'] ); ?></textarea></td></tr>
		<tr><th scope="row"><?php esc_html_e( 'Follow-up reminders', 'wpdesigner-lead-manager' ); ?></th>
			<td><label><input type="checkbox" name="<?php echo esc_attr( $wdlm_name( 'reminder_notify' ) ); ?>" value="1" <?php checked( (int) $wdlm_s['reminder_notify'], 1 ); ?>> <?php esc_html_e( 'Email the assigned user when a follow-up is due', 'wpdesigner-lead-manager' ); ?></label>
			<p><label for="wdlm-reminder_minutes"><?php esc_html_e( 'Send reminder this many minutes before the due time:', 'wpdesigner-lead-manager' ); ?></label> <input type="number" min="0" max="10080" class="small-text" id="wdlm-reminder_minutes" name="<?php echo esc_attr( $wdlm_name( 'reminder_minutes' ) ); ?>" value="<?php echo esc_attr( (string) $wdlm_s['reminder_minutes'] ); ?>"></p></td></tr>
		<tr><th scope="row"><label for="wdlm-reminder_subject"><?php esc_html_e( 'Reminder subject', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><input type="text" class="large-text" id="wdlm-reminder_subject" name="<?php echo esc_attr( $wdlm_name( 'reminder_subject' ) ); ?>" value="<?php echo esc_attr( $wdlm_s['reminder_subject'] ); ?>"></td></tr>
		<tr><th scope="row"><label for="wdlm-reminder_template"><?php esc_html_e( 'Reminder template', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><textarea class="large-text code" rows="6" id="wdlm-reminder_template" name="<?php echo esc_attr( $wdlm_name( 'reminder_template' ) ); ?>"><?php echo esc_textarea( $wdlm_s['reminder_template'] ); ?></textarea></td></tr>
		<tr><th scope="row"><?php esc_html_e( 'Placeholders', 'wpdesigner-lead-manager' ); ?></th>
			<td><p class="description"><code>{customer_name}</code> <code>{customer_email}</code> <code>{customer_phone}</code> <code>{business}</code> <code>{service}</code> <code>{budget}</code> <code>{description}</code> <code>{lead_id}</code> <code>{admin_link}</code> <code>{site_name}</code> <code>{site_business_name}</code> <code>{contact_details}</code> <code>{due_at}</code> <code>{followup_description}</code></p>
			<p class="description"><?php esc_html_e( 'Basic HTML is allowed (p, br, strong, em, a, ul, li, h2, h3). Customer values are escaped automatically.', 'wpdesigner-lead-manager' ); ?></p></td></tr>

	<?php elseif ( 'privacy' === $wdlm_tab ) : ?>
		<tr><th scope="row"><label for="wdlm-consent_text"><?php esc_html_e( 'Consent text', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><textarea class="large-text" rows="3" id="wdlm-consent_text" name="<?php echo esc_attr( $wdlm_name( 'consent_text' ) ); ?>"><?php echo esc_textarea( $wdlm_s['consent_text'] ); ?></textarea></td></tr>
		<tr><th scope="row"><label for="wdlm-privacy_url"><?php esc_html_e( 'Privacy policy URL', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><input type="url" class="regular-text" id="wdlm-privacy_url" name="<?php echo esc_attr( $wdlm_name( 'privacy_url' ) ); ?>" value="<?php echo esc_attr( $wdlm_s['privacy_url'] ); ?>" placeholder="<?php echo esc_attr( (string) get_privacy_policy_url() ); ?>"></td></tr>
		<tr><th scope="row"><?php esc_html_e( 'Automatic deletion', 'wpdesigner-lead-manager' ); ?></th>
			<td><label><input type="checkbox" name="<?php echo esc_attr( $wdlm_name( 'retention_enabled' ) ); ?>" value="1" <?php checked( (int) $wdlm_s['retention_enabled'], 1 ); ?>> <?php esc_html_e( 'Automatically delete old leads', 'wpdesigner-lead-manager' ); ?></label>
			<p>
				<label for="wdlm-retention_months"><?php esc_html_e( 'Retention period (months):', 'wpdesigner-lead-manager' ); ?></label>
				<input type="number" min="1" max="240" class="small-text" id="wdlm-retention_months" name="<?php echo esc_attr( $wdlm_name( 'retention_months' ) ); ?>" value="<?php echo esc_attr( (string) $wdlm_s['retention_months'] ); ?>">
				<label for="wdlm-retention_scope" class="screen-reader-text"><?php esc_html_e( 'Which leads', 'wpdesigner-lead-manager' ); ?></label>
				<select id="wdlm-retention_scope" name="<?php echo esc_attr( $wdlm_name( 'retention_scope' ) ); ?>">
					<?php
					// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Admin::options() escapes every value.
					echo Admin::options(
						array(
							'closed'   => __( 'Converted and lost leads only', 'wpdesigner-lead-manager' ),
							'archived' => __( 'Archived leads only', 'wpdesigner-lead-manager' ),
							'all'      => __( 'All leads', 'wpdesigner-lead-manager' ),
						),
						$wdlm_s['retention_scope']
					);
					// phpcs:enable
					?>
				</select>
			</p>
			<p class="description"><?php esc_html_e( 'Runs daily via WP-Cron, based on the lead creation date. Deleted leads (with their notes, activities and follow-ups) cannot be recovered. Disabled by default.', 'wpdesigner-lead-manager' ); ?></p></td></tr>
		<tr><th scope="row"><label for="wdlm-ip_retention_days"><?php esc_html_e( 'IP hash retention (days)', 'wpdesigner-lead-manager' ); ?></label></th>
			<td><input type="number" min="0" max="3650" class="small-text" id="wdlm-ip_retention_days" name="<?php echo esc_attr( $wdlm_name( 'ip_retention_days' ) ); ?>" value="<?php echo esc_attr( (string) $wdlm_s['ip_retention_days'] ); ?>">
			<p class="description"><?php esc_html_e( 'Full IP addresses are never stored; a salted one-way hash is kept for spam investigation and removed after this many days. 0 = do not store the hash with leads.', 'wpdesigner-lead-manager' ); ?></p></td></tr>
		<tr><th scope="row"><?php esc_html_e( 'Export & deletion policy', 'wpdesigner-lead-manager' ); ?></th>
			<td><p class="description"><?php echo wp_kses( sprintf( /* translators: 1: export tool URL, 2: erase tool URL. */ __( 'Lead data is included in WordPress’s <a href="%1$s">Export Personal Data</a> and <a href="%2$s">Erase Personal Data</a> tools (matched by email). CSV exports never include IP hashes, and internal notes only when explicitly requested.', 'wpdesigner-lead-manager' ), esc_url( admin_url( 'export-personal-data.php' ) ), esc_url( admin_url( 'erase-personal-data.php' ) ) ), array( 'a' => array( 'href' => true ) ) ); ?></p></td></tr>
		<tr><th scope="row"><?php esc_html_e( 'On uninstall', 'wpdesigner-lead-manager' ); ?></th>
			<td><label><input type="checkbox" name="<?php echo esc_attr( $wdlm_name( 'delete_on_uninstall' ) ); ?>" value="1" <?php checked( (int) $wdlm_s['delete_on_uninstall'], 1 ); ?>> <?php esc_html_e( 'Delete all leads, notes, activities, follow-ups and settings when the plugin is deleted', 'wpdesigner-lead-manager' ); ?></label>
			<p class="description"><?php esc_html_e( 'Off by default: deleting the plugin keeps your data so it can be reinstalled safely.', 'wpdesigner-lead-manager' ); ?></p></td></tr>

	<?php endif; ?>
	</table>
	<?php
	if ( 'fields' === $wdlm_tab ) {
		include __DIR__ . '/partials/field-builder.php';
	} elseif ( 'display' === $wdlm_tab ) {
		include __DIR__ . '/partials/form-style.php';
	}
	?>

	<?php submit_button( __( 'Save Settings', 'wpdesigner-lead-manager' ), 'primary wdlm-btn wdlm-btn-primary' ); ?>
</form>

<?php if ( 'notifications' === $wdlm_tab ) : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wdlm-card wdlm-inline-form">
		<input type="hidden" name="action" value="wdlm_test_email">
		<?php wp_nonce_field( 'wdlm_test_email', 'wdlm_test_nonce' ); ?>
		<p class="wdlm-grow"><strong><?php esc_html_e( 'Send a test email', 'wpdesigner-lead-manager' ); ?></strong><br><span class="wdlm-muted"><?php esc_html_e( 'Sends a sample administrator notification to the notification address to check that your server can send mail.', 'wpdesigner-lead-manager' ); ?></span></p>
		<p class="wdlm-align-end"><button type="submit" class="wdlm-btn"><?php esc_html_e( 'Send test email', 'wpdesigner-lead-manager' ); ?></button></p>
	</form>
<?php endif; ?>
