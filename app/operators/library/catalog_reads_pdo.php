<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/library/catalog_reads_pdo.php') !== false) { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/common/includes/pdo_core.php';
require_once __DIR__ . '/../include/management/read_helpers_pdo.php';

function dalo_catalog_read_open($config) { return dalo_core_open($config); }
function dalo_catalog_read_rows(PDO $pdo, $sql, $values = []) { return dalo_core_rows($pdo, $sql, $values); }
function dalo_catalog_read_inputs($input, $fields) { dalo_core_assert_strings($input, $fields, 'catalogue input'); }
function dalo_catalog_read_failure(Throwable $error) {
    global $failureMsg, $logAction;
    $failureMsg = 'Unable to read billing catalogue data';
    $logAction .= 'Billing catalogue read failed [' . get_class($error) . '] on page: ';
}
function dalo_catalog_read_options(PDO $pdo, $config, $key, $column, $ordered = false) {
    $allowed = ['CONFIG_DB_TBL_DALOBILLINGPLANS' => 'planName', 'CONFIG_DB_TBL_RADCHECK' => 'username',
                'CONFIG_DB_TBL_DALOUSERBILLINFO' => 'username', 'CONFIG_DB_TBL_DALOBATCHHISTORY' => 'batch_name'];
    if (!isset($allowed[$key]) || $allowed[$key] !== $column) { throw new InvalidArgumentException('Invalid catalogue selector'); }
    $table = dalo_read_table($pdo, $config, $key);
    return array_map(fn($r) => (string)$r[0], dalo_core_rows($pdo, "SELECT DISTINCT({$column}) FROM {$table}" . ($ordered ? " ORDER BY {$column} ASC" : '')));
}
function dalo_catalog_pos_query(PDO $pdo, $config, $planname) {
    $info = dalo_read_table($pdo, $config, 'CONFIG_DB_TBL_DALOUSERINFO');
    $check = dalo_read_table($pdo, $config, 'CONFIG_DB_TBL_RADCHECK');
    $bill = dalo_read_table($pdo, $config, 'CONFIG_DB_TBL_DALOUSERBILLINFO');
    $group = dalo_read_table($pdo, $config, 'CONFIG_DB_TBL_RADUSERGROUP');
    $sql = "SELECT DISTINCT(rc.username) AS username, rc.id, rc.value, rc.attribute, ubi.contactperson,
                   ubi.billstatus, ubi.planname, ubi.company, ui.firstname, IFNULL(rug.username, 0) AS disabled
              FROM {$info} AS ui, {$check} AS rc
              LEFT JOIN {$bill} AS ubi ON rc.username=ubi.username
              LEFT JOIN {$group} AS rug ON rug.username=rc.username AND rug.groupname='daloRADIUS-Disabled-Users'
             WHERE rc.username=ui.username AND (rc.attribute LIKE '%-Password' OR rc.attribute='Auth-Type')";
    $values = [];
    if ($planname !== '') { $sql .= ' AND ubi.planname LIKE :planname'; $values[':planname'] = '%' . str_replace(['\\', '%'], ['\\\\', '\\%'], $planname) . '%'; }
    return [$sql . ' GROUP BY username', $values];
}
