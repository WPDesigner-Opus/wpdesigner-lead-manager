=== WPDesigner Lead Manager ===
Contributors: wpdesigner
Tags: crm, leads, contact form, form builder, follow-ups
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A lightweight CRM: a drag-and-drop enquiry form with your own colors, plus leads, notes, follow-ups, reports and CSV export.

== Description ==

WPDesigner Lead Manager turns your website enquiries into a simple sales pipeline, without third-party services.

* **Enquiry form**: add it with the **Lead Form** block or the `[wpdesigner_lead_form]` shortcode (classic editor, widgets, Elementor's Shortcode widget). AJAX submission, validation, a honeypot, a minimum fill time, rate limiting and duplicate prevention.
* **Drag-and-drop field builder**: reorder fields, show or hide them, make them required, rename labels, add placeholders and help text, and add up to 20 custom fields (text, paragraph, email, phone, number, website, date, dropdown, radio buttons, checkbox). The server validates every submission against your saved fields.
* **Your colors**: 7 ready-made color presets (including a dark one) and 15 individual colors for the form background, text, labels, inputs, borders, button and button hover. Corner radius, font size, padding, one or two columns, button width and alignment, with a live preview and a contrast warning.
* **After submit**: show a message, hide the form, or redirect to a thank-you page.
* **Lead management**: statuses (New, Contacted, Qualified, Proposal Sent, Converted, Lost), priorities, assignees, search, filters, sorting, bulk actions, archive and restore.
* **Lead details**: internal notes, follow-ups and a full activity timeline.
* **Dashboard**: KPIs, a growth chart and breakdowns by status, service and source, with date filters. Every figure is calculated from your data.
* **Follow-ups**: email reminders through WP-Cron, sent exactly once.
* **Reports**: conversion by source and service.
* **CSV export**: protected against spreadsheet formula injection.
* **Emails**: admin notification and customer confirmation with editable templates.
* **Privacy**: no full IP addresses stored, WordPress personal data export and erase, optional retention, data kept on uninstall unless you opt in.
* **Lightweight**: no external libraries, CDNs or tracking. Assets load only where needed.

== Installation ==

1. Go to **Plugins → Add Plugin → Upload Plugin**, choose `wpdesigner-lead-manager-v1.1.0.zip`, then click **Install Now** and **Activate**. To update, upload the new ZIP and choose **Replace current with uploaded**.
2. Go to **Lead Manager → Settings**: set the notification email, then arrange your fields on **Form Fields** and pick colors on **Form Style**.
3. Add the **Lead Form** block or `[wpdesigner_lead_form]` to your contact page.
4. Click **Settings → Notifications → Send test email**.

For punctual reminders on low-traffic sites, set up a real server cron job. See `docs/INSTALLATION.md`.

== Frequently Asked Questions ==

= Does it work with Elementor? =

Yes. Add Elementor's **Shortcode** widget and paste `[wpdesigner_lead_form]`. No add-on is required.

= Why are emails not arriving? =

The plugin uses WordPress's `wp_mail()`. Many hosts need an SMTP plugin and SPF/DKIM records for reliable delivery. Use **Send test email** and check **Help → Recent email attempts**.

= Can I change the form fields? =

Yes. **Lead Manager → Settings → Form Fields** lets you drag fields into a new order, hide them, make them required, rename them and add custom fields. Answers to custom fields appear on the lead, in the admin email (`{custom_fields}`), in CSV exports and in personal data exports.

= Can I use different colors on different pages? =

Yes. Set the main look under **Settings → Form Style**, then use `[wpdesigner_lead_form preset="midnight"]` (or the block's Color preset option) for a different preset on one page. Presets: default, midnight, minimal, sunset, forest, royal, rose.

= Does it send data to other services? =

No. The plugin makes no external requests, loads nothing from CDNs and has no tracking. Emails are sent with your site's own `wp_mail()`.

= Who can see leads? =

Users with the `wdlm_manage_leads` capability. By default, that is administrators only.

= Is the visitor's IP address stored? =

No. Only a salted one-way hash is stored, for rate limiting, and it is deleted after the configured retention period.

= What happens to my data if I delete the plugin? =

It is kept, unless you tick **Settings → Privacy → Delete all data on uninstall** first.

= Does it work on multisite? =

Yes. Each site has its own tables and settings. Network activation provisions every existing and future site.

== Screenshots ==

1. Dashboard with KPIs and charts.
2. All Leads with filters and bulk actions.
3. Lead details with notes, follow-ups and timeline.
4. Reports.
5. Front-end enquiry form.
6. Drag-and-drop form field builder.
7. Form style presets with live preview.

== Changelog ==

= 1.1.0 =
* New: drag-and-drop form field builder with show/hide, required, labels, placeholders, help text, width and up to 20 custom fields. Server-side validation follows the saved fields.
* New: form style settings with 7 color presets, 15 colors (including button hover), corner radius, font size, padding, columns, button width and alignment, live preview and contrast warning.
* New: "Lead Form" block for the block editor.
* New: after-submit options (keep form, hide form, redirect to a thank-you page) and a `wdlm:submitted` JavaScript event.
* New: shortcode attributes `preset` and `class`.
* New: custom field answers in lead details, admin email (`{custom_fields}`, `{cf_…}`), CSV export and personal data export.
* Changed: generic defaults for new installs (site name, budgets without currency). Existing sites keep their current values and look.
* Tested with WordPress 6.4 to 7.1 and PHP 8.2 to 8.6.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.0 =
Adds a drag-and-drop form builder, color presets and a block. Your leads, settings and form appearance are kept.

= 1.0.0 =
First release.
