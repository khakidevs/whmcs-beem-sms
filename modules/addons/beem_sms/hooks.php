<?php
/**
 * Beem SMS for WHMCS — event hooks.
 *
 * Every hook is wrapped so that an SMS failure can never interrupt the
 * underlying WHMCS action (invoicing, provisioning, tickets, cron).
 *
 * @license MIT
 * @link    https://github.com/khakidevs/whmcs-beem-sms
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

require_once __DIR__ . '/lib/BeemClient.php';
require_once __DIR__ . '/lib/Events.php';
require_once __DIR__ . '/lib/Sender.php';
require_once __DIR__ . '/lib/Shortener.php';
require_once __DIR__ . '/lib/UpdateChecker.php';

use BeemSms\Sender;
use BeemSms\Shortener;
use BeemSms\UpdateChecker;

add_hook('InvoiceCreationPreEmail', 1, function ($vars) {
    try {
        $invoiceId = 0;
        foreach (['invoiceid', 'relid', 'id'] as $key) {
            if (!empty($vars[$key])) {
                $invoiceId = (int) $vars[$key];
                break;
            }
        }
        $fields = $invoiceId ? Sender::invoiceFields($invoiceId) : null;
        if ($fields) {
            Sender::trigger('invoice_created', $fields['clientid'], $fields);
        }
    } catch (\Throwable $e) {
        Sender::swallow('InvoiceCreationPreEmail', $e);
    }
});

/**
 * Payment received — fires for EVERY payment transaction applied to an
 * invoice, full or partial, via AddTransaction (which carries the amount).
 * InvoicePaid acts only as a fallback for credit-only payments, which
 * create no transaction row. Zero-total invoices (auto-marked paid by
 * WHMCS) and refunds never send. A per-request guard stops the two hooks
 * double-sending on a full payment (both fire in the same request); a
 * meta-table guard stops repeats per transaction / per invoice.
 */
if (!function_exists('beem_sms_once')) {
    /**
     * Cross-request dedupe guard stored in mod_beem_sms_meta. Returns true
     * the first time a key is seen, false on any repeat. The bare insert is
     * atomic on the meta_key primary key, so two concurrent requests cannot
     * both claim the same key.
     */
    function beem_sms_once($key)
    {
        try {
            Capsule::table('mod_beem_sms_meta')->insert([
                'meta_key' => substr((string) $key, 0, 50),
                'meta_value' => (string) time(),
            ]);

            return true;
        } catch (\Throwable $e) {
            return false; // duplicate key (or DB trouble) - err on not sending twice
        }
    }
}

if (!function_exists('beem_sms_payment_request_guard')) {
    /**
     * In-request guard: AddTransaction and InvoicePaid both fire when one
     * payment settles an invoice in full. AddTransaction only MARKS the
     * invoice as handled ($markOnly) so a second distinct transaction on the
     * same invoice in the same request still sends; only the InvoicePaid
     * fallback consume-checks the mark.
     */
    function beem_sms_payment_request_guard($invoiceId, $markOnly = false)
    {
        static $seen = [];
        if ($markOnly) {
            $seen[$invoiceId] = true;

            return true;
        }
        if (isset($seen[$invoiceId])) {
            return false;
        }
        $seen[$invoiceId] = true;

        return true;
    }
}

add_hook('AddTransaction', 1, function ($vars) {
    try {
        $invoiceId = 0;
        foreach (['invoiceid', 'invocieid'] as $key) { // WHMCS docs list both spellings
            if (!empty($vars[$key])) {
                $invoiceId = (int) $vars[$key];
                break;
            }
        }
        if (!$invoiceId) {
            return; // transaction not tied to an invoice
        }

        $amountIn = isset($vars['amountin']) ? (float) $vars['amountin'] : 0.0;
        if ($amountIn <= 0 || !empty($vars['refundid'])) {
            return; // refunds and zero transactions are not payments
        }

        $txnId = isset($vars['id']) ? (int) $vars['id'] : 0;
        if ($txnId && !beem_sms_once('paytx_' . $txnId)) {
            return;
        }

        $fields = Sender::invoiceFields($invoiceId, $amountIn);
        if (!$fields || $fields['raw_total'] <= 0) {
            return; // zero-total invoices owe nothing - no payment SMS
        }

        beem_sms_payment_request_guard($invoiceId, true); // suppress the InvoicePaid fallback this request
        Sender::trigger('invoice_paid', $fields['clientid'], $fields);
    } catch (\Throwable $e) {
        Sender::swallow('AddTransaction', $e);
    }
});

add_hook('InvoicePaid', 1, function ($vars) {
    try {
        $invoiceId = (int) $vars['invoiceid'];
        if (!$invoiceId || !beem_sms_payment_request_guard($invoiceId)) {
            return;
        }

        // AddTransaction already sent one SMS per recorded payment. Credit
        // application and admin Mark Paid create no transaction row and fire
        // no transaction hooks, so anything transactions do NOT cover was
        // settled that way and still needs its confirmation.
        $invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();
        if (!$invoice || (float) $invoice->total <= 0) {
            return; // 0.00 invoices are auto-marked paid - no SMS
        }
        $sums = Capsule::table('tblaccounts')
            ->where('invoiceid', $invoiceId)
            ->selectRaw('COALESCE(SUM(amountin),0) - COALESCE(SUM(amountout),0) as paid')
            ->first();
        $uncovered = round((float) $invoice->total - ($sums ? (float) $sums->paid : 0.0), 2);
        if ($uncovered <= 0) {
            return; // fully transaction-backed - already texted per payment
        }
        if (!beem_sms_once('payinv_' . $invoiceId)) {
            return;
        }

        $fields = Sender::invoiceFields($invoiceId, $uncovered);
        if ($fields) {
            Sender::trigger('invoice_paid', $fields['clientid'], $fields);
        }
    } catch (\Throwable $e) {
        Sender::swallow('InvoicePaid', $e);
    }
});

add_hook('InvoicePaymentReminder', 1, function ($vars) {
    try {
        $fields = Sender::invoiceFields((int) $vars['invoiceid']);
        if ($fields) {
            $labels = ['first' => '1st', 'second' => '2nd', 'third' => '3rd'];
            $type = isset($vars['type']) ? $vars['type'] : 'first';
            $fields['reminder'] = isset($labels[$type]) ? $labels[$type] : $type;
            Sender::trigger('payment_reminder', $fields['clientid'], $fields);
        }
    } catch (\Throwable $e) {
        Sender::swallow('InvoicePaymentReminder', $e);
    }
});

/**
 * Service activated — sent when the order is accepted (admin Accept Order
 * button or the AcceptOrder API), so it covers products with and without
 * server modules. One SMS per order; {service} lists every product in it.
 * WHMCS never auto-accepts orders on payment, so this fires exactly once,
 * at acceptance.
 */
add_hook('AcceptOrder', 1, function ($vars) {
    try {
        $orderId = isset($vars['orderid']) ? (int) $vars['orderid'] : 0;
        if (!$orderId || !beem_sms_once('ordacc_' . $orderId)) {
            return;
        }

        $order = Capsule::table('tblorders')->where('id', $orderId)->first();
        if (!$order || (int) $order->userid <= 0) {
            return;
        }

        $services = [];
        $rows = Capsule::table('tblhosting')
            ->join('tblproducts', 'tblproducts.id', '=', 'tblhosting.packageid')
            ->where('tblhosting.orderid', $orderId)
            ->select('tblproducts.name', 'tblhosting.domain')
            ->get();
        foreach ($rows as $row) {
            $domain = trim((string) $row->domain);
            $services[] = $row->name . ($domain !== '' ? ' (' . $domain . ')' : '');
        }
        if (!$services) {
            return; // domain-only orders have no service to announce
        }

        Sender::trigger('service_created', (int) $order->userid, ['service' => implode(', ', $services)]);
    } catch (\Throwable $e) {
        Sender::swallow('AcceptOrder', $e);
    }
});

/**
 * Suspension / restoration events share one handler.
 */
if (!function_exists('beem_sms_service_hook')) {
    function beem_sms_service_hook($eventKey)
    {
        return function ($vars) use ($eventKey) {
        try {
            $params = isset($vars['params']) ? $vars['params'] : [];
            $details = isset($params['clientsdetails']) ? $params['clientsdetails'] : [];
            $clientId = 0;
            if (isset($details['userid'])) {
                $clientId = (int) $details['userid'];
            } elseif (isset($details['id'])) {
                $clientId = (int) $details['id'];
            }

            $service = '';
            $serviceId = isset($params['serviceid']) ? (int) $params['serviceid'] : 0;
            if ($serviceId) {
                $row = Capsule::table('tblhosting')
                    ->join('tblproducts', 'tblproducts.id', '=', 'tblhosting.packageid')
                    ->where('tblhosting.id', $serviceId)
                    ->select('tblproducts.name', 'tblhosting.domain')
                    ->first();
                if ($row) {
                    $domain = isset($row->domain) ? trim((string) $row->domain) : '';
                    $service = $row->name . ($domain !== '' ? ' (' . $domain . ')' : '');
                }
                if ($clientId === 0) {
                    $hosting = Capsule::table('tblhosting')->where('id', $serviceId)->first();
                    $clientId = $hosting ? (int) $hosting->userid : 0;
                }
            }

            if ($clientId > 0) {
                Sender::trigger($eventKey, $clientId, ['service' => $service]);
            }
        } catch (\Throwable $e) {
            Sender::swallow($eventKey, $e);
        }
        };
    }
}

add_hook('AfterModuleSuspend', 1, beem_sms_service_hook('service_suspended'));
add_hook('AfterModuleUnsuspend', 1, beem_sms_service_hook('service_unsuspended'));

add_hook('ClientAdd', 1, function ($vars) {
    try {
        $clientId = isset($vars['userid']) ? (int) $vars['userid'] : 0;
        if ($clientId > 0) {
            Sender::trigger('client_add', $clientId);
        }
    } catch (\Throwable $e) {
        Sender::swallow('ClientAdd', $e);
    }
});

add_hook('TicketAdminReply', 1, function ($vars) {
    try {
        $ticketId = isset($vars['ticketid']) ? (int) $vars['ticketid'] : 0;
        if (!$ticketId) {
            return;
        }
        $ticket = Capsule::table('tbltickets')->where('id', $ticketId)->first();
        if ($ticket && (int) $ticket->userid > 0) {
            Sender::trigger('ticket_reply', (int) $ticket->userid, [
                'ticketid' => $ticket->tid,
                'subject' => $ticket->title,
                'link' => Sender::systemUrl() . 'viewticket.php?tid=' . $ticket->tid . '&c=' . $ticket->c,
            ]);
        }
    } catch (\Throwable $e) {
        Sender::swallow('TicketAdminReply', $e);
    }
});

/**
 * Client area: "SMS notifications" link under the Account menu.
 */
add_hook('ClientAreaSecondaryNavbar', 1, function ($navbar) {
    try {
        if (empty($_SESSION['uid']) || is_null($navbar)) {
            return;
        }
        $account = $navbar->getChild('Account');
        if (!is_null($account)) {
            $account->addChild('beem-sms-notifications', [
                'label' => 'SMS notifications',
                'uri' => 'index.php?m=beem_sms',
                'order' => 70,
            ]);
        }
    } catch (\Throwable $e) {
        // navigation must never break
    }
});

/**
 * Optional client homepage panel.
 */
add_hook('ClientAreaHomepagePanels', 1, function ($panels) {
    try {
        if (empty($_SESSION['uid'])) {
            return;
        }
        $settings = Sender::moduleSettings();
        if (!isset($settings['homepage_panel']) || $settings['homepage_panel'] !== 'on') {
            return;
        }
        $master = Sender::clientAllows((int) $_SESSION['uid'], '*');
        $panel = $panels->addChild('beem-sms-panel', [
            'name' => 'SMS notifications',
            'label' => 'SMS notifications',
            'icon' => 'fa-mobile-alt',
            'order' => 30,
        ]);
        $panel->addChild('beem-sms-manage', [
            'label' => 'SMS alerts are ' . ($master ? 'on' : 'off') . ' — manage preferences',
            'uri' => 'index.php?m=beem_sms',
            'order' => 1,
        ]);
    } catch (\Throwable $e) {
        // panels must never break
    }
});

/**
 * Daily cron: prune old logs and caches, refresh the balance cache,
 * alert on low Beem balance.
 */
add_hook('DailyCronJob', 1, function ($vars) {
    try {
        $settings = Sender::moduleSettings();

        $days = isset($settings['log_retention_days']) ? (int) $settings['log_retention_days'] : 90;
        if ($days > 0) {
            Capsule::table('mod_beem_sms_log')
                ->where('created_at', '<', date('Y-m-d H:i:s', strtotime('-' . $days . ' days')))
                ->delete();
        }

        Shortener::prune();

        // Prune old payment/order dedupe guards (10-digit unix timestamps
        // compare correctly as strings).
        $cutoff = (string) (time() - (90 * 86400));
        foreach (['paytx\_%', 'payinv\_%', 'ordacc\_%'] as $pattern) {
            Capsule::table('mod_beem_sms_meta')
                ->where('meta_key', 'like', $pattern)
                ->where('meta_value', '<', $cutoff)
                ->delete();
        }

        // Refresh the cached balance daily so the dashboard chip stays current.
        $balance = Sender::cachedBalance(true);

        $threshold = isset($settings['low_balance_threshold']) ? (float) $settings['low_balance_threshold'] : 0;
        $adminPhone = isset($settings['admin_phone']) ? trim($settings['admin_phone']) : '';
        if ($threshold > 0 && $adminPhone !== ''
            && $balance['success'] && $balance['balance'] !== null && (float) $balance['balance'] < $threshold
        ) {
            $countryCode = isset($settings['country_code']) ? $settings['country_code'] : '255';
            $phone = Sender::normalize($adminPhone, $countryCode);
            if ($phone) {
                Sender::sendRaw(
                    $phone,
                    'Beem SMS balance is low: ' . number_format((float) $balance['balance'], 2) . ' credits left. Top up to keep client notifications flowing.',
                    'low_balance'
                );
            }
            if (function_exists('logActivity')) {
                logActivity('Beem SMS: balance low (' . $balance['balance'] . ' credits)');
            }
        }

        $update = UpdateChecker::check();
        if (UpdateChecker::updateAvailable($update) && function_exists('logActivity')) {
            logActivity('Beem SMS: version ' . $update['latest'] . ' is available - ' . $update['url']);
        }
    } catch (\Throwable $e) {
        Sender::swallow('DailyCronJob', $e);
    }
});
