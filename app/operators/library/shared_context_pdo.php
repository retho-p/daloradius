<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/library/shared_context_pdo.php') !== false) { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/common/includes/pdo_core.php';

function dalo_shared_handle($config, ?PDO $pdo = null) { return dalo_core_open($config, $pdo); }
function dalo_shared_rows(PDO $pdo, $sql, $params = [], $mode = PDO::FETCH_NUM) { return dalo_core_rows($pdo, $sql, $params, $mode); }
function dalo_shared_table(PDO $pdo, $config, $key) {
    return dalo_core_table($config, $key, [
        'CONFIG_DB_TBL_RADACCT', 'CONFIG_DB_TBL_RADCHECK', 'CONFIG_DB_TBL_RADREPLY', 'CONFIG_DB_TBL_RADGROUPREPLY',
        'CONFIG_DB_TBL_RADUSERGROUP', 'CONFIG_DB_TBL_DALOUSERINFO', 'CONFIG_DB_TBL_DALOUSERBILLINFO',
        'CONFIG_DB_TBL_DALOBILLINGINVOICE', 'CONFIG_DB_TBL_DALOBILLINGINVOICEITEMS', 'CONFIG_DB_TBL_DALOBILLINGINVOICESTATUS',
        'CONFIG_DB_TBL_DALOBILLINGINVOICETYPE', 'CONFIG_DB_TBL_DALOPAYMENTS', 'CONFIG_DB_TBL_DALOBILLINGRATES',
        'CONFIG_DB_TBL_DALOBILLINGMERCHANT', 'CONFIG_DB_TBL_DALOBILLINGPLANS', 'CONFIG_DB_TBL_DALOBATCHHISTORY', 'CONFIG_DB_TBL_DALOHOTSPOTS',
    ], $pdo, 'shared context table');
}
function dalo_shared_text($value) {
    if ((!is_string($value) && !is_int($value)) || strpos((string)$value, "\0") !== false) {
        throw new InvalidArgumentException('Invalid shared context text');
    }
    return (string)$value;
}
function dalo_shared_id($value) {
    $value = dalo_shared_text($value);
    if (!preg_match('/\A[1-9][0-9]*\z/', $value) || filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
        throw new InvalidArgumentException('Invalid shared context identity');
    }
    return (int)$value;
}
