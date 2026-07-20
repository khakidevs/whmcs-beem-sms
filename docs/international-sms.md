# Sending SMS to international clients

The module is ready for international numbers out of the box — whether a message actually **delivers** abroad depends on your Beem account. This page covers both halves. (Facts below were verified against Beem's official docs and coverage page in July 2026; re-check before relying on them commercially.)

## What the module does

- WHMCS stores phone numbers picked with the country selector as `+<countrycode>.<number>` (e.g. `+255.744123456`, `+1.4155551234`, `+254.712345678`). The module trusts that country code for **any** country and converts it to the international digit format Beem expects (`14155551234`) — no `+`, no leading zero.
- Numbers entered *without* a country code (`0745...`, `745...`) are assumed local and get your configured **default country code**.
- The Beem send API is the same for every destination: `dest_addr` is simply the full international number. Nothing extra to configure in the module.

**Tip:** make sure international clients have their number saved with the correct country selected in their WHMCS profile. That is the single source of truth.

## What Beem supports

1. **Documented coverage is Africa-wide, not worldwide.** Beem's [coverage page](https://beem.africa/coverage/) lists ~38 African countries (Kenya, Uganda, Rwanda, Nigeria, South Africa, Egypt, and more) with per-country, per-network pricing. **No countries outside Africa (US, UK, EU) are published** — if you have clients there, get written confirmation from Beem sales (contact@beem.africa) before promising SMS delivery. US carriers generally do not support alphanumeric sender IDs at all.

2. **Sender IDs are registered per destination country (often per network).** A sender ID approved in Tanzania does not automatically work elsewhere. Examples from Beem's coverage page: Kenya requires registration at KES 7,000 per sender ID per network plus a signed authorization letter; Uganda's MTN charges a monthly fee; South Africa replaces your sender ID with a random numeric one. Start registrations early — approval takes 7–14 working days per country. Contact: senderid@beem.africa.

3. **International routing may require a multi-country account.** Beem operates a separate, account-manager-provisioned "multicountry" platform in addition to the standard self-service API this module uses. Ask Beem whether your existing account's credentials can terminate to the countries you need, or whether they will provision you differently. Pricing is per country and network (roughly EUR 0.008–0.33 per SMS on African routes) — not the flat local credit rate.

4. **Verify real delivery, not just acceptance.** On a route your account isn't provisioned for, the API may accept the message (code 100, logged as `submitted`) yet never deliver it. When you first enable an international destination, send a test to a real number there and confirm receipt. You can also query Beem's delivery-report API: `GET https://dlrapi.beem.africa/public/v1/delivery-reports?dest_addr=<number>&request_id=<id>` (same Basic auth keys; check a few minutes after sending — the request ID is shown in the module's Logs tab).

## Practical checklist

- [ ] List the countries your clients are in.
- [ ] Confirm with Beem sales that your account can reach them (in writing).
- [ ] Register your sender ID for each country/network that requires it.
- [ ] Check each client's profile number is stored with the right country code.
- [ ] Send one test SMS per country and confirm actual receipt.
- [ ] Watch pricing — some routes cost many times the Tanzanian rate.

## Note on link shortening for international SMS

If you enable link shortening, be aware that some carriers — notably in the **US** — filter or block messages containing public shortener domains (tinyurl.com etc.). For international sends, the full `https://yourdomain/viewinvoice.php?id=...` link from your own domain can actually deliver more reliably than a shortened one.
