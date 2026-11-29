<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/invoice_reads_pdo.php';

dalo_render_list_page([
    'intro' => 'billinvoicelist.php', 'help' => 'billinvoicelist',
    'defaultOrderType' => 'desc', 'checkbox_name' => 'invoice_id[]', 'del_action' => 'bill-invoice-del.php', 'escape_all' => true,
    'cols' => fn() => ['selected', 'id' => t('all', 'Invoice'), 'contactperson' => t('all', 'ClientName'), 'date' => t('all', 'Date'),
                       'totalbilled' => t('all', 'TotalBilled'), 'totalpayed' => t('all', 'TotalPayed'), t('all', 'Balance'), 'status_id' => t('all', 'Status')],
    'prepare' => function () {
        global $configValues, $edit_invoice_status_id, $edit_invoiceUsername;
        unset($_SESSION['reportExport'], $_SESSION['reportTable'], $_SESSION['reportQuery']);
        dalo_invoice_read_inputs($_GET, ['username', 'user_id', 'invoice_status_id', 'orderBy', 'orderType']);
        $uid = (isset($_GET['user_id']) && preg_match('/^[0-9]+$/D', $_GET['user_id'])) ? $_GET['user_id'] : '';
        $u = is_string($_GET['username'] ?? null) ? $_GET['username'] : '';
        $sid = (isset($_GET['invoice_status_id']) && preg_match('/^[0-9]+$/D', $_GET['invoice_status_id'])) ? $_GET['invoice_status_id'] : '';
        $edit_invoice_status_id = $sid; $edit_invoiceUsername = dalo_esc($u);
        $pdo = dalo_invoice_read_open($configValues);
        [$sql, $bind] = dalo_invoice_list_query($pdo, $configValues, $u, $uid, $sid);
        return ['pdo' => $pdo, 'sql' => $sql, 'bind' => $bind, 'pqs' => '&' . http_build_query(['username' => $u, 'user_id' => $uid, 'invoice_status_id' => $sid])];
    },
    'count' => fn($c) => (int)dalo_invoice_read_rows($c['pdo'], 'SELECT COUNT(*) FROM (' . $c['sql'] . ') AS invoice_count', $c['bind'])[0][0],
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_invoice_read_rows($c['pdo'], $c['sql'] . sprintf(' ORDER BY %s %s LIMIT %d, %d', $ob, $ot, $off, $lim), $c['bind']),
    'on_error' => fn($e) => dalo_invoice_read_failure($e),
    'render_row' => function ($r, $c, $i, $raw) {
        [$id, $date, , , , $u, $status, $payed, $billed] = $r;
        $id = (int)$id;
        $t1 = get_tooltip_list_str(['subject' => "#$id", 'actions' => [['href' => "bill-invoice-edit.php?invoice_id=$id", 'label' => t('Tooltip', 'InvoiceEdit')]]]);
        $t2 = get_tooltip_list_str(['subject' => $u, 'actions' => [['href' => 'bill-pos-edit.php?username=' . urlencode((string)$raw[5]), 'label' => t('Tooltip', 'UserEdit')]]]);
        $bal = $payed - $billed;
        $balHtml = sprintf('<span class="text-%s">%s <i class="bi bi-currency-exchange"></i></span>', $bal < 0 ? 'danger' : 'success', $bal);
        return [get_checkbox_str(['name' => 'invoice_id[]', 'value' => $id]), $t1, $t2, $date, $billed . ' <i class="bi bi-currency-exchange"></i>', $payed . ' <i class="bi bi-currency-exchange"></i>', $balHtml, $status];
    },
]);
