# User Guide: WPDesigner Lead Manager 1.1.0

All screens are under **Lead Manager** in the WordPress admin. The plugin's own dark sidebar on the left of each screen switches between them. On a phone, tap **Menu** to open it as a drawer. On a tablet, it collapses to icons and the arrow button expands it.

---

## 1. Dashboard

| Widget | Meaning |
|---|---|
| Total Leads | Leads created in the selected period |
| New / Contacted / Qualified / Converted / Lost | Leads created in the period whose *current* status is that value |
| Conversion Rate | Converted ÷ Total for the period |
| Leads This Month | Created since the 1st of this month (site timezone) |
| Last 30 Days / Last 12 Months | Fixed rolling windows that don't change with the period filter |

- **Period filter**: Last 7 days, 30 days, 90 days, 12 months, or a custom range. Choosing a period refreshes the figures and charts instantly without reloading the page.
- **Charts**: lead growth (daily for up to 92 days, monthly beyond that), and leads by status, service and source.
- **Recent leads**, **Upcoming follow-ups** and **Overdue follow-ups** each link to the full lists.
- **Quick Add Lead** opens a short form and takes you to the new lead.

All figures come from live database queries. Archived leads still count in statistics, because archiving only tidies the lead list.

## 2. All Leads

- **Tabs**: *Active* (default), *Archived* and *All*.
- **Search** matches name, email, phone, business name and service. Typing a number such as `42` or `#42` also finds lead ID 42.
- **Filters**: status, priority, source, service, assigned user and created-date range. **Reset** clears them all.
- **Sorting**: click a column heading (Customer, Service, Source, Status, Priority, Created). Click it again to reverse the order.
- **Pagination**: the page size comes from *Settings → General → Leads per page* (20 by default).
- **Inline status and priority**: change the coloured dropdown in a row. It saves immediately and records an activity.
- **Bulk actions**: tick rows (or the header box for all), choose an action and click **Apply**. You can change status or priority, archive, restore, *Export selected (CSV)*, or *Delete permanently*. Destructive actions ask for confirmation.
- **Export filtered** downloads exactly what the current search and filters show. **Export all** downloads every lead.
- Row icons: **View**, **Edit** and **Delete** (asks for confirmation).

## 3. Add New Lead / Edit Lead

Use these for enquiries that arrive by phone, email, WhatsApp, referral and so on. Name and email are required. The phone number may contain digits, spaces and `+ - ( ) .`. Set the source so reports stay accurate. If the form doesn't validate, the error is shown and what you typed is kept.

## 4. Lead details

- **Header actions**: Edit, Archive/Restore and Delete. Delete removes the lead with all its notes, activities and follow-ups.
- **Quick update bar**: change status, priority or assignee. Each change saves instantly and appears in the timeline.
- **Customer, contact and project cards**: these include consent (with its date), source, the page the enquiry was submitted from, and the referrer (domain and path only). The email and phone fields are clickable links.
- **Internal notes**: private notes for your team. They are never shown to customers, never emailed, and left out of CSV exports unless you ask for them.
- **Follow-ups**: pick a date and time (site timezone), an assignee and a description, then click **Schedule**. Use **Complete**, **Cancel** or **Reopen** to manage them. Overdue items are highlighted, and a *Reminder sent* badge shows once the email has gone.
- **Activity timeline**: every important change, recording who made it and when. This covers creation, status, priority and assignment changes, edited fields, notes, follow-ups, archive and restore, and email results.

## 5. Follow-ups

- **Tabs**: Upcoming, Overdue, Completed, Cancelled and All. You can also filter by assignee.
- **Schedule a follow-up**: type at least two characters of a lead's name, email or `#ID`, pick the lead from the results, set the date, time and description, then click **Schedule**.
- **Reminder emails**: these go to the assigned user, by default 30 minutes before the due time (*Settings → Notifications*). Each follow-up is reminded only once. Rescheduling it re-arms the reminder.
- The top card shows when the reminder processor last ran. If it says “Not yet” or is hours old, set up a real cron job (see `INSTALLATION.md` §4).

## 6. Reports

Pick a period to see the totals, conversion rate and growth chart, plus breakdowns by status, priority, service and source. **Conversion by source** and **Conversion by service** tables show leads, converted, lost and rate. **Export this period (CSV)** downloads every lead created in the selected range.

## 7. Settings

| Tab | Options |
|---|---|
| General | Business name, admin (Reply-To) email, contact details for emails, date display (site timezone or UTC), default status for new leads, leads per page |
| Form | Title, intro text, button label, success message, after-submit behaviour (keep form, hide form, redirect) and redirect URL, rate limit (submissions per minutes), duplicate window (hours), minimum fill time (seconds) |
| Form Fields | Drag-and-drop field builder (see §8a) |
| Form Style | Color presets, 15 colors, layout options and live preview (see §8b) |
| Notifications | Admin notification on/off, notification address, admin subject and template, customer confirmation on/off, customer subject and template, follow-up reminder on/off, lead time, reminder subject and template, **Send test email** |
| Privacy | Consent text, privacy-policy URL, automatic deletion (off by default; period; converted/lost only, archived only, or all), IP-hash retention in days, delete all data on uninstall |

### Email placeholders

`{customer_name}` `{customer_email}` `{customer_phone}` `{business}` `{service}` `{budget}` `{description}` `{custom_fields}` `{lead_id}` `{admin_link}` `{site_name}` `{site_business_name}` `{contact_details}`. Reminders also support `{due_at}` and `{followup_description}`.

Each custom field also has its own placeholder, `{cf_…}`, using the field's key. If the admin template contains neither `{custom_fields}` nor any `{cf_…}`, custom answers are added at the end of the admin email automatically, so nothing is missed.

Templates allow basic HTML (`p`, `br`, `strong`, `em`, `a`, `ul`, `ol`, `li`, `h2`, `h3`, `hr`, `span`, `div`). Customer-supplied values are always escaped.

## 8a. Form Fields (drag-and-drop builder)

*Lead Manager → Settings → Form Fields* lists every field in the order the form shows them.

- **Reorder**: drag a row by its handle, or use the up/down arrow buttons (keyboard and touch friendly). Screen readers announce the new position.
- **Show**: untick to hide a field. Hidden fields are ignored by the server even if someone posts them.
- **Required**: tick to make a field mandatory. The browser checks it, and the server checks it again.
- **Pencil**: change the label, placeholder, help text and width (half or full). Dropdowns and radio buttons have an options box (one per line). For the built-in Service and Budget fields, an empty options box hides the field.
- **Add custom field**: text, paragraph, email, phone, number, website, date, dropdown, radio buttons or a single checkbox (for example "I accept the terms"). Up to 20.
- **Remove**: custom fields can be removed. Answers already stored with leads are kept and still shown on the lead and in CSV exports ("Other Details").
- **Email** is always shown and required, so you can reply. Consent wording and the privacy link are set on the Privacy tab.

Click **Save Settings** to publish. If you try to leave with unsaved changes, the browser asks first.

Custom answers appear on the lead details screen ("Additional details"), in the admin email, in CSV exports (one column per current custom field) and in WordPress's personal data export. The personal data eraser removes them with the lead.

## 8b. Form Style

*Lead Manager → Settings → Form Style* has three parts and a live preview:

- **Color presets**: Classic Blue, Midnight (dark), Minimal Mono, Sunset Orange, Forest Green, Royal Purple and Rose. Picking one fills in every color; changing any color afterwards switches to *Custom*.
- **Colors**: form background and border, title, text, intro/help text, labels, input background/text/border, accent (focus ring, links, checkboxes), button background and text, button hover background and text, errors.
- **Layout**: maximum width, form/input/button corner radius, base font size, inner padding, one or two columns, button width and alignment, shadow, and whether to show "(optional)" next to optional fields.

A warning appears when a text color and its background have low contrast (below 4.5:1), which can make the form hard to read.

## 8. The enquiry form

Add it with the **Lead Form** block (search for "lead" in the block inserter) or the shortcode:

```
[wpdesigner_lead_form]
[wpdesigner_lead_form title="Get a quote" button_text="Request Quote" show_title="yes" show_intro="no" preset="midnight" class="my-form"]
```

| Attribute | Default | Description |
|---|---|---|
| `title` | Settings → Form title | Heading above the form |
| `button_text` | Settings → Button label | Submit button text |
| `show_title` | `yes` | `no` hides the heading |
| `show_intro` | `yes` | `no` hides the intro text |
| `preset` | Settings → Form Style | Use another color preset on this page: `default`, `midnight`, `minimal`, `sunset`, `forest`, `royal`, `rose` |
| `class` | empty | Extra CSS class names on the form wrapper |

The block has the same options in its sidebar.

**Fields**: by default Full Name, Email (always required), Phone, Business Name, Service, Budget, Project Description and Privacy Consent. Change them on *Settings → Form Fields*.

**After a successful submission**: show the success message and keep the form (default), show the message and hide the form, or redirect to a thank-you page (*Settings → Form*). Developers can listen for the `wdlm:submitted` event on the form element, for example to send an analytics conversion.

**What the visitor sees**: inline validation messages, a loading state on the button, and then your success message or a clear error message. Pressing the button twice sends only one submission.

**Spam and abuse protection**: a hidden honeypot field (bots get a fake success and nothing is stored), a minimum fill time, a per-visitor rate limit, duplicate detection, a WordPress nonce refreshed by AJAX so page caching can't break the form, and full server-side validation. Service and budget values must match your configured options.

**Elementor**: add the *Shortcode* widget and paste the shortcode. No Elementor add-on is needed. The form's colors come from *Settings → Form Style*.

**Stored with each lead**: the submitted fields, consent and its time, the page URL (only if it is on your own site), the referrer (domain and path only), and a salted one-way hash of the IP address, which expires after the retention period. The full IP address is never stored.

## 9. Email troubleshooting

“Sent” in the activity timeline means WordPress's `wp_mail()` accepted the message. Delivery to the inbox depends on your mail setup and is **not guaranteed**.

1. Use **Settings → Notifications → Send test email**, then check the inbox and the spam folder.
2. Check **Help → Recent email attempts**, which lists failures with the error message.
3. Install an SMTP plugin, such as WP Mail SMTP or FluentSMTP, and send through a real mailbox or a transactional email service.
4. Publish SPF, DKIM and DMARC DNS records for your domain.
5. Make sure the notification address is correct and not blocking the site's sender address.

## 10. Common questions

- **Where are times stored?** In UTC. They are shown in the site timezone (*Settings → General* in WordPress), or in UTC if you choose that under *Lead Manager → Settings → General*.
- **Can editors use the CRM?** Only if their role has the `wdlm_manage_leads` capability (see `SECURITY.md` §3).
- **How do I export or erase one person's data?** Use **Tools → Export Personal Data** or **Tools → Erase Personal Data** with their email address.
- **Will an update delete my leads?** No. Schema upgrades are additive only.
