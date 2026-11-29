<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/library/ip_pool_pages_pdo.php') !== false) { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/common/includes/pdo_core.php';

function dalo_ippool_table($config) { return dalo_core_table($config, 'CONFIG_DB_TBL_RADIPPOOL', null, null, 'IP pool table'); }
function dalo_ippool_query(PDO $pdo, $sql, $values = []) { return dalo_core_query($pdo, $sql, $values); }
function dalo_ippool_id($item) { return dalo_core_prefixed_id($item, 'ippool', 'IP pool item'); }
function dalo_ippool_selection($input) { return dalo_core_prefixed_selection($input, 'ippool', 'IP pool selection'); }

function dalo_ippool_fields($input) {
    $res = ['pool_name' => dalo_core_text($input['pool_name'] ?? null, 4096, true, 'IP pool field'),
            'framedipaddress' => dalo_core_text($input['framedipaddress'] ?? null, 4096, true, 'IP pool field')];
    if (filter_var($res['framedipaddress'], FILTER_VALIDATE_IP) === false) { throw new InvalidArgumentException('Invalid IP address'); }
    return $res;
}

function dalo_ippool_validate_capacity(PDO $pdo, $table, $fields) { dalo_core_check_capacity($pdo, $table, $fields, 'IP pool value'); }
function dalo_ippool_read(PDO $pdo, $table, $id, $lock = false) {
    return dalo_core_query($pdo, "SELECT id, pool_name, framedipaddress FROM {$table} WHERE id=?" . ($lock ? ' FOR UPDATE' : ''), [$id])->fetch(PDO::FETCH_ASSOC);
}
function dalo_ippool_mutate(PDO $pdo, $config, $operation) {
    $table = dalo_ippool_table($config);
    return dalo_core_with_lock($pdo, 'dalo_ippool_', $table, [$table], fn($p) => $operation($p, $table), 'IP pool');
}
function dalo_ippool_save(PDO $pdo, $config, $fields, $id = null) {
    return dalo_ippool_mutate($pdo, $config, function ($pdo, $table) use ($fields, $id) {
        dalo_core_check_capacity($pdo, $table, $fields, 'IP pool value');
        if ($id !== null && !dalo_ippool_read($pdo, $table, $id, true)) { throw new RuntimeException('IP pool item no longer exists'); }
        $sql = "SELECT id FROM {$table} WHERE framedipaddress=?" . ($id !== null ? ' AND id<>?' : '') . ' ORDER BY id FOR UPDATE';
        $vals = $id !== null ? [$fields['framedipaddress'], $id] : [$fields['framedipaddress']];
        if (dalo_core_query($pdo, $sql, $vals)->fetchColumn() !== false) { return false; }
        if ($id === null) {
            dalo_core_query($pdo, "INSERT INTO {$table} (pool_name,framedipaddress) VALUES (?,?)", [$fields['pool_name'], $fields['framedipaddress']]);
            $id = $pdo->lastInsertId();
        } else {
            dalo_core_query($pdo, "UPDATE {$table} SET pool_name=?,framedipaddress=? WHERE id=?", [$fields['pool_name'], $fields['framedipaddress'], $id]);
        }
        $row = dalo_ippool_read($pdo, $table, $id);
        if (!$row || $row['pool_name'] !== $fields['pool_name'] || $row['framedipaddress'] !== $fields['framedipaddress']) {
            throw new RuntimeException('IP pool stored value verification failed');
        }
        return 'ippool-' . $id;
    });
}
function dalo_ippool_delete(PDO $pdo, $config, $ids) {
    return dalo_ippool_mutate($pdo, $config, function ($pdo, $table) use ($ids) {
        foreach ($ids as $id) { if (!dalo_ippool_read($pdo, $table, $id, true)) { throw new RuntimeException('Stale IP pool selection'); } }
        $deleted = 0;
        foreach ($ids as $id) {
            $c = dalo_core_query($pdo, "DELETE FROM {$table} WHERE id=?", [$id])->rowCount();
            if ($c !== 1) { throw new RuntimeException('IP pool deletion conflict'); }
            $deleted += $c;
        }
        return $deleted;
    });
}
function dalo_ippool_options(PDO $pdo, $config) {
    $table = dalo_ippool_table($config);
    $res = [];
    foreach (dalo_core_rows($pdo, "SELECT id,pool_name,framedipaddress FROM {$table} ORDER BY pool_name ASC,framedipaddress ASC") as $r) {
        $res['ippool-' . $r[0]] = $r[1] . ' - ' . $r[2];
    }
    return $res;
}
