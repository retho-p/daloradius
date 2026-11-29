<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/library/hotspot_pages_pdo.php') !== false) { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/common/includes/pdo_core.php';

function dalo_hotspot_table($config, $key = 'CONFIG_DB_TBL_DALOHOTSPOTS') {
    return dalo_core_table($config, $key, ['CONFIG_DB_TBL_DALOHOTSPOTS', 'CONFIG_DB_TBL_RADACCT'], null, 'hotspot table');
}
function dalo_hotspot_query(PDO $pdo, $sql, $values = []) { return dalo_core_query($pdo, $sql, $values); }
function dalo_hotspot_name($value) { return dalo_core_text($value, 4096, true, 'hotspot name'); }
function dalo_hotspot_map() {
    return ['name' => 'name', 'mac' => 'macaddress', 'geocode' => 'geocode', 'owner' => 'ownername', 'email_owner' => 'emailowner',
            'manager' => 'managername', 'email_manager' => 'emailmanager', 'address' => 'address', 'company' => 'company',
            'phone1' => 'phone1', 'phone2' => 'phone2', 'type' => 'hotspot_type', 'companywebsite' => 'companywebsite',
            'companyemail' => 'companyemail', 'companycontact' => 'companycontact', 'companyphone' => 'companyphone'];
}
function dalo_hotspot_fields($input) {
    $fields = [];
    foreach (dalo_hotspot_map() as $col => $ctrl) {
        $v = dalo_core_text($input[$ctrl] ?? '', 4096, false, 'hotspot field');
        if (in_array($col, ['email_owner', 'email_manager', 'companyemail'], true) && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) { $v = ''; }
        $fields[$col] = $v;
    }
    $fields['name'] = dalo_hotspot_name($fields['name']);
    if (!preg_match('/\A(?:[A-Fa-f0-9]{12}|[A-Fa-f0-9]{2}([-:])(?:[A-Fa-f0-9]{2}\1){4}[A-Fa-f0-9]{2})\z/', $fields['mac']) &&
        filter_var($fields['mac'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
        throw new InvalidArgumentException('Invalid hotspot MAC/IP');
    }
    return $fields;
}
function dalo_hotspot_capacity(PDO $pdo, $table, $fields) { dalo_core_check_capacity($pdo, $table, $fields, 'Hotspot field'); }
function dalo_hotspot_read(PDO $pdo, $table, $name, $lock = false) {
    $rows = dalo_core_query($pdo, "SELECT * FROM {$table} WHERE name=? ORDER BY id" . ($lock ? ' FOR UPDATE' : ''), [$name])->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) { return false; }
    if (count($rows) !== 1 || $rows[0]['name'] !== $name) { throw new RuntimeException('Ambiguous hotspot identity'); }
    return $rows[0];
}
function dalo_hotspot_mutate(PDO $pdo, $config, $operation) {
    $table = dalo_hotspot_table($config);
    return dalo_core_with_lock($pdo, 'dalo_hotspot_', $table, [$table], fn($p) => $operation($p, $table), 'Hotspot');
}
function dalo_hotspot_save(PDO $pdo, $config, $fields, $operator, $edit = false) {
    return dalo_hotspot_mutate($pdo, $config, function ($pdo, $table) use ($fields, $operator, $edit) {
        dalo_core_text($operator, 4096, true, 'audit identity');
        dalo_core_check_capacity($pdo, $table, $fields + [($edit ? 'updateby' : 'creationby') => $operator], 'Hotspot field');
        $old = $edit ? dalo_hotspot_read($pdo, $table, $fields['name'], true) : false;
        if ($edit && !$old) { throw new RuntimeException('Hotspot no longer exists'); }
        $sql = $edit ? "SELECT id FROM {$table} WHERE mac=? AND id<>? ORDER BY id FOR UPDATE" : "SELECT id FROM {$table} WHERE name=? OR mac=? ORDER BY id FOR UPDATE";
        $params = $edit ? [$fields['mac'], $old['id']] : [$fields['name'], $fields['mac']];
        if (dalo_core_query($pdo, $sql, $params)->fetchColumn() !== false) { return false; }
        $now = date('Y-m-d H:i:s');
        if ($edit) {
            $mut = $fields; unset($mut['name']);
            $set = implode(',', array_map(fn($c) => "`{$c}`=?", array_keys($mut)));
            dalo_core_query($pdo, "UPDATE {$table} SET {$set},updatedate=?,updateby=? WHERE id=?", array_merge(array_values($mut), [$now, $operator, $old['id']]));
        } else {
            $cols = '`' . implode('`,`', array_keys($fields)) . '`';
            $ph = implode(',', array_fill(0, count($fields), '?'));
            dalo_core_query($pdo, "INSERT INTO {$table} ({$cols},creationdate,creationby,updatedate,updateby) VALUES ({$ph},?,?,NULL,NULL)", array_merge(array_values($fields), [$now, $operator]));
            $id = $pdo->lastInsertId();
        }
        $stored = dalo_hotspot_read($pdo, $table, $fields['name']);
        if (!$stored) { throw new RuntimeException('Hotspot readback failed'); }
        foreach ($fields as $k => $v) { if ($stored[$k] !== $v) { throw new RuntimeException('Hotspot stored value mismatch'); } }
        if ($edit && ($stored['id'] != $old['id'] || $stored['creationdate'] !== $old['creationdate'] || $stored['creationby'] !== $old['creationby'])) {
            throw new RuntimeException('Hotspot creation metadata changed');
        }
        if ($stored[$edit ? 'updateby' : 'creationby'] !== $operator || $stored[$edit ? 'updatedate' : 'creationdate'] !== $now ||
            (!$edit && ($stored['updatedate'] !== null || $stored['updateby'] !== null || $stored['id'] != $id))) {
            throw new RuntimeException('Hotspot audit metadata mismatch');
        }
        return true;
    });
}
function dalo_hotspot_selection($input) {
    if (is_string($input)) { $input = [$input]; }
    if (!is_array($input) || !$input) { throw new InvalidArgumentException('Empty hotspot selection'); }
    $vals = [];
    foreach ($input as $n) { $n = dalo_hotspot_name($n); if (!in_array($n, $vals, true)) { $vals[] = $n; } }
    return $vals;
}
function dalo_hotspot_delete(PDO $pdo, $config, $names) {
    return dalo_hotspot_mutate($pdo, $config, function ($pdo, $table) use ($names) {
        $sorted = $names; sort($sorted, SORT_STRING); $rows = [];
        foreach ($sorted as $n) {
            $row = dalo_hotspot_read($pdo, $table, $n, true);
            if (!$row) { throw new RuntimeException('Stale hotspot selection'); }
            $rows[] = $row;
        }
        foreach ($rows as $row) {
            if (dalo_core_query($pdo, "DELETE FROM {$table} WHERE id=?", [$row['id']])->rowCount() !== 1) {
                throw new RuntimeException('Hotspot delete conflict');
            }
        }
        return $names;
    });
}
function dalo_hotspot_options(PDO $pdo, $config) {
    return dalo_core_query($pdo, 'SELECT DISTINCT name FROM ' . dalo_hotspot_table($config))->fetchAll(PDO::FETCH_COLUMN);
}
