# Changelog

All notable changes to WPDesigner Lead Manager are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [1.1.0] - 2026-12-05

### Added
- Drag-and-drop form field builder (Settings → Form Fields): reorder by drag or arrow buttons, show/hide, required, label, placeholder, help text, width, options; up to 20 custom fields of 10 types. Server-side validation follows the saved configuration.
- Form Style tab: 7 color presets, 15 colors including button hover, corner radii, font size, padding, columns, button width/alignment, shadow, "(optional)" tag; live preview and a low-contrast warning.
- "Lead Form" block for the block editor (server-rendered, no build step).
- After-submit options: keep form, hide form, or redirect to a thank-you page. `wdlm:submitted` browser event.
- Shortcode attributes `preset` and `class`.
- `custom_fields` column on the leads table; custom answers shown on lead details and included in admin emails (`{custom_fields}`, `{cf_…}`), CSV exports and personal data exports.

### Changed
- Generic defaults for new installs (site name as business name, budgets without currency, no author-specific contact details). Sites upgrading from 1.0.0 keep their previous values and appearance.
- The Display tab is now "Form Style"; service/budget options and required fields moved to the "Form Fields" tab.
- Button hover uses a configurable color instead of a brightness filter.

### Compatibility
- Tested with WordPress 7.1.5 and 6.4.5 and PHP 8.6.0, 8.3.6 and 8.2.

## [1.0.0] - 2026-12-02

First public release.

### Added
- Custom tables `wdlm_leads`, `wdlm_notes`, `wdlm_activities` and `wdlm_followups`, created with `dbDelta()`, with a versioned, additive-only upgrade routine.
- Admin app with Dashboard, All Leads, Add New Lead, Follow-ups, Reports, Settings and Help screens. Responsive layout: drawer navigation on phones and a collapsible sidebar on tablets.
- Dashboard with 10 KPI widgets, a lead growth chart, charts by status, service and source, recent leads, upcoming and overdue follow-ups, a Quick Add modal, and period filters (7, 30, 90 days, 12 months, custom). All figures come from SQL aggregation with cache invalidation.
- Lead management: create, edit, archive, restore, delete; search, filters, sorting, pagination, bulk actions and inline status/priority updates.
- Lead details page with a quick update bar, internal notes, follow-ups and an activity timeline.
- Follow-ups with assignees, a reminder email sent exactly once via WP-Cron, and complete/cancel/reopen actions.
- `[wpdesigner_lead_form]` shortcode with AJAX submission, client- and server-side validation, a honeypot, a signed minimum-fill-time token, rate limiting, duplicate prevention and configurable required fields. Cache-friendly nonce refresh. Works in Elementor's Shortcode widget.
- Administrator notification and customer confirmation emails with editable templates and placeholders, a test-email button and a failure log.
- Reports with breakdowns and conversion by source and service.
- Streaming CSV export (all, filtered, selected, period) with formula-injection protection and optional internal notes.
- Settings: General, Form, Notifications, Privacy and Display.
- Privacy: salted IP hashes only (expiring), WordPress personal data exporter and eraser, optional automatic retention, suggested privacy-policy text, and data kept on uninstall unless you opt in.
- REST API namespace `wdlm/v1` (authenticated only).
- Custom capabilities `wdlm_manage_leads`, `wdlm_export_leads`, `wdlm_delete_leads` and `wdlm_manage_settings`.
- Multisite support: per-site tables, network activation and provisioning of new sites.
- Translation template `languages/wpdesigner-lead-manager.pot`.
- Developer hooks: `wdlm_lead_created`, `wdlm_form_lead_created`, `wdlm_lead_updated`, `wdlm_before_lead_delete`, `wdlm_leads_exported`, `wdlm_email_layout_template` and `wdlm_client_ip`.
