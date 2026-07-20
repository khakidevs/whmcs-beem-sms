# Testing checklist

Run this on a **staging WHMCS** before production. You need Beem API keys, an approved sender ID, a few credits, and a test client whose phone number is your own mobile.

## 1. Install and configure

- [ ] Upload `modules/addons/beem_sms/` to `modules/addons/`, activate under System Settings > Addon Modules.
- [ ] Configure: API key, secret key, sender ID, country code (e.g. 255), admin mobile.
- [ ] Open Addons > Beem SMS — the page opens on the **Logs & sending** tab, status shows "API configured", and a **balance chip** sits next to the sender ID. Click **↻** — the chip refreshes with a success notice. (If "Balance unavailable" but test sends work, sends are unaffected.)

## 2. One-off send

- [ ] Send a one-off SMS to your own number in local format (`0745...`) — arrives, sender name correct.
- [ ] Send to the same number in `2557...` format — arrives (normalization works both ways).
- [ ] Log table shows both as `submitted` with request IDs.
- [ ] Send with wrong credentials (temporarily) — log shows `failed`, WHMCS keeps working. Restore credentials.
- [ ] If you serve international clients: run the checklist in [`international-sms.md`](international-sms.md) (Beem account coverage, per-country sender ID, live test per country).

## 3. Event flows (use a test client with your phone number)

- [ ] Create a manual invoice for the test client and choose **Publish and Send Email** → "invoice created" SMS with correct amount, due date, working pay link. (Plain "Publish" sends no email, so no SMS — by design, SMS mirrors email.)
- [ ] Add a **partial** payment (e.g. half the total) → "payment received" SMS where `{amount}` is the partial amount and `{balance}` the remainder; admin copy uses the **admin template** if "copy admin" is on.
- [ ] Add a second payment settling the invoice → a second SMS, exactly one (no duplicate from the invoice turning Paid).
- [ ] Pay an invoice **entirely with account credit** (Apply Credit) → one "payment received" SMS (fallback path).
- [ ] Generate/publish a **0.00-total invoice** → auto-marked paid, **no** SMS.
- [ ] Trigger a payment reminder (Billing > overdue invoice > resend reminder, or wait for cron) → reminder SMS.
- [ ] Place a test order and click **Accept Order** → "service activated" SMS listing the product(s). Running module create alone must NOT send it.
- [ ] Suspend the test service (module command) → suspension SMS. Unsuspend → restoration SMS.
- [ ] Reply to a ticket as admin → ticket reply SMS with working link (enable the event first).
- [ ] Edit an event's **admin template** on the Templates tab, retrigger the event → admin copy uses the new wording; client SMS unchanged.
- [ ] Enable **Shorten links in SMS** (TinyURL), retrigger "invoice created" → `{link}` arrives as a short URL that opens the invoice. Disable again if not wanted.

## 4. Client area

- [ ] Log in as the test client → Account menu shows "SMS notifications"; page loads at `index.php?m=beem_sms`.
- [ ] Turn an optional category off, save, trigger that event → no SMS. Turn back on → SMS resumes.
- [ ] Master toggle off → optional events stop sending; locked "Always sent" events (e.g. suspension) still deliver.
- [ ] Suspension alert shows "Always sent" and cannot be unticked (with default settings).

## 5. Cron and housekeeping

- [ ] Run `php -q crons/cron.php do --DailyCronJob -vvv` (or wait for daily cron) — no errors in activity log.
- [ ] Set low-balance threshold above your current balance → cron run sends the admin a low-balance SMS. Set it back.

## 6. Logs

- [ ] Utilities (or System Logs) > Module Log shows `beem_sms` entries with sanitized request/response.
- [ ] Activity log contains no `Beem SMS error` entries during normal flows.

## 7. One-click update (needs a newer release to exist)

- [ ] With the module a version behind the latest GitHub release, the dashboard shows an "Update available" banner and an **Update now → vX** button. (If instead you see "Zip extension not available" or "not writable", one-click is correctly disabled for this host — update manually.)
- [ ] Click **Update now**, confirm → success notice "Updated to vX. Reload…". Reload: the version chip shows the new version, event/template settings and logs are intact, and a **Roll back** button is now present.
- [ ] Client area and admin pages load normally after the update (no white screen).
- [ ] Click **Roll back**, confirm → returns to the previous version; the Roll back button disappears.
- [ ] Activity log records the update and rollback. A `beem_sms.bak` folder may remain under `modules/addons/` — harmless; safe to delete.

If every box ticks, tag the release and go to production. Problems: open an issue with the module log entry (redact your keys).
