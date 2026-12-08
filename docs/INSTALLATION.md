# Installation Guide: WPDesigner Lead Manager 1.1.0

## 1. Requirements

| Component | Minimum | Tested |
|---|---|---|
| WordPress | 6.4 | 6.4.5 and 7.1.5 |
| PHP | 8.2 | 8.3.6 (code scanned for 8.2+ compatibility) |
| Database | MySQL 5.7 / MariaDB 10.4 (InnoDB, utf8mb4) | MariaDB 10.11.14 |
| PHP extensions | `mbstring`, `json`, `mysqli` (standard on WordPress hosts) | yes |

No other plugin is required. Elementor and WooCommerce are not needed.

## 2. Install (first time)

> Install on your **development/staging** site first and test there before going to production.

1. Take a backup of the site files and database.
2. In WordPress, go to **Plugins → Add Plugin → Upload Plugin**.
3. Choose `wpdesigner-lead-manager-v1.1.0.zip` and click **Install Now**.
4. Click **Activate**.

Activation:

- creates four tables: `{prefix}wdlm_leads`, `{prefix}wdlm_notes`, `{prefix}wdlm_activities` and `{prefix}wdlm_followups`;
- stores the schema version in the `wdlm_db_version` option;
- grants the administrator role four capabilities: `wdlm_manage_leads`, `wdlm_export_leads`, `wdlm_delete_leads` and `wdlm_manage_settings`;
- schedules two cron events: `wdlm_process_reminders` every 5 minutes and `wdlm_daily_maintenance` daily.

A **Lead Manager** menu then appears in the admin sidebar.

### Manual install (FTP/SFTP)

Unzip the archive and upload the `wpdesigner-lead-manager` folder to `wp-content/plugins/`, then activate the plugin under **Plugins**.

### WP-CLI

```bash
wp plugin install /path/to/wpdesigner-lead-manager-v1.1.0.zip --activate
```

## 3. First configuration (5 minutes)

1. **Lead Manager → Settings → General**: set the business name, admin (Reply-To) email and contact details.
2. **Settings → Form**: set the title, button label, success message, services, budgets and required fields.
3. **Settings → Notifications**: set the notification email, then click **Send test email**.
4. **Settings → Privacy**: set the consent text and privacy-policy URL, and review the retention options.
5. **Settings → Display**: set the colours, form width and border radius.
6. Add `[wpdesigner_lead_form]` to your contact page:
   - **Block editor**: add a *Shortcode* block.
   - **Elementor**: drag the *Shortcode* widget onto the page and paste the shortcode.
   - **Classic editor / widgets**: paste the shortcode.
7. Submit a test enquiry from the page while logged out, then check **Lead Manager → All Leads**.

## 4. Reliable reminders: real server cron (recommended)

WP-Cron runs only when someone visits the site. On low-traffic sites, follow-up reminders can arrive late. To make them run on time:

1. Add this line to `wp-config.php`, above “That's all, stop editing!”:
   ```php
   define( 'DISABLE_WP_CRON', true );
   ```
2. In your hosting control panel (cPanel → Cron Jobs, Plesk → Scheduled Tasks), add a job that runs every 5 minutes:
   ```
   */5 * * * * wget -q -O - https://example.com/wp-cron.php?doing_wp_cron >/dev/null 2>&1
   ```
   or, if WP-CLI is available:
   ```
   */5 * * * * cd /path/to/wordpress && wp cron event run --due-now >/dev/null 2>&1
   ```
3. Check **Lead Manager → Help → System status**, which shows the next scheduled run, and **Follow-ups**, which shows when the reminder processor last ran.

## 5. Behind Cloudflare or another reverse proxy

Rate limiting identifies visitors by a salted hash of `REMOTE_ADDR`. Behind a proxy or CDN, every visitor can appear to have the proxy's IP. If your origin server is reachable **only** through the proxy, add this to `wp-config.php`:

```php
define( 'WDLM_TRUSTED_IP_HEADER', 'HTTP_CF_CONNECTING_IP' ); // Cloudflare
// or 'HTTP_X_FORWARDED_FOR' for most other proxies
```

Do not set this if the server can be reached directly, because the header could then be spoofed.

## 6. Updating

Upload the new ZIP through **Plugins → Add Plugin → Upload Plugin** and choose **Replace current with uploaded**.

The schema is versioned. When the code is newer than the stored `wdlm_db_version`, the plugin runs `dbDelta()` and any versioned migrations automatically. These are **additive only**: they never drop tables, columns or rows, so existing leads are preserved.

**Upgrading from 1.0.0 to 1.1.0** adds one column (`custom_fields`) to the leads table and keeps your form looking exactly the same: any 1.0.0 default you never changed (business name, contact details, services, budgets, admin email template, corner radii) is saved as your setting, so the new generic defaults for fresh installs do not affect you. Your existing required-field choices become the starting point of the new field builder. Tested on WordPress 7.1.5 and 6.4.5 with 40 existing leads, notes and follow-ups: no row changed.

As always, back up the database and try the update on a staging copy first.

## 7. Deactivating and uninstalling

| Action | What happens |
|---|---|
| Deactivate | Scheduled events are removed. **All data and settings are kept.** |
| Delete (default) | Scheduled events are removed. **All data and settings are kept**, so reinstalling restores everything. |
| Delete with **Settings → Privacy → Delete all data on uninstall** ticked | The four tables, the plugin options and transients, and the plugin capabilities are removed permanently. |

Export your leads to CSV before enabling data deletion.

## 8. Multisite

- **Per-site activation**: each site gets its own tables (`wp_2_wdlm_leads`, …) and settings.
- **Network activation**: tables are created for every existing site, and for any site created later.
- **Uninstall**: each site follows its own *Delete all data on uninstall* setting.
- Super administrators always have access. Site administrators get the plugin capabilities on activation.

Multisite network activation and new-site provisioning were tested (see `TESTING.md`).

## 9. Troubleshooting installation

| Symptom | Fix |
|---|---|
| “requires PHP 8.2” notice | Ask your host to switch the site to PHP 8.2 or newer. The plugin does not load on older PHP versions, so the site is not affected. |
| Menu missing after activation | Your user needs the `wdlm_manage_leads` capability. Deactivate and reactivate the plugin as an administrator. |
| “Tables” shows red on the Help screen | The database user lacks the CREATE/ALTER privilege. Grant it, then deactivate and reactivate the plugin. |
| Reminder processor “Not scheduled” | Deactivate and reactivate the plugin, and check that `DISABLE_WP_CRON` has a real cron job configured. |
| Emails not arriving | See *Email troubleshooting* in `USER_GUIDE.md`. |
