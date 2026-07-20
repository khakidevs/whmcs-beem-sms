# Changelog

## 1.3.0 — 2026-07-19

- **Payment received now fires on every payment, including partial payments** — hooked on `AddTransaction` (which carries the amount) with `InvoicePaid` as a fallback for credit-only payments. `{amount}` is the amount just paid; new `{total}` and `{balance}` merge fields expose the invoice total and what is still owed. Refunds, zero transactions, and 0.00-total invoices never send; dedupe guards prevent a full payment from texting twice.
- **Service activated now fires on order acceptance** (`AcceptOrder`) instead of module provisioning — covering products without server modules, once per order, with `{service}` listing every product in the order.
- **Separate admin templates**: each event now has its own editable admin-copy SMS alongside the client SMS (Templates tab, two columns; new `admin_template` column added automatically on upgrade). New `{client}` merge field (client full name). "Restore default templates" resets both.
- **Balance always visible**: the dashboard shows a Beem balance chip next to the sender ID with a ↻ refresh button glued to its right edge. The figure is cached (refreshed by daily cron, every 6 hours on page loads, or on demand) so pages load instantly.
- **One-click update + rollback**: when an update is available, an "Update now" button downloads the release, backs up the current version, swaps it in atomically, and health-checks the new code over HTTP — rolling back automatically if it fails to load. A "Roll back" button restores the previous version on demand. Admin-initiated only; there is no silent/unattended auto-update (a deliberate supply-chain-safety choice — see D7). Requires the PHP Zip extension and a writable modules/addons directory, and falls back to the manual download when either is missing.
- **Admin dashboard now opens on the Logs & sending tab.**
- **Optional link shortening** for `{link}` merge fields — new "Shorten links in SMS" setting, off by default. Three providers: TinyURL and da.gd (free, keyless, with automatic fallback between them) and **YOURLS** (your own self-hosted shortener on a branded domain, via the passwordless API signature — best SMS deliverability, no public fallback). Results cached; failures fall back to the full URL. Responses are validated against the provider's own domain, and YOURLS responses are pinned to your configured YOURLS host.
- **International-ready phone normalization**: WHMCS's `+countrycode.number` format is now trusted for any country (e.g. `+1.4155551234` → `14155551234`); numbers without `+` still use the configured default country code. New guide: `docs/international-sms.md`.
- Client area: removed the "Recent messages" panel.
- Admin-copy sends now log the raw Beem response too.
- Events locked "always sent" (client can opt out = off) now truly always send: the client master toggle no longer silences them, matching the "Always sent" label in the client area.
- Ticket links are never shortened (they carry a login-bypassing access code); shortener calls are skipped entirely when no template in use contains `{link}`, and provider failures are negative-cached so an outage cannot slow cron runs.
- Phone normalization keeps Italy's leading trunk zero (`+39.0...`).

Upgrade notes: replace the module folder and load any admin page — the schema updates itself. Review the new admin templates on the Templates tab. `AfterModuleCreate` no longer triggers the service activated SMS; accept orders to send it.

## 1.2.0 — 2026-07-05

- Update notifications: the module checks GitHub releases daily (and on demand via "Check for updates") and shows an update banner in the dashboard with a download link. No self-modifying code — updates are always admin-applied.
- New `mod_beem_sms_meta` table for the update-check cache (created automatically on upgrade).
- Release automation: tagging `vX.Y.Z` builds and publishes a ready-to-upload module zip via GitHub Actions.

## 1.1.0 — 2026-07-05

- Invoice created SMS now fires via `InvoiceCreationPreEmail` instead of `InvoiceCreated`, so it exactly mirrors the Invoice Created email — including manually created invoices published with "Publish and Send Email".
- Admin dashboard reorganized into tabs: Events (toggles), Templates (with "Restore default templates"), Logs & sending (one-off send + per-row Resend button), and API responses (raw Beem response per message).
- Merge field change: `{companyname}` is now the client's company name; new `{mycompany}` holds your WHMCS company name. Default templates no longer sign off with a company name — the sender ID already identifies you.

## 1.0.1 — 2026-07-05

- Fix: sanitize messages to GSM-7-safe characters before sending (em dashes, curly quotes, ellipsis replaced) — non-GSM characters caused Beem to reject event messages while plain test messages went through.
- Default templates rewritten with plain hyphens.
- Admin log now shows the raw Beem API response per message, so rejections are diagnosable from the dashboard.

## 1.0.0 — 2026-07-05

Initial release.

- Eight notification events: invoice created, payment received, payment reminders (1st–3rd), service activated / suspended / restored, new client welcome, support ticket reply.
- Admin dashboard: per-event toggles, editable templates with merge fields, copy-admin option, one-off sending, Beem balance check, send log.
- Client area preferences page with master toggle, per-category opt-out, lockable "always sent" events, and recent message history. Account menu link + optional homepage panel.
- Phone number normalization with configurable default country code.
- Daily cron: log pruning and low-balance admin alert.
- Tested on WHMCS 9.0 / PHP 8.3.
