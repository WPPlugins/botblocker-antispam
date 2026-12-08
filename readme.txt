=== Antispam by BotBlocker ===
Contributors: globusstudio
Tags: antispam, spam, comments, contact form 7, wpforms
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.0.1
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Multi-layer anti-spam: honeypot, signed tokens, proof-of-work, heuristics, allowlists and rate limits.

== Description ==

Antispam by BotBlocker protects comments, registration, Contact Form 7, WPForms, Elementor Pro Forms, Gravity Forms, Ninja Forms, Fluent Forms, Forminator, WooCommerce checkout, bbPress, BuddyPress and custom forms.

No external anti-spam service is required. Akismet, CleanTalk, Turnstile, hCaptcha and reCAPTCHA are not used. Every local layer works on your own server.

The 2.0 admin interface uses the BotBlocker design system: a dashboard with real statistics and a protection score, a log review queue with a detail modal and bulk actions, 14 grouped settings tabs with search and deep links, and a Tools screen for diagnostics, maintenance and data export.

= Protection layers =

* Honeypot with a site-salt field name and autofill-safe markup, rendered server-side where the form API allows it and injected for AJAX forms.
* Server-signed timing token with a 24-hour lifetime, compatible with full-page caches. Unsigned timestamps are ignored.
* Signed JavaScript token issued over AJAX, IP-bound, with a bounded retry budget for validation errors.
* Local proof-of-work challenge in a Web Worker, bound to IP and form. No external captcha.
* Language-agnostic heuristics with Unicode normalisation (NFKC, zero-width, hxxp, [dot], base64), homoglyph detection, user-agent and header signals, and a hard content-length cap.
* Disposable email, duplicate-content and sliding-window rate limiting, partitioned per form.
* Hold-for-moderation and per-form actions (spam, hold, discard).
* Local Naive Bayes classifier trained on reviewed logs; additive and bounded.
* Allowlist and blocklist for IP, email, domain and author identity. Free-text keyword allowlisting is intentionally not supported.
* Optional user-provided DNSBL zones. No DNSBL is bundled and the field is empty by default.

== External services ==

By default the plugin makes no external requests. No external service is bundled and no endpoint is configured.

= Optional AI analysis service =

Disabled by default. When an administrator enables it and supplies an HTTPS endpoint, ambiguous submissions are sent to that endpoint: submitted content, author name and email (both redacted when PII redaction is on, default), URL, form type, request ID, timestamp, links count, content length and time to submit. The endpoint owner's terms and privacy policy apply. The plugin bundles no service, API key or endpoint.

= Privacy =

* Configurable log retention and daily cleanup.
* WordPress Privacy API exporter and eraser.
* Optional IP anonymisation and content logging switch.
* Data is kept on uninstall unless the administrator explicitly opts in to deletion.

== Third-party resources ==

* Chart.js 4.6.2, MIT license, https://github.com/chartjs/Chart.js. The bundled file is `admin/js/chartjs/chart.umd.min.js`; readable upstream source is available at the link above.
* Toastify JS 1.12.0, MIT license, https://github.com/apvarun/toastify-js. Readable upstream source is available at the link above.
* Manrope typeface, SIL Open Font License 1.1, https://fonts.google.com/specimen/Manrope. The wordmark uses converted outlines; the font file is not shipped.

== Installation ==

1. Upload the plugin directory to `/wp-content/plugins/`.
2. Activate the plugin through the Plugins screen.
3. Open **Antispam → Settings** and review the enabled forms.
4. Use **Antispam → Logs** to review events, and **Tools → Diagnostics** for system information.

== Frequently Asked Questions ==

= Does it require an external service? =

No. All local layers work without any external request.

= Does the honeypot work with page caching? =

Yes. Timing tokens are signed and valid for 24 hours. An unsigned `bb_start_time` value is ignored, and a missing token is not penalised unless "Require Tokens" is enabled.

= Can I use my own DNSBL? =

Yes. Enter one or more zones in the DNSBL field. Leaving the field empty disables the check. Lookups fail open and are cached.

= How do I integrate a custom form? =

Use the public filter:

`apply_filters( 'botblocker_custom_form', array(), array( 'content' => $content, 'form_type' => 'my-form', 'author_email' => $email ) );`

The returned array contains `is_spam`, `spam_score`, `reasons` and `detection_method`.

== Screenshots ==

1. Dashboard with real statistics, activity chart and protection score.
2. Log review queue with filters, detail modal and bulk actions.
3. Grouped protection settings with search and deep links.
4. Tools: diagnostics, maintenance, data export and import.

== Changelog ==

= 2.0.1 =
* Renamed internal transients from the short `bb_` prefix to the plugin prefix `botblocker_`.
* Removed the global admin notice suppression so other plugins' notices are never hidden.
* Updated the bundled Chart.js to 4.6.2.
* Fixed the Manrope typeface reference in the third-party resources list.
* Stopped shipping .po/.mo translation files; translations are handled by translate.wordpress.org.

= 2.0.0 =
* Rebuilt the admin interface on the BotBlocker Template design system under the `bbas-` prefix.
* New navigation: Dashboard, Logs, Settings, Tools and About, with a live held-submissions badge.
* New brand lock: Antispam by BotBlocker, supplied bug/envelope mark, WordPress.org icon and banner.
* Unified `BotBlocker_Settings_Schema` renders, sanitizes, searches and saves every setting. `classifier_min_samples` is now editable.
* Settings split into 7 groups and 14 tabs with search, simple/advanced mode, AJAX toggles, sticky save, dirty guard and deep links.
* Logs rebuilt as a review queue: 8 columns, URL filters, server-side pagination, bulk bar, detail modal, clear modal and CSV BOM/export protection.
* Tools screen adds diagnostics, maintenance, classifier retraining, table repair, cache reset, settings export/import and privacy links.
* About no longer duplicates the system status table.
* Real health score, notification feed and toasts replace demo data.
* Dashboard rail keeps the 1280–1439 breakpoint; no fake ratings or install counts.
* Removed the old admin CSS/JS/views and the duplicate Chart.js build.
* Updated PHPCS, PHPStan, PHPUnit and packaging checks.

= 1.4.1 =
* Fixed the admin external analysis health AJAX action name and added the API key to health checks.
* Fixed external analysis endpoint validation for hostnames (previously only literal public IPs were accepted).
* Non-spam external analysis responses no longer raise the reported spam score above the local verdict.
* Client-side tokens and the honeypot now cover bbPress and Newsletter forms.
* Tests moved outside the plugin directory; PHPUnit coverage is 100% of `includes/`.
* Added e2e for bbPress/Newsletter client-side honeypot and token injection.
* CSV export without filesystem handles; log queries prepared with identifier placeholders.
* Public script loads with defer; clearer log-screen action buttons.
* Added WordPress.org External services and Third-party resources sections, refreshed ru_RU and directory assets.
* Plugin Check 2.2.0: 0 errors.

Older releases: see `changelog.txt`.

== Upgrade Notice ==

= 2.0.1 =
Review compliance fixes: prefixed transients, no global admin notice suppression, Chart.js 4.6.2.

= 2.0.0 =
Major admin redesign. Settings, logs, options, cron events, the public API and shortcodes stay compatible. The menu is now called Antispam.


