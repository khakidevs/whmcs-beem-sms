# Example template sets

The module ships neutral defaults. Below are ready-to-paste alternatives for client messages, plus an admin-copy set. Keep messages near 160 characters (one SMS segment).

Merge-field notes: `{mycompany}` is **your** WHMCS company name; `{companyname}` is the **client's** company. Suspension/restoration events only supply `{service}` (plus the name/company basics) — `{invoicenum}`, `{amount}`, and `{link}` are not available there and would be stripped from the message.

## Warm agency voice (English, East African flavour)

| Event | Template |
|---|---|
| Invoice created | `Habari {firstname}, invoice {invoicenum} ({amount}) from {mycompany} is ready, due {duedate}. Pay: {link}. Asante!` |
| Payment received | `Asante {firstname}! Payment of {amount} for invoice {invoicenum} received. Your services continue uninterrupted. - {mycompany}` |
| Payment reminder | `Habari {firstname}, a friendly reminder: invoice {invoicenum} ({amount}) is due {duedate}. Pay: {link}. Questions? Just reply or call us.` |
| Service activated | `Karibu {firstname}! {service} is now live. We are looking after it from here. - {mycompany}` |
| Service suspended | `Habari {firstname}, {service} is paused pending payment. Settle the outstanding balance and we will restore you right away. - {mycompany}` |
| Service restored | `Good news {firstname} - {service} is back online. Asante for settling the invoice. - {mycompany}` |
| New client welcome | `Karibu {firstname}! Your {mycompany} account is ready. We are glad to have you on board.` |
| Ticket reply | `Habari {firstname}, we have replied to your ticket #{ticketid}: {link} - {mycompany}` |

## Swahili set

| Event | Template |
|---|---|
| Invoice created | `Habari {firstname}, ankara {invoicenum} ({amount}) kutoka {mycompany} iko tayari, malipo kabla ya {duedate}. Lipa: {link}` |
| Payment received | `Asante {firstname}! Malipo ya {amount} kwa ankara {invoicenum} yamepokelewa. Huduma zako zinaendelea. - {mycompany}` |
| Payment reminder | `Habari {firstname}, kumbusho: ankara {invoicenum} ({amount}) inatakiwa kulipwa ifikapo {duedate}. Lipa: {link} - {mycompany}` |
| Service activated | `Karibu {firstname}! Huduma yako {service} sasa inafanya kazi. - {mycompany}` |
| Service suspended | `Habari {firstname}, huduma yako {service} imesimamishwa kwa muda kusubiri malipo. Lipa salio lako na tutairejesha mara moja. - {mycompany}` |
| Service restored | `Habari njema {firstname} - huduma yako {service} imerejeshwa. Asante! - {mycompany}` |
| New client welcome | `Karibu {firstname}! Akaunti yako ya {mycompany} iko tayari. Tunafurahi kukuhudumia.` |
| Ticket reply | `Habari {firstname}, tumejibu tiketi yako #{ticketid}: {link} - {mycompany}` |

Tip: pick one language per message — mixing both in one SMS costs characters and clarity.

## Admin copy set (sent to your admin mobile when "Copy admin" is on)

Admin copies have their own templates on the Templates tab. `{client}` is the client's full name; on payment events `{amount}` is the amount just paid and `{balance}` is what is still owed on the invoice.

| Event | Admin template |
|---|---|
| Invoice created | `Invoice {invoicenum} ({amount}) created for {client}, due {duedate}.` |
| Payment received | `{client} paid {amount} on invoice {invoicenum}. Still owing: {balance}.` |
| Payment reminder | `{reminder} reminder sent to {client} for invoice {invoicenum} ({amount}).` |
| Service activated | `Order accepted: {service} now active for {client}.` |
| Service suspended | `Suspended {service} for {client}.` |
| Service restored | `Restored {service} for {client}.` |
| New client welcome | `New signup: {client} ({companyname}).` |
| Ticket reply | `Staff reply sent on ticket #{ticketid} for {client}.` |
