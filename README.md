# WPDesigner Lead Manager

A lightweight, self-contained CRM for WordPress. It collects website enquiries through an AJAX form that you can build by drag and drop and style with your own colors, stores them in custom MySQL tables, and gives your team a dashboard for statuses, priorities, internal notes, an activity timeline, follow-up reminders, reports and CSV export.

| | |
|---|---|
| Version | 1.1.0 |
| Slug / text domain | `wpdesigner-lead-manager` |
| PHP namespace | `WPDesigner\LeadManager` |
| Requires | WordPress 6.4+ and PHP 8.2+ (MySQL 5.7+/MariaDB 10.4+) |
| Tested on | WordPress 7.1.5 and 6.4.5; PHP 8.6.0, 8.3.6 and 8.2 (see `docs/TESTING.md`); MariaDB 10.11 |
| Licence | GPL-2.0-or-later |
| Author | [WPDesigner](https://wpdesigner.in/) |

## Features

- **Enquiry form**: the `[wpdesigner_lead_form]` shortcode works anywhere, including Elementor's Shortcode widget. It has AJAX submission, client- and server-side validation, a honeypot, a minimum fill time, rate limiting, duplicate prevention, and is responsive and accessible.
- **Drag-and-drop form builder** (new in 1.1): reorder fields, show/hide, required, labels, placeholders, help text, half/full width, and up to 20 custom fields (text, paragraph, email, phone, number, website, date, dropdown, radio, checkbox). Server-side validation always follows the saved configuration.
- **Form styling** (new in 1.1): 7 color presets and 15 individual colors (background, border, title, text, labels, inputs, accent, button, button hover, errors), corner radii, font size, padding, columns, button width/alignment and shadow, with a live preview and a contrast warning. A per-page `preset` shortcode attribute.
- **Block editor** (new in 1.1): a server-rendered "Lead Form" block with title, intro, button text and preset options.
- **After submit** (new in 1.1): keep the form, hide it, or redirect to a thank-you page; a `wdlm:submitted` browser event for analytics.
- **Lead management**: create, view, edit, archive, restore and delete leads. Search, filter (status, priority, source, service, assignee, date range), sort, paginate and run bulk actions. Status and priority can be changed inline.
- **Lead details**: customer, contact and project information, a quick status/priority/assignee bar, private internal notes, follow-ups and a complete activity timeline that records who did what and when.
- **Dashboard**: 10 KPI widgets, a lead growth chart, and charts by status, service and source. Also shows recent leads, upcoming and overdue follow-ups, a Quick Add modal, and filters for 7, 30 or 90 days, 12 months or a custom range. Every figure comes from SQL aggregation.
- **Follow-ups**: schedule, assign, complete, cancel or reopen follow-ups. WP-Cron sends email reminders, and each reminder is sent exactly once.
- **Reports and CSV**: breakdowns by status, priority, service and source, plus conversion by source and service. CSV export covers all, filtered, selected or date-range leads, with protection against formula injection.
- **Emails**: administrator notification and customer confirmation, with editable subjects and templates, a test-email button and a failure log.
- **Privacy**: no full IP addresses are stored, salted IP hashes expire, automatic retention is optional, the plugin works with WordPress's personal-data export and erase tools, and data is kept on uninstall unless you opt in to deleting it.
- **Built natively**: WordPress APIs only, with no external libraries, CDNs or page-load HTTP requests. Assets load only on the plugin's own admin pages and on pages that render the shortcode.

## Quick start

1. Download `wpdesigner-lead-manager-v1.1.0.zip` from the [latest release](https://github.com/WPDesigner-Opus/wpdesigner-lead-manager/releases/latest) (use the release ZIP, not GitHub's "Source code" download, which includes the test suite).
2. Go to **Plugins → Add Plugin → Upload Plugin**, choose that ZIP, then click **Install** and **Activate**.
3. Open **Lead Manager → Settings**: set the notification email, arrange fields on **Form Fields** and pick colors on **Form Style**.
4. Add the **Lead Form** block or `[wpdesigner_lead_form]` to your contact page (in Elementor, use the **Shortcode** widget).
5. Click **Settings → Notifications → Send test email** to confirm your server can send mail.

## Screenshots

| Dashboard | Leads |
|---|---|
| ![Dashboard](.github/screenshots/dashboard-desktop.png) | ![Leads](.github/screenshots/leads-desktop.png) |
| **Lead details** | **Reports** |
| ![Lead details](.github/screenshots/lead-details.png) | ![Reports](.github/screenshots/reports.png) |
| **Form builder** | **Form style** |
| ![Form builder](.github/screenshots/form-builder.png) | ![Form style](.github/screenshots/form-style.png) |
| **Front-end form** | **Block editor** |
| ![Front-end form](.github/screenshots/form-front.png) | ![Block editor](.github/screenshots/block-editor.png) |

## Documentation

| Document | Contents |
|---|---|
| [`docs/INSTALLATION.md`](docs/INSTALLATION.md) | Requirements, install, update, cron setup, uninstall, multisite |
| [`docs/USER_GUIDE.md`](docs/USER_GUIDE.md) | Configuration and day-to-day use of every screen, shortcode reference, troubleshooting |
| [`docs/DATABASE_SCHEMA.md`](docs/DATABASE_SCHEMA.md) | Tables, columns, indexes, relationships, upgrades |
| [`docs/SECURITY.md`](docs/SECURITY.md) | Security model and review, privacy, hardening options |
| [`docs/TESTING.md`](docs/TESTING.md) | Automated and manual tests, executed results, how to re-run |
| [`docs/CHANGELOG.md`](docs/CHANGELOG.md) | Version history |
| `readme.txt` | WordPress.org-style readme |

## Architecture

```
wpdesigner-lead-manager.php   Bootstrap: header, constants, class-map autoloader, hooks
uninstall.php                 Opt-in data removal (keeps data by default)
includes/
  class-plugin.php            Wires components to hooks, cron schedules, multisite provisioning
  class-activator.php         Tables, capabilities, default option, cron events
  class-deactivator.php       Clears cron events (keeps data)
  class-database.php          Schema (dbDelta), versioning, safe upgrades
  class-leads.php             Lead validation, CRUD, query builder (search/filter/sort/paginate)
  class-notes.php             Internal notes
  class-activities.php        Activity timeline (audit trail)
  class-followups.php         Follow-ups and the due-reminder processor
  class-stats.php             SQL-aggregated dashboard/report figures with cache invalidation
  class-notifications.php     wp_mail() emails, templates, failure log
  class-security.php          Capabilities, IP hashing, rate limiting, CSV cell escaping
  class-rest-api.php          wdlm/v1 REST routes with permission callbacks
  class-csv-export.php        Streaming CSV export
  class-settings.php          Settings API registration, defaults and sanitization
  class-form-fields.php       Field builder config, sanitization and custom-field validation
  class-form-style.php        Color presets, style settings and CSS custom properties
  class-block.php             "Lead Form" block (server-rendered)
  class-privacy.php           Retention, IP-hash expiry, personal data exporter/eraser
admin/                        Admin controller, views, scoped CSS/JS (charts are dependency-free SVG)
public/                       Shortcode, AJAX form handler, form CSS/JS
blocks/lead-form/             block.json and the editor script (no build step)
templates/emails/layout.php   HTML email wrapper (overridable via filter)
languages/                    Translation template (.pot)
docs/                         Documentation
```

Development-only material (the `tests/` folder) is kept out of the release ZIP.

## Hooks for developers

| Hook | Type | Purpose |
|---|---|---|
| `wdlm_lead_created( $id, $row )` | action | After any lead is created |
| `wdlm_form_lead_created( $id )` | action | After a website-form lead is stored (emails are sent from here) |
| `wdlm_lead_updated( $id, $changes, $old )` | action | After a lead is updated |
| `wdlm_before_lead_delete( $id )` | action | Before a lead and its related rows are deleted |
| `wdlm_leads_exported( $count, $args )` | action | After a CSV export |
| `wdlm_email_layout_template` | filter | Path of the HTML email layout |
| `wdlm_client_ip` | filter | Visitor IP used for rate limiting (never stored) |
| `wdlm:submitted` | browser event | Fired on the form element after a successful submission (for analytics) |

## Known limitations (v1.1.0)

- **Distribution**: the plugin is shared as a ZIP, not through the WordPress.org directory (its rules do not allow "WP" in a plugin name). Sites do not get automatic update notices; updates are installed by uploading the new ZIP.
- **Elementor**: the shortcode is rendered through standard `do_shortcode()`, which is exactly what Elementor's Shortcode widget calls. Elementor itself was not installed during testing.
- **WP-Cron** runs only when the site gets visits. For punctual reminders, set up a real server cron job (see `docs/INSTALLATION.md`).
- **Email delivery** depends on your server or SMTP setup. The plugin reports whether `wp_mail()` accepted a message, not whether it reached the inbox.
- **Chart time buckets** use the site's current UTC offset. Around a daylight-saving change, a lead created near midnight can land in the neighbouring day. Lists and details always show exact local times.
- **Roles**: only administrators get the plugin capabilities on activation. Giving them to other roles needs a role-editor plugin or code (see `docs/SECURITY.md`).
- The lead list shows up to 200 users in the assignee dropdowns.

## Future development recommendations

1. Add a role and permission settings screen, for example a "Sales" role that can manage leads but not settings or exports.
2. Track email opens and replies, and keep a two-way email log on the lead timeline.
3. Add webhooks and integrations (Slack/WhatsApp notifications, Google Sheets sync, Zapier).
4. Add a Kanban pipeline view with drag-and-drop status changes.
5. Support custom form fields and multiple forms, with a different service list per form.
6. Add CSV import with field mapping and duplicate merging.
7. Add per-user dashboards ("My leads", "My follow-ups") and calendar (ICS) feeds for follow-ups.
8. Support optional reCAPTCHA or Cloudflare Turnstile for high-spam sites.
9. Add a scheduled PDF or email summary report (weekly KPIs).
10. Add a PHPUnit suite based on the WordPress test library and a CI matrix (PHP 8.2–8.4, WP 6.4–latest).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
