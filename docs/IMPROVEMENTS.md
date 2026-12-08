# Suggested improvements for a public release

Version 1.1.0 already includes the low-risk improvements below. The rest are listed for you to choose from, roughly in order of value to a typical WordPress site owner.

## Done in 1.1.0

| Improvement | Why it matters for public users |
|---|---|
| Generic defaults for new installs (site name, budgets without currency, no author links) | Other businesses should not see "WPDesigner" or ₹ prices on their form |
| "Lead Form" block for the block editor | Most new sites use the block editor; a shortcode alone feels dated |
| After-submit options: hide the form or redirect to a thank-you page | Thank-you pages are the standard way to track ad conversions |
| `wdlm:submitted` browser event | Lets site owners send a conversion to Google Analytics or Meta without editing the plugin |
| Per-page color preset and extra CSS class on the shortcode and block | Different landing pages can use different looks |
| Low-contrast warning in Form Style | Stops users from making forms that visitors cannot read |
| Custom answers in emails, CSV and personal data export | Custom fields are only useful if the answers reach you, and GDPR export must include them |
| Updated translation template including block and JavaScript strings | Volunteers can translate the plugin on translate.wordpress.org |

## For you to choose (not built yet)

| # | Improvement | Value | Effort / risk |
|---|---|---|---|
| 1 | **Update notices for ZIP installs**: let installed copies check a version file on your own site or GitHub releases and show "update available" in WordPress | Without WordPress.org, users otherwise never hear about fixes | Small–medium. It contacts your server, so it should be disclosed and easy to turn off |
| 2 | **CAPTCHA option**: Cloudflare Turnstile or hCaptcha, off by default | Spam is the first complaint on public form plugins | Medium. It contacts an outside service, so it must be opt-in and disclosed in readme.txt |
| 3 | **UTM and click-ID capture** (utm_source, utm_campaign, gclid) stored with the lead and shown in reports | Shows which ads bring leads | Small–medium |
| 4 | **Kanban pipeline board** (drag leads between statuses) | Very visual; a strong selling point for a CRM | Medium |
| 5 | **Webhooks** (send each new lead to Zapier, Make, Slack or a CRM) | Connects to the tools people already use | Medium; needs retry handling and a log |
| 6 | **Roles screen**: a "Sales" role that can work leads but not change settings or export | Agencies and teams need it | Medium |
| 7 | **Multiple forms** with different fields (for example "Quote" and "Support") | Common request once people rely on the plugin | Large; changes the settings model |
| 8 | **Conditional logic** (show a field only when another answer matches) and multi-step forms | Shorter forms convert better | Large |
| 9 | **CSV import** of existing leads | Makes switching from spreadsheets or other plugins easy | Medium |
| 10 | **Weekly summary email** (new leads, conversions, overdue follow-ups) | Keeps owners engaged without logging in | Small |
| 11 | **File upload field** | Useful for briefs and photos | Medium–high: upload validation and storage must be very careful |
| 12 | **Native Elementor widget** with style controls | Elementor users expect one | Medium; must be tested with real Elementor |
| 13 | **Lower the minimum PHP to 8.1** | A little wider reach | Small, but PHP 8.1 is already out of security support, so the benefit is limited |
| 14 | **Automated CI** (GitHub Actions running these suites on PHP 8.2–8.6 and WordPress 6.4–latest) | Catches breakage before each release | Small–medium |
| 15 | **Free/Pro split** (for example items 2, 4, 5, 7 in Pro) | Funds ongoing support | Business decision first |

Because the plugin is shared as a ZIP rather than through WordPress.org, plan for: a download page with the changelog and requirements, a support contact you will answer, and signed or checksummed downloads (the delivery report lists the SHA-256 of each ZIP). If you later want WordPress.org, the plugin needs a name without "WP"; data would carry over.
