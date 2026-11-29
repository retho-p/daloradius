<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/library/invoice_reads_pdo.php') !== false) { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/common/includes/pdo_core.php';
require_once __DIR__ . '/report_export.php';
require_once __DIR__ . '/report_export.php';

function dalo_invoice_read_open($config) { return dalo_core_open($config); }
function dalo_invoice_read_rows(PDO $pdo, $sql, $bindings = []) { return dalo_core_rows($pdo, $sql, $bindings); }
function dalo_invoice_read_inputs($get, $fields) { dalo_core_assert_strings($get, $fields, 'invoice input'); }
function dalo_invoice_read_table($config, $key) {
    return dalo_core_table($config, $key, [
        'CONFIG_DB_TBL_DALOBILLINGINVOICE', 'CONFIG_DB_TBL_DALOBILLINGINVOICEITEMS', 'CONFIG_DB_TBL_DALOBILLINGPLANS',
        'CONFIG_DB_TBL_DALOPAYMENTS', 'CONFIG_DB_TBL_DALOBILLINGINVOICESTATUS', 'CONFIG_DB_TBL_DALOBILLINGINVOICETYPE',
        'CONFIG_DB_TBL_DALOUSERINFO', 'CONFIG_DB_TBL_DALOUSERBILLINFO',
    ], null, 'invoice read table');
}
function dalo_invoice_read_failure(Throwable $error) {
    global $failureMsg, $logAction;
    $failureMsg = 'Unable to read invoice data';
    $logAction .= 'Invoice read failed [' . get_class($error) . '] on page: ';
    unset($_SESSION['reportExport'], $_SESSION['reportQuery'], $_SESSION['reportTable']);
}
function dalo_invoice_list_query(PDO $pdo, $config, $username, $userId, $status) {
    [$sql, $bindings] = dalo_export_batch_query('bill-invoice-report', 'reportsInvoiceList', [], $config);
    $where = [];
    if ($username !== '') {
        $table = dalo_invoice_read_table($config, 'CONFIG_DB_TBL_DALOUSERBILLINFO');
        $users = dalo_core_rows($pdo, "SELECT id FROM {$table} WHERE username=:username", [':username' => $username]);
        $userId = isset($users[0]) ? (int)$users[0][0] : 0;
    }
    if ($username !== '' || $userId !== '') { $where[] = 'a.user_id=:user_id'; $bindings[':user_id'] = (int)$userId; }
    if ($status !== '') { $where[] = 'a.status_id=:status_id'; $bindings[':status_id'] = $status; }
    $sql = substr($sql, 0, strrpos($sql, 'GROUP BY a.id'));
    if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
    return [$sql . ' GROUP BY a.id', $bindings];
}
