<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/payments_pdo.php';

dalo_render_list_page([
    'intro' => 'paymentslist.php', 'help' => 'paymentslist', 'defaultOrderType' => 'desc',
    'checkbox_name' => 'payment_id[]', 'del_action' => 'bill-payments-del.php', 'escape_all' => true,
    'cols' => fn() => ['selected', 'id' => t('all', 'ID'), 'invoice_id' => t('all', 'PaymentInvoiceID'),
                       t('all', 'PaymentAmount'), t('all', 'PaymentDate'), t('all', 'PaymentType'), t('all', 'PaymentNotes')],
    'prepare' => function () {
        global $configValues, $invoice_id, $user_id, $username;
        $filters = [];
        try {
            foreach (['username', 'invoice_id', 'user_id', 'orderBy', 'orderType'] as $f) { $filters[$f] = dalo_payment_scalar($_GET, $f); }
            foreach (['invoice_id', 'user_id'] as $f) { if ($filters[$f] !== '' && !preg_match('/\A[0-9]+\z/', $filters[$f])) { throw new InvalidArgumentException('Invalid filter'); } }
            $qf = array_filter(array_intersect_key($filters, array_flip(['username', 'invoice_id', 'user_id'])), fn($v) => $v !== '');
            $invoice_id = $filters['invoice_id']; $user_id = $filters['user_id']; $username = $filters['username'];
            $pdo = dalo_payment_open($configValues);
            [$sql, $bind] = dalo_payment_list_query($pdo, $configValues, $filters);
            return ['pdo' => $pdo, 'sql' => $sql, 'bind' => $bind, 'pqs' => $qf ? '&' . http_build_query($qf) : ''];
        } catch (Throwable $e) {
            dalo_payment_read_failure($e);
            return ['skip' => true];
        }
    },
    'count' => fn($c) => (int)dalo_catalog_read_rows($c['pdo'], "SELECT COUNT(*) FROM ({$c['sql']}) AS payment_count", $c['bind'])[0][0],
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_catalog_read_rows($c['pdo'], $c['sql'] . " ORDER BY p.$ob $ot LIMIT :offset, :limit", $c['bind'] + [':offset' => $off, ':limit' => $lim]),
    'on_error' => fn($e) => dalo_payment_read_failure($e),
    'render_row' => function ($r) {
        $pid = (int)$r[0]; $iid = (int)$r[1];
        $t1 = get_tooltip_list_str(['subject' => "#$pid", 'actions' => [
            ['href' => "bill-payments-edit.php?payment_id=$pid", 'label' => t('Tooltip', 'EditPayment')],
            ['href' => "bill-payments-del.php?payment_id=$pid", 'label' => t('Tooltip', 'RemovePayment')],
        ]]);
        $t2 = get_tooltip_list_str(['subject' => "#$iid", 'actions' => [['href' => "bill-invoice-edit.php?invoice_id=$iid", 'label' => t('Tooltip', 'InvoiceEdit')]]]);
        return [get_checkbox_str(['name' => 'payment_id[]', 'value' => $pid]), $t1, $t2, $r[2], $r[3], $r[4], $r[5]];
    },
]);
