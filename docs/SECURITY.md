# Security & Privacy Review: WPDesigner Lead Manager 1.1.0

This document describes the security model and the results of the internal review done before release. It is a self-review backed by automated tests (see `TESTING.md`), not an independent third-party audit.

## 1. Summary

| Area | Control | Verified by |
|---|---|---|
| Access control | Custom capabilities checked on every admin screen, admin-post handler, AJAX action and REST route | Integration + HTTP tests (subscriber, editor, logged-out) |
| CSRF | WordPress nonces on every state-changing request; REST requires `X-WP-Nonce` | HTTP tests (missing/invalid nonce rejected) |
| SQL injection | `$wpdb->prepare()` for every value; table names from a whitelist; ORDER BY columns from a whitelist; LIMIT/OFFSET cast to int | Integration tests with injection payloads; WPCS `WordPress.DB` sniffs |
| XSS | Input sanitised on save, output escaped late (`esc_html`, `esc_attr`, `esc_url`, `wp_kses`); JS renders with `textContent`; JSON inlined with `JSON_HEX_*` flags | Integration + browser tests with `<script>`/`<img onerror>` payloads |
| CSV injection | Cells starting with `= + - @ TAB CR \| %` are prefixed with `'`; control characters removed | Integration + HTTP tests |
| Email header injection | CR/LF stripped from subjects, names and Reply-To; addresses validated with `is_email()` | Integration tests |
| Spam/abuse | Honeypot, minimum fill time (HMAC-signed timestamp), rate limiting, duplicate detection | Integration + HTTP tests |
| Privacy | No full IP stored; salted hash expires; personal data exporter/eraser; opt-in retention; data kept on uninstall unless opted in | Integration tests |
| Coding standards | WordPress Coding Standards (WPCS 3) and PHPCompatibilityWP (8.2+) | Clean scan, see `TESTING.md` |

No known open security issues at release.

## 2. Capabilities

| Capability | Grants |
|---|---|
| `wdlm_manage_leads` | View the CRM, create/edit/archive leads, notes, follow-ups, dashboard, reports |
| `wdlm_export_leads` | CSV export |
| `wdlm_delete_leads` | Permanent deletion of leads and notes |
| `wdlm_manage_settings` | Settings screen and the test-email button |

Only the **administrator** role receives them on activation (on multisite, super admins always pass). Uninstall removes them only when *Delete all data on uninstall* is enabled.

## 3. Giving access to other roles

Use a role-editor plugin, or add code such as this in a site-specific plugin:

```php
add_action( 'init', function () {
	$role = get_role( 'editor' );
	if ( $role && ! $role->has_cap( 'wdlm_manage_leads' ) ) {
		$role->add_cap( 'wdlm_manage_leads' ); // view and manage leads only
	}
} );
```

Grant `wdlm_export_leads`, `wdlm_delete_leads` and `wdlm_manage_settings` only to people who need them. Lead assignees must hold `wdlm_manage_leads`.

## 4. Request handling

- **Admin forms** post to `admin-post.php` (`wdlm_save_lead`, `wdlm_lead_action`, `wdlm_bulk`, `wdlm_export`, `wdlm_test_email`). Each handler checks the capability, then `check_admin_referer()`, then whitelists every input.
- **Settings** use the Settings API with `option_page_capability_wdlm_settings` mapped to `wdlm_manage_settings`; every field passes through `Settings::sanitize()` (type casting, clamping, whitelists, `sanitize_email`, `esc_url_raw`, `sanitize_hex_color`, `wp_kses` for templates).
- **REST API** (`wdlm/v1`) routes all declare `permission_callback`; there are no public routes. Arguments are declared with types and sanitise/validate callbacks. Responses never include `ip_hash` or `submission_hash`.
- **Public AJAX** (`wdlm_submit_lead`, `wdlm_form_token`) is the only unauthenticated entry point. It verifies a nonce, the honeypot, a signed timestamp and the rate limit, then validates every field server-side. Service/budget must match configured options; page URL is accepted only for the same host; referrer is reduced to scheme, host and path.
- **Direct file access**: every PHP file starts with `defined( 'ABSPATH' ) || exit;`, and every directory has an `index.php`.

## 5. Data protection

- **IP addresses**: the visitor IP is used only to compute `HMAC-SHA256(ip, wp_salt('auth') . 'wdlm_ip')`. The hash is stored for rate limiting and abuse review and is cleared after *IP hash retention* days (default 30) by the daily maintenance job.
- **Internal notes** are never shown on the front end, never emailed and excluded from CSV unless the exporter ticks *Include notes*.
- **Emails**: customer values are escaped before they are placed into templates. The mail log stores time, type, result and error message only, never recipients or bodies.
- **Personal data tools**: registered with WordPress's exporter and eraser, keyed by email address. Erasure deletes the person's leads together with their notes, activities and follow-ups.
- **Retention**: automatic deletion is off by default. When enabled it deletes leads older than the configured period, scoped to closed (converted/lost), archived or all leads.
- **Uninstall**: keeps data unless the administrator opts in.
- **No external calls**: the plugin makes no HTTP requests, loads no third-party scripts, fonts or CDNs, and sends no telemetry.

## 6. Hardening options

| Option | Where |
|---|---|
| Trust a proxy header for visitor IP (only if the origin is reachable exclusively through the proxy) | `define( 'WDLM_TRUSTED_IP_HEADER', 'HTTP_CF_CONNECTING_IP' );` |
| Override the visitor IP used for rate limiting | `wdlm_client_ip` filter |
| Stricter rate limit / longer duplicate window / longer minimum fill time | Settings → Form |
| Real server cron | `INSTALLATION.md` §4 |
| Disable the REST API for non-logged-in users site-wide | Not required by this plugin (all its routes need authentication) |

## 7. Review notes and residual risks

- **Rate limiting** is per IP hash and stored in transients. Behind a proxy without `WDLM_TRUSTED_IP_HEADER`, all visitors share one bucket; on sites with a persistent object cache, counters live there.
- **Honeypot and timing checks** stop simple bots, not targeted attackers. CAPTCHA integration is listed as a future enhancement.
- **CSV files** are protected against formula injection, but they still contain personal data. Store and share them carefully.
- **Administrators** can use HTML in email templates; this is filtered through `wp_kses` with a small allow-list.
- **Debug output**: the plugin writes nothing to logs except WordPress's own handling of PHP errors.

## 7a. Review of the 1.1.0 additions

- **Field builder**: the configuration is saved through the Settings API (nonce and `wdlm_manage_settings`-style capability check as before). Keys must match `cf_[a-z0-9_]{1,30}`, types come from a fixed list, labels/options are stripped of HTML, options are capped at 100 per field and custom fields at 20. Email can never be hidden or made optional.
- **Submissions**: the server builds its rules from the saved configuration only. Hidden fields are ignored even if posted, dropdown/radio values must match the configured options, numbers/dates/URLs/emails/phones are validated, arrays are rejected, and stored answers are sanitized again before they are written as JSON.
- **Output**: custom labels and answers are escaped everywhere (form, lead details, emails, CSV with formula-injection protection, personal data export). Website answers are linked only when they are valid http(s) URLs, with `rel="noopener noreferrer nofollow"`.
- **Styles**: no user CSS is printed. Colors must be 6-digit hex values and numbers are clamped; they become CSS custom properties in an escaped `style` attribute. The settings preview is inert and has no named inputs, so it cannot be submitted or alter what is saved.
- **Redirects**: the thank-you URL must be http(s) (`esc_url_raw`); `javascript:` and other schemes are rejected.
- **Block**: server-rendered with sanitized attributes; it renders through the same escaped shortcode code path.
- No external requests, CDNs, tracking or "phone home" were added.

## 8. Reporting a vulnerability

Contact WPDesigner through https://wpdesigner.in/ with steps to reproduce. Please do not disclose publicly before a fix is available.
