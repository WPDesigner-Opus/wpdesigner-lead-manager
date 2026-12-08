# Testing: WPDesigner Lead Manager 1.1.0

Every result below was **actually executed** on 5 December 2026 in an isolated development environment. Nothing was run against a production site, and wpdesigner.in was not accessed. Items that were *not* executed are listed in §5. Results for 1.0.0 are in the 1.0.0 test logs.

## 1. Test environment

| Component | Version |
|---|---|
| OS | Ubuntu 24.04 (container) |
| PHP | **8.6.0** (newest release, built from the official php-src tag), **8.3.6** (Ubuntu), **8.2.36** (declared minimum, built from php-src). Each run used the same PHP for WP-CLI and the web server (`php -S`) |
| Database | MariaDB 10.11.14 |
| WordPress | **7.1.5** (newest release) and **6.4.5** (minimum supported), single site, both upgraded in place from plugin 1.0.0 with 40 seeded leads, notes and follow-ups |
| Site settings | Pretty permalinks, `WP_ENVIRONMENT_TYPE=development`, `WP_DEBUG` + `WP_DEBUG_LOG` on |
| Browser | Chromium (headless) via Playwright 1.63 |
| Users | administrator, editor (no plugin capabilities), subscriber |
| Mail | No mail server: `wp_mail()` fails in this environment. Email content and placeholders are tested in the integration suite. |

## 2. Automated suites (in `tests/`, not shipped in the ZIP)

| Suite | File | What it covers | Tests |
|---|---|---|---|
| Static checks | `run-all.sh` | `php -l` on every PHP file (with the PHP under test), `node --check` on every JS file | all files |
| Integration | `run-tests.php` (inside WordPress via `wp eval-file`) | All 1.0 checks (schema, CRUD, validation, SQL injection/XSS payloads, stats, form, rate limiting, CSV, emails, cron, REST permissions, settings sanitization, privacy, timezone) **plus 70 new 1.1 checks**: builder sanitization (order, keys, types, caps, email lock), rendering in builder order, server-side validation of every custom field type, hidden fields ignored, storage/escaping of custom answers, `{custom_fields}` placeholders, CSV and personal-data export of custom answers, style sanitization and CSS-injection attempts, all 7 presets, redirect URL validation, block registration/rendering, and the 1.0 → 1.1 upgrade (data kept, saved values untouched, old defaults frozen, idempotent, generic defaults on fresh installs) | 250 |
| HTTP / security | `e2e/http.test.js` | Real HTTP requests: AJAX submission, nonces, honeypot, timing token, rate limit, REST CSRF, XSS rendering, CSV export, delete CSRF, subscriber and anonymous access | 47 |
| Browser UI | `e2e/ui.test.js` | Admin screens, dashboard, Quick Add, details, follow-ups, list tools, settings, reports, front-end form, phone and tablet layouts | 47 |
| **v1.1 builder / style / block** | `e2e/builder.test.js` (new) | Real mouse **drag and drop** of a field, arrow-button reordering, name renumbering, show/required toggles, live relabel, adding and removing custom fields, save and reload, front form follows the saved order, client and **server** rejection of a missing required custom field (browser check bypassed), lead details show custom answers, answers kept after a field is removed, preset → live preview, custom color, low-contrast warning, preview cannot leak into the settings form, saved colors and **hover color** applied on the front end, one-column layout, hide-after-submit, redirect-after-submit, phone layouts, Lead Form block in the block editor (preview and saved markup), no JavaScript errors | 47 |
| Lint | `phpcs.xml.dist` | WordPress Coding Standards 3 | whole plugin |

### Running them

```bash
# Requires WP-CLI, Node.js and Playwright, and a DEVELOPMENT WordPress site with the plugin active
# and users "subscriber" (password "sub") and "editor".
# The integration suite refuses to run when wp_get_environment_type() is 'production'.
tests/run-all.sh /path/to/wordpress http://localhost:8080 /tmp/screenshots
phpcs --standard=tests/phpcs.xml.dist
```

The suites create their own test leads and delete them afterwards; `run-all.sh` saves and restores the plugin settings around the v1.1 browser suite. Run them on a disposable site only.

## 3. Results

| Environment | Integration | HTTP / security | Browser UI | v1.1 builder/style/block | Total |
|---|---|---|---|---|---|
| WordPress 7.1.5 + **PHP 8.6.0** | 250 / 250 | 47 / 47 | 47 / 47 | 47 / 47 | **391 / 391** |
| WordPress 7.1.5 + PHP 8.3.6 | 250 / 250 | 47 / 47 | 47 / 47 | 47 / 47 | **391 / 391** |
| WordPress 7.1.5 + **PHP 8.2.36** | 250 / 250 | 47 / 47 | 47 / 47 | 47 / 47 | **391 / 391** |
| WordPress 6.4.5 + PHP 8.3.6 | 250 / 250 | 47 / 47 | 47 / 47 | 47 / 47 | **391 / 391** |

Full logs: `test-logs/test-run-wp71-php86.txt`, `test-run-wp71-php83.txt`, `test-run-wp71-php82.txt`, `test-run-wp64-php83.txt`.

**debug.log**: no notices, warnings or deprecations from the plugin (or from WordPress) in any of the four final runs, including PHP 8.6. During development, WordPress 6.4 logged a core warning when the block was rendered outside the block renderer; this was fixed before the final runs.

**WordPress Plugin Check** (official tool, version 2.2.0 from its GitHub repository) on the release build: **no errors**. Three warnings remain, all the same issue: the name "WPDesigner Lead Manager" and slug `wpdesigner-lead-manager` contain the restricted term "wp", which WordPress.org does not allow in plugin names or slugs. This only matters for the WordPress.org directory; the plugin is shared as a ZIP instead. Log: `test-logs/plugin-check-v1.1.0.txt`.

**Coding standards**: WPCS reports **0 errors** and 7 warnings (unused callback parameters and the parameter names `$do`, `$class`, `$default`), all reviewed. PHPCompatibility could not be run this time because its released package was not installable here; the suites were instead **executed** on PHP 8.2, 8.3 and 8.6.

## 4. Additional checks executed

| Check | Result |
|---|---|
| In-place upgrade 1.0.0 → 1.1.0 on WP 7.1.5 and 6.4.5 with 40 leads, notes, follow-ups, activities | Every lead row identical before and after (compared column by column against a database snapshot); notes unchanged; `custom_fields` column added; schema version 1.1.0 |
| Upgraded site keeps its look and settings | 1.0 defaults (business name, contact details, services, budgets in ₹, admin template, radii) saved for the site; the front-end form renders as before (screenshot compared) |
| **Fresh install** of `wpdesigner-lead-manager-v1.1.0.zip` into a new WordPress 7.1.5 site on PHP 8.6 | Activated; 4 tables, cron events; defaults use the site name and generic budgets (no wpdesigner.in or ₹); all 12 admin screens HTTP 200 without PHP errors; Lead Form block page submits a lead; no JavaScript errors |
| Release ZIP contents | 73 files, no `tests/`, no logs or secrets |
| Translation template | Regenerated with `wp i18n make-pot` (includes the block and JS strings) |
| No external requests | No new HTTP calls, CDNs or tracking added; all assets local |

## 5. Not executed (honest gaps)

| Item | Why | Mitigation |
|---|---|---|
| PHP 8.4 and 8.5 | Not built (time); 8.2, 8.3 and 8.6 were run | 8.6 is newer than both and produced no deprecations |
| Multisite re-run for 1.1 | Not repeated | No multisite-specific code changed; 1.0 multisite results still apply |
| **Elementor** | Cannot be downloaded here (wordpress.org blocked) | Shortcode path unchanged; the block editor was tested instead |
| Real email delivery | No mail server | Placeholders, custom-field block and escaping tested in the integration suite |
| MySQL 5.7 / 8.0 | Only MariaDB available | Only a nullable LONGTEXT column was added |
| Safari, Firefox; real touch devices | Only Chromium | Native HTML drag and drop plus arrow buttons, which work on touch screens without dragging |
| Screen-reader testing with NVDA/VoiceOver | Not available | Labels, live-region announcements and keyboard controls added; not verified with a real screen reader |
| WordPress.org review | Not applicable: you chose to share the ZIP yourself | Plugin Check run locally |

## 6. Manual test checklist for your staging site

1. Install the ZIP and activate it (or upload it over 1.0.0 and choose **Replace current with uploaded**). The **Lead Manager** menu appears and your existing leads are still there.
2. Settings → Notifications → **Send test email**, then check the inbox.
3. Add `[wpdesigner_lead_form]` to a page (or an Elementor Shortcode widget). Submit it while logged out.
4. The lead appears in **All Leads** and the counts on the dashboard go up. You receive the admin email and the customer receives the confirmation.
5. Submit the same enquiry again within the duplicate window. It is not stored twice.
6. Open the lead: change status, add a note, schedule a follow-up a few minutes ahead. Check the timeline.
7. Wait for the reminder (or run `wp cron event run wdlm_process_reminders`). It arrives once.
8. Export CSV and open it in Excel or Google Sheets. Check the characters and that internal notes are absent.
9. Log in as an editor or subscriber. The CRM is not accessible.
10. Check the form on a phone.
11. Settings → **Form Fields**: drag a field to a new position, add a custom field, save, and check the contact page.
12. Settings → **Form Style**: pick a preset, change the button hover color, save, and hover over the button on the contact page.
13. Add the **Lead Form** block to a test page in the block editor and submit it.
