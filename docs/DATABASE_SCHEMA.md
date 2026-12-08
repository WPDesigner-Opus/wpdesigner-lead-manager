# Database Schema: WPDesigner Lead Manager 1.1.0

Schema version: **1.1.0** (option `wdlm_db_version`). All tables use the site's `$wpdb->prefix`, the database charset/collation (`utf8mb4` on modern installs) and the InnoDB engine (server default). All datetimes are stored in **UTC** (`gmdate( 'Y-m-d H:i:s' )`) and converted to the site timezone for display.

```
wdlm_leads 1 ──< wdlm_notes        (lead_id)
           1 ──< wdlm_activities   (lead_id)
           1 ──< wdlm_followups    (lead_id)
wp_users   1 ──< leads.assigned_to / created_by, notes.user_id, activities.user_id,
                 followups.assigned_to / created_by / completed_by
```

Relationships are validated in PHP: a note or follow-up for a missing lead is rejected, and assignees must be existing users with the `wdlm_manage_leads` capability. Foreign-key constraints are not used, because `dbDelta()` does not manage them and many hosts use mixed engines. Deleting a lead removes its notes, activities and follow-ups in PHP (`Leads::delete()`).

## `{prefix}wdlm_leads`

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT(20) UNSIGNED | no | auto | Primary key |
| `name` | VARCHAR(191) | no | `''` | Customer name |
| `email` | VARCHAR(191) | no | `''` | Validated with `is_email()` |
| `phone` | VARCHAR(50) | no | `''` | Digits, spaces and `+ - ( ) .` only |
| `business_name` | VARCHAR(191) | no | `''` | |
| `service` | VARCHAR(191) | no | `''` | Website form: must match a configured option |
| `budget` | VARCHAR(100) | no | `''` | Website form: must match a configured option |
| `description` | LONGTEXT | yes | NULL | Plain text (max 10,000 chars) |
| `custom_fields` | LONGTEXT | yes | NULL | New in 1.1.0. JSON object of custom form answers: `{"cf_key": {"label", "type", "value"}}`. Labels are copied at submission time so answers stay readable after a field is renamed or removed. Sanitized on write; empty for leads without custom answers |
| `source` | VARCHAR(50) | no | `website_form` | `website_form`, `manual`, `phone`, `email`, `referral`, `social`, `whatsapp`, `other` |
| `status` | VARCHAR(30) | no | `new` | `new`, `contacted`, `qualified`, `proposal_sent`, `converted`, `lost` |
| `priority` | VARCHAR(20) | no | `medium` | `low`, `medium`, `high`, `urgent` |
| `assigned_to` | BIGINT(20) UNSIGNED | no | 0 | `wp_users.ID`, 0 = unassigned |
| `consent` | TINYINT(1) UNSIGNED | no | 0 | Privacy consent given |
| `consent_at` | DATETIME | yes | NULL | UTC time consent was recorded |
| `page_url` | VARCHAR(2048) | no | `''` | Submission page (same-site URLs only) |
| `referrer` | VARCHAR(2048) | no | `''` | Scheme, host and path only (no query string) |
| `ip_hash` | CHAR(64) | yes | NULL | HMAC-SHA256 of the IP with a site salt. **The full IP is never stored.** Cleared after *IP hash retention* days |
| `submission_hash` | CHAR(64) | yes | NULL | SHA-256 of email + service + description, used for duplicate detection |
| `is_archived` | TINYINT(1) UNSIGNED | no | 0 | |
| `archived_at` | DATETIME | yes | NULL | UTC |
| `created_by` | BIGINT(20) UNSIGNED | no | 0 | 0 = website visitor |
| `created_at` | DATETIME | no | | UTC |
| `updated_at` | DATETIME | no | | UTC, bumped on every change, note or follow-up |

**Indexes**: `PRIMARY (id)`, `status`, `priority`, `assigned_to`, `source`, `service`, `email`, `created_at`, `archived_created (is_archived, created_at)`, `submission_hash` and `ip_hash`.

## `{prefix}wdlm_notes`

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED, PK | |
| `lead_id` | BIGINT UNSIGNED | → `wdlm_leads.id` |
| `user_id` | BIGINT UNSIGNED | Author |
| `note` | LONGTEXT | Plain text (max 5,000 chars). **Internal only** |
| `created_at` | DATETIME | UTC |

**Indexes**: `PRIMARY (id)` and `lead_id`.

## `{prefix}wdlm_activities`

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED, PK | |
| `lead_id` | BIGINT UNSIGNED | → `wdlm_leads.id` |
| `user_id` | BIGINT UNSIGNED | Who acted (0 = website or system) |
| `action` | VARCHAR(50) | e.g. `created`, `status_changed`, `priority_changed`, `assigned`, `updated`, `archived`, `restored`, `note_added`, `note_deleted`, `followup_scheduled`, `followup_completed`, `followup_cancelled`, `followup_pending`, `followup_rescheduled`, `reminder_sent`, `reminder_failed`, `email_admin_sent`, `email_admin_failed`, `email_customer_sent`, `email_customer_failed` |
| `description` | TEXT | Human-readable text |
| `meta` | LONGTEXT | JSON, e.g. `{"from":"new","to":"contacted"}` |
| `created_at` | DATETIME | UTC |

**Indexes**: `PRIMARY (id)`, `lead_created (lead_id, created_at)` and `action`.

## `{prefix}wdlm_followups`

| Column | Type | Notes |
|---|---|---|
| `id` | BIGINT UNSIGNED, PK | |
| `lead_id` | BIGINT UNSIGNED | → `wdlm_leads.id` |
| `assigned_to` | BIGINT UNSIGNED | Reminder recipient |
| `due_at` | DATETIME | UTC |
| `description` | TEXT | |
| `status` | VARCHAR(20) | `pending`, `completed`, `cancelled` |
| `reminder_sent_at` | DATETIME NULL | Set atomically before sending, which prevents duplicates. Reset when rescheduled |
| `completed_at` | DATETIME NULL | UTC |
| `completed_by` | BIGINT UNSIGNED | |
| `created_by` | BIGINT UNSIGNED | |
| `created_at`, `updated_at` | DATETIME | UTC |

**Indexes**: `PRIMARY (id)`, `lead_id`, `status_due (status, due_at)`, `assigned_to` and `reminder (status, reminder_sent_at, due_at)`.

## Options and transients

| Name | Purpose | Autoload |
|---|---|---|
| `wdlm_db_version` | Installed schema version | yes |
| `wdlm_settings` | All settings (one array) | no |
| `wdlm_cache_version` | Statistics cache key; changed whenever leads change | yes |
| `wdlm_mail_log` | Last 20 email attempts: time, type, result, error (no addresses or bodies) | no |
| `wdlm_last_reminder_run` | Timestamp of the last reminder processor run | no |
| `wdlm_last_retention` | Last automatic-deletion result | no |
| `_transient_wdlm_s_*` | Cached statistics (10 minutes, invalidated on change) | |
| `_transient_wdlm_rl_*` | Rate-limit counters keyed by a hash of the IP hash | |
| `_transient_wdlm_form_errors_{user}` | Admin form error redisplay (2 minutes) | |

## Upgrades

`Database::maybe_upgrade()` runs on `plugins_loaded`. If `wdlm_db_version` is missing or older than the code's `WDLM_DB_VERSION`, it:

1. runs `dbDelta()` for all four tables, which adds missing tables, columns and indexes and widens columns, but **never drops anything**;
2. runs the version-specific migrations registered in `Database::run_migrations()`, which must be idempotent and non-destructive;
3. updates `wdlm_db_version`.

**1.1.0 migration** (`Database::migrate_110_keep_v1_defaults()`): for sites upgrading from 1.0.x, every 1.0 default that the site never saved is written to `wdlm_settings`, and input/button radii are derived from the saved form radius, so the form looks unchanged. Saved values are never overwritten. It runs once and is idempotent.

The `wdlm_settings` option gained these keys in 1.1.0: `fields` (field builder list), `after_submit`, `redirect_url`, `style_preset`, 13 color keys, `input_radius`, `button_radius`, `font_size`, `form_padding`, `form_columns`, `button_width`, `button_align`, `form_shadow`, `show_optional`. The 1.0 keys `required_fields`, `services` and `budgets` are still written (derived from the builder) for compatibility.

This upgrade path was tested: a column was removed and the version set back, and the upgrade restored the column with every lead row intact (see `TESTING.md`).

## Example queries

Dashboard figures use a single aggregate query per window, for example:

```sql
SELECT SUM(created_at BETWEEN %s AND %s) AS total,
       SUM(created_at BETWEEN %s AND %s AND status = 'converted') AS s_converted, ...
FROM wp_wdlm_leads;
```

Growth charts group in SQL by the site-offset date:

```sql
SELECT DATE_FORMAT(DATE_ADD(created_at, INTERVAL %d SECOND), '%Y-%m-%d') AS bucket, COUNT(*)
FROM wp_wdlm_leads WHERE created_at BETWEEN %s AND %s GROUP BY bucket;
```
