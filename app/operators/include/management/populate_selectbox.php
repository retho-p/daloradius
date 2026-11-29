<?php
/* Selectbox data loaders backed by PDO read helpers. */
if (strpos($_SERVER['PHP_SELF'] ?? '', '/include/management/populate_selectbox.php') !== false) { header('Location: ../../index.php'); exit; }
require_once __DIR__ . '/selectbox_read.php';

function _dalo_sb_col(string $tblKey, string $col, string $where = '', bool $distinct = true): array {
    $expr = $distinct ? "DISTINCT($col)" : $col;
    $rows = dalo_selectbox_rows(fn(PDO $p, $c) => "SELECT $expr FROM " . dalo_selectbox_table($p, $c, $tblKey) . ($where !== '' ? " WHERE $where" : '') . " ORDER BY $col ASC");
    return array_map(fn($r) => $r[0], $rows);
}

function _dalo_sb_user_tbl(string $key): string {
    if (!in_array($key, ['CONFIG_DB_TBL_RADCHECK', 'CONFIG_DB_TBL_RADACCT', 'CONFIG_DB_TBL_DALOUSERINFO', 'CONFIG_DB_TBL_DALOUSERBILLINFO'], true)) {
        throw new InvalidArgumentException('Invalid username selector');
    }
    return $key;
}

function get_invoice_status_id() {
    $res = [];
    foreach (dalo_selectbox_rows(fn(PDO $p, $c) => 'SELECT id, value FROM ' . dalo_selectbox_table($p, $c, 'CONFIG_DB_TBL_DALOBILLINGINVOICESTATUS') . ' ORDER BY value ASC') as $r) { $res[(int)$r[0]] = $r[1]; }
    return $res;
}

function get_active_plans() {
    $res = [];
    foreach (dalo_selectbox_rows(fn(PDO $p, $c) => "SELECT DISTINCT(planName) AS planName, id FROM " . dalo_selectbox_table($p, $c, 'CONFIG_DB_TBL_DALOBILLINGPLANS') . " WHERE planActive='yes' ORDER BY planName ASC") as $r) { $res[$r[1]] = $r[0]; }
    return $res;
}

function get_proxies() {
    $res = [];
    foreach (dalo_selectbox_rows(fn(PDO $p, $c) => 'SELECT id, proxyname FROM ' . dalo_selectbox_table($p, $c, 'CONFIG_DB_TBL_DALOPROXYS') . ' ORDER BY proxyname ASC') as $r) { $res['proxy-' . (int)$r[0]] = $r[1]; }
    return $res;
}

function get_ippools() {
    $res = [];
    foreach (dalo_selectbox_rows(fn(PDO $p, $c) => 'SELECT id, pool_name, framedipaddress FROM ' . dalo_selectbox_table($p, $c, 'CONFIG_DB_TBL_RADIPPOOL') . ' ORDER BY pool_name ASC, framedipaddress ASC') as $r) { $res['ippool-' . (int)$r[0]] = "{$r[1]} - {$r[2]}"; }
    return $res;
}

function get_huntgroups() {
    $res = [];
    foreach (dalo_selectbox_rows(fn(PDO $p, $c) => 'SELECT id, groupname, nasipaddress, nasportid FROM ' . dalo_selectbox_table($p, $c, 'CONFIG_DB_TBL_RADHG') . ' ORDER BY groupname, nasipaddress ASC') as $r) { $res['huntgroup-' . (int)$r[0]] = "{$r[2]}:{$r[3]} ({$r[1]})"; }
    return $res;
}

function get_groups() {
    $rows = dalo_selectbox_rows(fn(PDO $p, $c) => implode(' UNION ', array_map(fn($k) => 'SELECT DISTINCT(groupname) FROM ' . dalo_selectbox_table($p, $c, $k), ['CONFIG_DB_TBL_RADGROUPCHECK', 'CONFIG_DB_TBL_RADGROUPREPLY', 'CONFIG_DB_TBL_RADUSERGROUP'])));
    $res = [];
    foreach ($rows as $r) { $k = $r[0] ?? ''; if (!array_key_exists($k, $res)) { $res[$k] = $r[0]; } }
    return $res;
}

function get_payment_types() { return _dalo_sb_col('CONFIG_DB_TBL_DALOPAYMENTTYPES', 'value'); }
function get_realms() { return _dalo_sb_col('CONFIG_DB_TBL_DALOREALMS', 'realmname'); }
function get_online_users() { return _dalo_sb_col('CONFIG_DB_TBL_RADACCT', 'username', "AcctStopTime IS NULL OR AcctStopTime='0000-00-00 00:00:00'"); }
function get_users($TBL_KEY = 'CONFIG_DB_TBL_RADCHECK') { return _dalo_sb_col(_dalo_sb_user_tbl($TBL_KEY), 'username'); }
function has_users($TBL_KEY = 'CONFIG_DB_TBL_RADCHECK') { $k = _dalo_sb_user_tbl($TBL_KEY); return count(dalo_selectbox_rows(fn(PDO $p, $c) => 'SELECT 1 FROM ' . dalo_selectbox_table($p, $c, $k) . ' LIMIT 1')) > 0; }
function get_nas_names() { return _dalo_sb_col('CONFIG_DB_TBL_RADNAS', 'nasname', '', false); }
function get_plans() { return _dalo_sb_col('CONFIG_DB_TBL_DALOBILLINGPLANS', 'planName', "planActive='yes'"); }
function get_ratenames() { return _dalo_sb_col('CONFIG_DB_TBL_DALOBILLINGRATES', 'rateName'); }
function get_groups_that_have_users() { return _dalo_sb_col('CONFIG_DB_TBL_RADUSERGROUP', 'groupname'); }
function get_users_that_have_groups() { return _dalo_sb_col('CONFIG_DB_TBL_RADUSERGROUP', 'username'); }
function get_operators() { return _dalo_sb_col('CONFIG_DB_TBL_DALOOPERATORS', 'username'); }
function get_attributes() { return _dalo_sb_col('CONFIG_DB_TBL_DALODICTIONARY', 'attribute'); }
function get_vendors() { return _dalo_sb_col('CONFIG_DB_TBL_DALODICTIONARY', 'Vendor'); }
function get_hotspots() { return _dalo_sb_col('CONFIG_DB_TBL_DALOHOTSPOTS', 'name'); }
function get_batch_names() { return _dalo_sb_col('CONFIG_DB_TBL_DALOBATCHHISTORY', 'batch_name'); }
