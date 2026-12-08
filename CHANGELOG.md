# Changelog

All notable changes to BotBlocker AntiSpam are documented here.

## [2.0.1] — 2026-12-06

### Fixed
- Renamed internal transients from the short `bb_` prefix to `botblocker_`.
- Removed the global `admin_notices` suppression; other plugins' notices are no longer hidden.
- Updated the bundled Chart.js to 4.6.2.
- Replaced the dead Manrope repository URL with the Google Fonts page.
- Translation `.po`/`.mo` files are no longer shipped; `.pot` stays in the package.

## [2.0.0] — 2026-11-30

### Added
- New admin shell on the BotBlocker Template design system: `bbas-` CSS/JS,
  plughead, pagehead, command palette, rail, toasts and modal confirms.
- Dashboard with real KPIs, a 30-day spam/legitimate chart, detection-method donut,
  quick links, protection score and live rail.
- Logs review queue: URL filters, server-side pagination, sticky table header,
  bulk bar, detail modal, clear modal and CSV export.
- Tools screen: diagnostics, maintenance, classifier retraining, table repair,
  cache reset, settings export/import and privacy links.
- `BotBlocker_Settings_Schema`, `BotBlocker_Nav`, `BotBlocker_Search_Index`,
  `BotBlocker_Health`, `BotBlocker_Notifications`, `BotBlocker_UI` and per-page
  data/view layers.
- New brand lock `Antispam by BotBlocker`, shield monogram, compact and monochrome
  marks, 15 settings illustrations and WordPress.org icon/banner.
- Real notification feed and weighted health score; optional AI is excluded from
  the score.

### Changed
- Top-level menu is now `Antispam`, with Dashboard, Logs, Settings, Tools and About.
- Settings are split into 7 groups and 14 tabs with simple/advanced mode, search,
  AJAX toggles, sticky save, dirty guard and deep links.
- `classifier_min_samples` is now editable and saved.
- Log dates use `mysql2date()` and local WordPress time.
- Charts load only on Dashboard; DataTables and Font Awesome are not shipped.

### Removed
- Old admin CSS, JavaScript, views and the duplicate Chart.js build.
- Demo data, fake social proof, language cookie switcher and the base64 menu icon.

## [1.4.1] — 2026-11-30

### Fixed
- Admin AI health check: the `botblocker_ai_health` AJAX action is registered under
  its real name; the stale `wp_ajax_botblocker_ws_health` alias (which pointed at a
  removed method) is gone.
- AI health check sends the configured API key, so backends that require
  authentication no longer report a false "unreachable" status.
- AI endpoint validation accepted only literal IP addresses: any hostname was
  classified as a private host and rejected. Hostnames now resolve and are checked
  by their resolved addresses.
- A non-spam AI response no longer raises the reported `spam_score` above the local
  verdict (no more `spam_score > threshold` with `is_spam = false`).
- Token/honeypot injection now also covers bbPress topic/reply forms and Newsletter
  subscription forms; Ninja Forms is classified as `ninja` instead of `external`.
- Malformed CIDR entries in the trusted-proxy list no longer act as `/0` wildcards.
- Removed dead analysis branches (already-returned hard blocks, redundant comment
  content fallback) and GCM availability is filterable for legacy fallback tests.
- CSV export is generated without direct filesystem handles; log queries use
  identifier placeholders and prepared values.
- Public JavaScript loads with the `defer` strategy; the logs screen buttons have
  readable contrast on the purple header.
- readme.txt: WordPress.org External services and Third-party resources sections,
  refreshed ru_RU translations and new directory assets (icons, banners,
  screenshots).
- Plugin Check 2.2.0 (normal and update modes): 0 errors.

### Tests
- Tests moved out of the plugin directory to `../tests`.
- 417 PHPUnit tests; coverage is 100% of `includes/` lines, methods and classes.
- New adapter, admin, core, crypto, request, logger, classifier and AI branch tests.
- Live e2e: 50 scenarios, 47 pass, 0 fail, 3 known skips; PHP 7.4: 48 scenarios,
  44 pass, 0 fail, 4 known skips.
- Added e2e coverage for client-side token/honeypot injection and honeypot blocking
  in bbPress and Newsletter forms.

## [1.4.0] — 2026-11-25

Detection and workflow release.

### Workflow
- Hold queue: `action_*` per form (inherit/global, spam, hold, discard). Comments are kept pending; form entries are accepted and flagged `held` for review.
- New `action` and `held` log columns, hold filter and badge in the admin log screen, CSV export fields.
- Registration has no pending state and still blocks on hold.

### Classification
- Local multinomial Naive Bayes classifier trained on reviewed log rows (`classifier_enabled`, `classifier_min_samples`).
- Bounded additive score (max 0.35); hard blocks are never overridden. Retrained by daily maintenance.
- Feedback loop: marking a log as spam/legitimate changes the next training set.

### Multisite
- New sites get their log table and default settings on `wp_initialize_site`.
- Settings reload on `switch_blog`, so per-site policies do not leak through the singleton.

### Tests
- 181 PHPUnit tests.
- E2E: hold queue, per-form hold, classifier contribution, page cache, object cache, multisite network, PHP 7.4 runtime.

## [1.3.0] — 2026-11-25

Integrity release. Closes the P0 blockers and the 1.3 release gate from
`ТЗ-Аудит-BotBlocker-AntiSpam-2026-11-25.md`.

### P0
- `D-001`: XML-RPC reads the comment struct at `$args[4]`; spam no longer bypasses.
- `D-002`: one submission collector for every adapter, including signed tokens and the honeypot.
- `D-003`: token endpoint is rate-limited per IP and reuses a 30-second bundle; 20 requests create 3 transients.
- `D-004`: content is capped at 10,000 characters; base64 regexes are bounded.
- `D-005`: Ninja Forms gets a field-level error, which aborts the submission.
- `D-006`: Forminator errors use its list-of-field-maps contract.
- `D-007`: WooCommerce Checkout Block is validated through the Store API draft and order hooks.
- `D-008`: BuddyPress signup renders and validates honeypot/token fields.
- `D-009`: Newsletter uses the real `newsletter_subscription` filter.
- `D-010`: `too_fast_submit` alone stays below the block threshold.

### Tokens and client
- `D-011`/`D-013`: JS tokens and challenges allow 5 uses; the client refreshes on submit and bfcache restore.
- `D-012`: proof of work runs in a Web Worker; submit waits for the solution.
- `D-014`: timing starts only from a signed form token; unsigned `bb_start_time` is ignored.
- `D-016`: inline offscreen styling for the honeypot, independent of CSS.

### Detection and limits
- `D-019`: duplicate detection ignores content under 40 characters.
- `D-020`: keyword allowlisting no longer matches free text, only the author identity.
- `D-021`: rate limits also apply to allowlisted visitors.
- `D-022`: blocklist matches bare domains without a scheme.
- `D-023`: mixed-script homoglyphs are flagged.
- `D-025`: empty/automation user agents and missing client headers add score.
- `D-030`: sliding-window rate limiting.
- `D-031`: counters are partitioned per form; logged-in users bypass anonymous limits.
- `D-033`: block logging is keyed by IP, form and scope.

### Privacy and infrastructure
- `D-045`: `log_content` defaults to off.
- `D-046`: the privacy eraser paginates until no rows remain.
- `D-049`: IPv6 anonymisation masks the /64 prefix.
- `D-066`: removed the WebSocket alias and `peek_timestamp()`.
- `D-070`: no DDL from public requests.
- `D-075`: weekly reports are scheduled only when enabled.
- `D-084`: added the `botblocker_spam_detected` action.
- `D-065`: documented the optional external AI service in readme.txt.

### Tests
- 174 PHPUnit tests; added XML-RPC contract, token budget, content cap, timing, homoglyph, allowlist, UA, privacy pagination and adapter tests.
- Live e2e: 41 scenarios, 38 pass, 0 fail, 3 known skips (paid plugins and BuddyPress activity setup).

## [1.2.0] — 2026-11-25

Security, reliability and production-readiness release. Closes the audit
registry `ТЗ-Дефекты-BotBlocker-AntiSpam.md` (BB-001…BB-073).

### P0
- BB-001: honeypot rendered inside the comment form via `comment_form_after_fields`.
- BB-002: AI disabled never changes the score; the stub is debug-only and deterministic.
- BB-003: AI cannot lower a local hard block; hard-block and soft-score are separated.
- BB-004: master switch off returns before AI calls and database writes.
- BB-005: WebSocket client replaced by the HTTP AI client; `ws://` is rejected.
- BB-006: no misleading default AI URL; loopback is allowed only in WP_DEBUG + opt-in.
- BB-007: salts come from `wp_salt()`, no direct `NONCE_SALT` access.
- BB-008: signed, single-use, IP- and form-bound JS tokens.
- BB-009: `dbDelta()` receives `CREATE TABLE` without `IF NOT EXISTS`.
- BB-010: CF7 gets a real offscreen honeypot field, not a hidden input.
- BB-011: registration blocking writes exactly one log row.
- BB-012: AI payload includes real timing, link and length metrics.
- BB-013: 1.5s timeout, circuit breaker and no synchronous stub fallback.
- BB-014: per-IP, per-email and per-fingerprint rate limiting.

### P1
- BB-015: 24-hour signed timing token, cache-safe; missing token is neutral.
- BB-016: custom themes without token fields are not penalised by default.
- BB-017: a single site-salt honeypot field with autofill-safe markup.
- BB-018: moderator bypass and `botblocker_bypass` filter.
- BB-019: discard is neutral and never reveals a technical spam error.
- BB-020: table existence and insert errors are detected and shown.
- BB-021: WPForms guard on form id; spam prevention covered by tests.
- BB-022: REST, XML-RPC, trackback/pingback and inserted-comment hooks.
- BB-023: retention, privacy exporter/eraser, policy text, anonymisation.
- BB-024: data preserved on uninstall by default; `uninstall.php` added.
- BB-025: multisite activation and uninstall loops across sites.
- BB-026: request id, timestamp, HMAC signature and replay nonce checks.
- BB-027: HTTPS only in production; PII redaction before sending.
- BB-028: redirects disabled, DNS pre-check, private/reserved IP blocking.
- BB-029: AI key encrypted at rest with a salt-derived key.
- BB-030: allowlist/blocklist for IP, email, domain and keywords.
- BB-032: local proof-of-work challenge with TTL and single use.
- BB-034: adapters for Elementor, Gravity, Ninja, Fluent, Forminator, WooCommerce, bbPress, BuddyPress, Newsletter.
- BB-035: local disposable-email list.
- BB-036: duplicate-content detection with a configurable window.

### P2 / P3
- BB-037…BB-073: timezone handling, bounded pagination, indexes and retention, CSV/bulk/detail, spam/legit training, XSS-safe admin JS, badge positions, email reports, counter shortcode, custom-form API, CJK/Arabic-safe heuristics, author signals, Unicode normalisation, weighted hard/soft scoring, AI skip on hard block, `bb_start_time` support, accurate health status, conditional assets, badge opt-in, ABSPATH guards, readme/LICENSE/changelog, CI/PHPCS/PHPStan, integration tests, i18n, runtime PHP/WP checks, DB upgrade routine, optional DNSBL, TRUNCATE errors, trusted proxies, stats cache, WPForms guards, named comment filter, confidence calibration, per-form thresholds, spam domains, site-unique honeypot names and dependency audit config.

### Tests
- 161 PHPUnit tests, including comment-form and CF7 rendering, privacy, multisite, REST, XML-RPC and form adapters.
