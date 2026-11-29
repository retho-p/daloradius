<?php
/* User billing summaries (invoices, rates, merchant/PayPal). */
require_once dirname(__DIR__, 2) . '/library/shared_context_pdo.php';
if (strpos($_SERVER['PHP_SELF'] ?? '', '/include/management/userBilling.php') !== false) { header('Location: ../../index.php'); exit; }

function _dalo_billing_modal(string $title, array $rows): void {
    $id = 'modal_' . rand();
    echo "<button type=\"button\" class=\"btn btn-primary mb-2\" data-bs-toggle=\"modal\" data-bs-target=\"#{$id}\">Show {$title}</button>"
       . "<div class=\"modal fade\" id=\"{$id}\" tabindex=\"-1\" aria-labelledby=\"{$id}_label\" aria-hidden=\"true\"><div class=\"modal-dialog modal-xl\"><div class=\"modal-content\">"
       . "<div class=\"modal-header\"><h1 class=\"modal-title fs-5\" id=\"{$id}_label\">{$title}</h1><button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"modal\" aria-label=\"Close\"></button></div><div class=\"modal-body\">";
    print_simple_table(['title' => $title, 'rows' => $rows]);
    echo '</div></div></div></div>';
}

function _dalo_billing_guard(int $drawTable, callable $fn) {
    $lvl = ob_get_level();
    ob_start();
    try { return $fn(); }
    catch (Throwable $e) {
        while (ob_get_level() > $lvl) { ob_end_clean(); }
        error_log('Shared user report failed: ' . get_class($e));
        if ($drawTable == 1) { echo '<div class="failure">Unable to load user summary.</div>'; }
        return false;
    } finally {
        if (ob_get_level() > $lvl) { ob_end_flush(); }
    }
}

function userInvoicesStatus($user_id, $drawTable, ?PDO $pdo = null) {
    global $configValues;
    return _dalo_billing_guard((int)$drawTable, function () use ($user_id, $drawTable, $pdo, $configValues) {
        $pdo = dalo_shared_handle($configValues, $pdo);
        include_once 'include/management/pages_common.php';
        $uid = dalo_shared_id($user_id);
        $t0 = dalo_shared_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOBILLINGINVOICE');
        $t1 = dalo_shared_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOUSERBILLINFO');
        $t2 = dalo_shared_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOBILLINGINVOICESTATUS');
        $t3 = dalo_shared_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOBILLINGINVOICEITEMS');
        $t4 = dalo_shared_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOPAYMENTS');
        $sql = "SELECT COUNT(DISTINCT(a.id)) AS TotalInvoices, a.id, a.date, a.status_id, a.type_id, b.contactperson, b.username, c.value AS status, "
             . "COALESCE(SUM(e2.totalpayed), 0) AS totalpayed, COALESCE(SUM(d2.totalbilled), 0) AS totalbilled, SUM(a.status_id=1) AS openInvoices "
             . "FROM {$t0} AS a INNER JOIN {$t1} AS b ON a.user_id=b.id INNER JOIN {$t2} AS c ON a.status_id=c.id "
             . "LEFT JOIN (SELECT SUM(d.amount + d.tax_amount) AS totalbilled, invoice_id FROM {$t3} AS d GROUP BY d.invoice_id) AS d2 ON d2.invoice_id=a.id "
             . "LEFT JOIN (SELECT SUM(e.amount) AS totalpayed, invoice_id FROM {$t4} AS e GROUP BY e.invoice_id) AS e2 ON e2.invoice_id=a.id "
             . "WHERE a.user_id=:uid GROUP BY b.id";
        $row = dalo_shared_rows($pdo, $sql, [':uid' => $uid], PDO::FETCH_ASSOC)[0] ?? [];
        if ($drawTable != 1) { return; }
        include_once '../common/includes/layout.php';
        open_fieldset(['title' => 'User Invoices']);
        echo '<div class="d-flex flex-row-reverse">';
        print_additional_controls([
            ['label' => t('button', 'NewInvoice'), 'onclick' => sprintf("javascript:window.location='bill-invoice-new.php?user_id=%d'", $uid), 'class' => 'btn-success'],
            ['label' => 'Show Invoices', 'onclick' => sprintf("javascript:window.location='bill-invoice-list.php?user_id=%d'", $uid), 'class' => 'btn-primary'],
            ['label' => 'Show Payments', 'onclick' => sprintf("javascript:window.location='bill-payments-list.php?user_id=%d'", $uid), 'class' => 'btn-secondary'],
        ]);
        echo '</div>';
        $billed = $row['totalbilled'] ?? null; $payed = $row['totalpayed'] ?? null;
        foreach ([
            ['total_invoices', t('all', 'TotalInvoices'), $row['TotalInvoices'] ?? null],
            ['open_invoices', 'Open Invoices', $row['openInvoices'] ?? null],
            ['total_billed', t('all', 'TotalBilled'), $billed],
            ['total_payed', 'Total Payed', $payed],
            ['balance', t('all', 'Balance'), $payed - $billed],
        ] as [$n, $c, $v]) {
            print_form_component(['type' => 'number', 'name' => $n, 'caption' => $c, 'disabled' => true, 'value' => $v]);
        }
        close_fieldset();
    });
}

function userBillingRatesSummary($username, $startdate, $enddate, $ratename, $drawTable, ?PDO $pdo = null) {
    global $configValues;
    return _dalo_billing_guard((int)$drawTable, function () use ($username, $startdate, $enddate, $ratename, $drawTable, $pdo, $configValues) {
        $pdo = dalo_shared_handle($configValues, $pdo);
        include_once 'include/management/pages_common.php';
        [$username, $startdate, $enddate, $ratename] = array_map('dalo_shared_text', [$username, $startdate, $enddate, $ratename]);
        $tRates = dalo_shared_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOBILLINGRATES');
        $rows = dalo_shared_rows($pdo, "SELECT rateType FROM {$tRates} WHERE rateName=:r", [':r' => $ratename]);
        if (!$rows) { return; }
        if (!preg_match('/\A([1-9][0-9]*)\/(second|minute|hour|day|week|month)\z/', (string)($rows[0][0] ?? ''), $m)) {
            throw new InvalidArgumentException('Invalid stored rate divisor');
        }
        $mult = ['second' => 1, 'minute' => 60, 'hour' => 3600, 'day' => 86400, 'week' => 604800, 'month' => 187488000][$m[2]] ?? 0;
        $divisor = $m[1] * $mult;
        $tAcct = dalo_shared_table($pdo, $configValues, 'CONFIG_DB_TBL_RADACCT');
        $sql = "SELECT DISTINCT(ra.username), ra.NASIPAddress, ra.AcctStartTime, SUM(ra.AcctSessionTime) AS AcctSessionTime, dbr.rateCost, "
             . "SUM(ra.AcctInputOctets) AS AcctInputOctets, SUM(ra.AcctOutputOctets) AS AcctOutputOctets "
             . "FROM {$tAcct} AS ra, {$tRates} AS dbr WHERE AcctStartTime >= :s AND AcctStartTime <= :e AND UserName = :u AND dbr.rateName = :r GROUP BY UserName";
        $rows = dalo_shared_rows($pdo, $sql, [':s' => $startdate, ':e' => $enddate, ':u' => $username, ':r' => $ratename]);
        if (!$rows || $drawTable != 1) { return; }
        [$u, , , $st, $cost, $up, $dn] = $rows[0];
        _dalo_billing_modal('Billing Summary', [
            ['Username', $u], ['Billing for period of', "$startdate until $enddate (inclusive)"],
            ['Online Time', time2str($st)], ['User Upload', toxbyte($up)], ['User Download', toxbyte($dn)],
            ['Rate Name', $ratename], ['Total Billed', ($st / $divisor) * $cost],
        ]);
    });
}

function userBillingPayPalSummary($startdate, $enddate, $payer_email, $payment_address_status, $payer_status, $payment_status, $vendor_type, $drawTable, ?PDO $pdo = null) {
    global $configValues;
    return _dalo_billing_guard((int)$drawTable, function () use ($startdate, $enddate, $payer_email, $payment_address_status, $payer_status, $payment_status, $vendor_type, $drawTable, $pdo, $configValues) {
        $pdo = dalo_shared_handle($configValues, $pdo);
        $where = []; $params = [];
        foreach (compact('startdate', 'enddate', 'payer_email', 'payment_status', 'vendor_type', 'payment_address_status', 'payer_status') as $k => $v) {
            $v = dalo_shared_text($v);
            if ($v === '') { continue; }
            if ($k === 'startdate') { $where[] = 'payment_date >= :startdate'; }
            elseif ($k === 'enddate') { $where[] = 'payment_date < (:enddate + INTERVAL 1 DAY)'; }
            elseif ($k === 'payer_email') { $where[] = 'payer_email LIKE :payer_email'; $v = "%{$v}%"; }
            else { $where[] = "{$k}=:{$k}"; }
            $params[":{$k}"] = $v;
        }
        $tM = dalo_shared_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOBILLINGMERCHANT');
        $tA = dalo_shared_table($pdo, $configValues, 'CONFIG_DB_TBL_RADACCT');
        $tP = dalo_shared_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOBILLINGPLANS');
        $sql = "SELECT dbm.Username AS Username, business_email, dbp.planName, dbm.planId, CAST(SUM(payment_total) AS CHAR) AS total, "
             . "CAST(SUM(payment_fee) AS CHAR) AS fee, CAST(SUM(payment_tax) AS CHAR) AS tax, payment_currency, "
             . "SUM(AcctSessionTime) AS AcctSessionTime, SUM(AcctInputOctets) AS AcctInputOctets, SUM(AcctOutputOctets) AS AcctOutputOctets "
             . "FROM {$tM} AS dbm LEFT JOIN {$tA} AS ra ON dbm.Username = ra.Username LEFT JOIN {$tP} AS dbp ON dbm.planId = dbp.id"
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' GROUP BY Username';
        $rows = dalo_shared_rows($pdo, $sql, $params);
        if (!$rows || $drawTable != 1) { return; }
        include_once 'include/management/pages_common.php';
        $r = array_map(fn($x) => htmlspecialchars((string)($x ?? ''), ENT_QUOTES, 'UTF-8'), $rows[0]);
        [$u, $em, $pn, $pid, $cost, $fee, $tax, $cur, $st, $up, $dn] = $r;
        _dalo_billing_modal('Billing Summary', [
            ['Username', "$u (email: $em)"], ['Billing for period of', "$startdate until $enddate (inclusive)"],
            ['Online Time', time2str($st)], ['User Upload', toxbyte($up)], ['User Download', toxbyte($dn)],
            ['Plan name', "$pn (planId: $pid)"],
            ['Total Plans Cost <br/> Total Transaction Fees <br/> Total Transaction Taxs', "$cost <br/> $fee <br/> $tax"],
            ['Gross Gain', ($cost - ($tax + $fee)) . " $cur"],
        ]);
    });
}
