# Beem SMS for WHMCS

Client SMS notifications for WHMCS via the [Beem Africa](https://beem.africa) SMS API — the same events WHMCS emails about (invoices, payments, reminders, service and support events), delivered as text messages. Built for hosts and agencies serving clients across Tanzania and the wider African markets Beem covers.

Free, open source (MIT), and fully white-label: no vendor branding anywhere in the admin or client UI.

## Features

- **Mirrors WHMCS events as SMS** — invoice created, payment received (**every payment, including partial payments**), payment reminders (1st–3rd), service activated (on order acceptance), service suspended / restored, new client welcome, support ticket replies.
- **Separate client and admin templates** — every event has an editable client SMS and an editable admin-copy SMS, each with its own merge fields.
- **Admin dashboard** (Addons > Beem SMS) — opens on the send log, with an always-visible Beem balance chip (↻ to refresh), per-event on/off, "copy admin" per event, one-off/test sending, and raw API responses per message.
- **Client self-service page** (`index.php?m=beem_sms`) — clients toggle SMS on/off and per-category alerts from the client area; a link is added to the Account menu automatically. Service-critical alerts (suspension/restoration) can be locked "always sent".
- **Optional link shortening** — invoice/ticket links can be shortened via TinyURL or da.gd (free, no API key) with caching and automatic fallback to the full URL.
- **International-ready phone handling** — WHMCS's `+countrycode.number` format is trusted for any country; local formats (`0745...`, `745...`) use a configurable default country code. See [`docs/international-sms.md`](docs/international-sms.md).
- **Safe by design** — every hook is wrapped so an SMS failure can never break invoicing, provisioning, or cron. All sends are logged (module log + own table).
- **Housekeeping** — daily cron prunes old logs and caches, refreshes the balance chip, and can SMS the admin when Beem credits run low.

## Requirements

- WHMCS 8.x or 9.x (developed and tested on WHMCS 9.0, PHP 8.3)
- PHP 8.1+ with curl
- A [Beem Africa](https://beem.africa) account with an **approved sender ID** and SMS credits

## Installation

1. Download the [latest release](https://github.com/khakidevs/whmcs-beem-sms/releases) or clone this repo.
2. Upload `modules/addons/beem_sms/` into your WHMCS `modules/addons/` directory.
3. In WHMCS admin, go to **System Settings > Addon Modules**, activate **Beem SMS**, and grant access to your admin role.
4. Click **Configure** and enter your Beem **API key**, **secret key**, and **sender ID**. Set your default country code (e.g. `255`).
5. Open **Addons > Beem SMS**, review the events and templates, and send yourself a test SMS.

## Beem setup

1. Create an account at [beem.africa](https://beem.africa).
2. Request a **sender ID** (your brand name, max 11 characters) and wait for approval — messages cannot send without it.
3. Top up SMS credits.
4. Get your **API key** and **secret key** from the Beem dashboard (Settings > API keys).

## Templates and merge fields

Templates are plain text with `{merge_fields}`:

`{firstname}` `{lastname}` `{client}` (full name) `{companyname}` (the client's company) `{mycompany}` (your WHMCS company name) `{invoicenum}` `{amount}` `{total}` (invoice total) `{balance}` (amount still owed) `{duedate}` `{link}` `{service}` `{ticketid}` `{reminder}`

On payment events `{amount}` is the amount just paid — so a partial payment of TZS 50,000 on a 200,000 invoice reads naturally with `{amount}` and `{balance}`. Each event also has a separate **admin copy** template (used when "Copy admin" is on), typically built around `{client}`.

Keep messages near 160 characters — longer texts are billed by Beem as multiple segments. Typographic characters outside the GSM-7 set (em dashes, curly quotes, ellipsis) are automatically converted to SMS-safe equivalents before sending. Example template sets (including a Swahili-flavoured one and an admin set) are in [`docs/example-templates.md`](docs/example-templates.md).

## Link shortening

WHMCS invoice links are long (`https://yourdomain/viewinvoice.php?id=1234`). Set **Shorten links in SMS** in the module configuration and every `{link}` is shortened automatically before sending (results are cached; each URL is shortened once; nothing is called when the templates in use don't contain `{link}`). If shortening fails, the full link is sent — it can never block or delay-loop an SMS. **Ticket links are never shortened**: they carry an access code that opens the ticket without login, which doesn't belong on an enumerable short URL. Default is off.

Three options:

- **TinyURL** / **da.gd** — free, no signup. Easiest, but the URLs are shared with that third party, and some carriers (notably in the US) filter messages containing public shortener domains. If the chosen one fails the other is tried automatically.
- **YOURLS** — your own [self-hosted shortener](https://yourls.org) on a branded domain (e.g. `s.yourdomain.com`). Best SMS deliverability, you own the data, and links never expire. Recommended if you can host it. There is no public fallback: a branded link never silently becomes a `tinyurl.com` link.

### Using YOURLS

1. Install YOURLS on a short domain or subdomain you control (e.g. `s.yourdomain.com`) — see the [YOURLS install guide](https://yourls.org/#Install). Give it a valid HTTPS certificate.
2. In YOURLS admin, open **Tools** and copy the **secure passwordless API signature token**.
3. In WHMCS: **System Settings > Addon Modules > Beem SMS > Configure**, set **Shorten links in SMS** to `YOURLS`, put your install's base URL in **YOURLS URL** (e.g. `https://s.yourdomain.com`, no trailing slash), and paste the token into **YOURLS signature token**. Save.
4. Send yourself a test SMS with a template that contains `{link}` — the link should arrive as `https://s.yourdomain.com/xxxx`.

The module calls `GET {YOURLS URL}/yourls-api.php?signature=…&action=shorturl&format=simple&url=…` and only accepts a response that is a URL on your exact YOURLS host, so a misconfiguration falls back to the full link rather than sending anything odd.

## International clients

The module normalizes any `+countrycode.number` profile phone correctly, so international clients are supported on the module side out of the box. Whether messages deliver depends on your Beem account: documented Beem coverage is Africa-wide (~38 countries) with per-country sender ID registration, and routes outside Africa need written confirmation from Beem. Full details and a rollout checklist: [`docs/international-sms.md`](docs/international-sms.md).

## Client preferences

Clients manage their own preferences at **Account menu > SMS notifications** (`index.php?m=beem_sms`). Defaults are opt-in for all enabled events; a client's choice is stored per event. Events with "client can opt out" unchecked in the admin dashboard are always sent while enabled — including when the client's master toggle is off — exactly as the "Always sent" label promises. Recommended for suspension notices. Marketing-style messages are not part of this module's scope; it sends transactional notifications only.

## How it works

WHMCS action hooks (`InvoiceCreationPreEmail`, `AddTransaction`, `InvoicePaid`, `InvoicePaymentReminder`, `AcceptOrder`, `AfterModuleSuspend`, `AfterModuleUnsuspend`, `ClientAdd`, `TicketAdminReply`, `DailyCronJob`) call a small send pipeline that checks admin event settings and client preferences, normalizes the client's phone number, renders the template, and POSTs to Beem's send API (`https://apisms.beem.africa/v1/send`, Basic auth). Responses are logged to `mod_beem_sms_log` and the WHMCS module log.

Three deliberate behaviors worth knowing:

- **"Invoice created"** mirrors the Invoice Created *email*: it goes out whenever that email is sent (cron generation, orders, and manually created invoices published with "Publish and Send Email" — publishing silently sends no email and therefore no SMS).
- **"Payment received"** fires for *every* payment transaction applied to an invoice — full or partial — via `AddTransaction`, with `{amount}` set to the payment and `{balance}` to what is still owed. `InvoicePaid` is only a fallback for credit-only payments (which create no transaction). Refunds, zero transactions, and 0.00-total invoices (which WHMCS auto-marks paid) never send, and dedupe guards prevent a full payment from texting twice.
- **"Service activated"** fires when the order is **accepted** (`AcceptOrder` — the admin Accept Order button or API), not when a server module provisions. That covers products without server modules too, and sends one SMS per order listing every product in `{service}`.

Database tables created on activation: `mod_beem_sms_events`, `mod_beem_sms_prefs`, `mod_beem_sms_log`, `mod_beem_sms_meta`. Deactivation keeps your data.

## Updates

The module checks GitHub for new releases once a day (daily cron) and via the **Check for updates** button, and shows an "Update available" banner in the admin dashboard.

**One-click update.** When an update is available, an **Update now** button appears. It downloads the release, verifies it, keeps a backup of your current version, swaps the new files in atomically, and then loads the module once over HTTP to confirm it works. If the new version fails to load it is **rolled back automatically**; a **Roll back** button also lets you return to the previous version at any time. WHMCS runs the module's database upgrade routine on the next admin page load. Your settings, templates, preferences, and logs are kept.

The update is **admin-initiated only** — you click the button. There is deliberately no silent, unattended auto-update: this is a billing system, and self-overwriting code that runs without a human present is a supply-chain risk we don't think is worth taking without cryptographically signed releases. (One-click needs the PHP `Zip` extension and write access to `modules/addons/`; if either is missing the button explains why and you can update manually.)

**Manual update** (always available): download the latest zip from the [releases page](https://github.com/khakidevs/whmcs-beem-sms/releases), replace `modules/addons/beem_sms/` on your server, and open the admin area.

**For maintainers:** tag a version (`git tag v1.3.0 && git push --tags`) — GitHub Actions lints the code, builds `beem_sms-1.3.0.zip`, and publishes the release with generated notes. The one-click updater downloads that attached `beem_sms-*.zip` asset (its top-level `beem_sms/` folder drops straight into `modules/addons/`).

## Roadmap

- Delivery report polling / webhook
- Per-language template sets (English / Swahili)
- Optional `EmailPreSend` mirroring mode

Contributions welcome — open an issue or PR.

## Testing

See [`docs/TESTING.md`](docs/TESTING.md) for a staging checklist before going to production.

## License

[MIT](LICENSE)

Maintained by [Khaki Developers](https://khaki.co.tz) — a Tanzanian web studio building on WHMCS + Beem. Not affiliated with Beem Africa or WHMCS Ltd.
