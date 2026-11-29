<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/library/huntgroup_pages_pdo.php') !== false) { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/common/includes/pdo_core.php';

function dalo_hunt_table($config) { return dalo_core_table($config, 'CONFIG_DB_TBL_RADHG', null, null, 'Huntgroup table'); }
function dalo_hunt_query(PDO $pdo, $sql, $values = []) { return dalo_core_query($pdo, $sql, $values); }
function dalo_hunt_id($item) { return dalo_core_prefixed_id($item, 'huntgroup', 'Huntgroup item'); }
function dalo_hunt_selection($input) { return dalo_core_prefixed_selection($input, 'huntgroup', 'Huntgroup selection'); }

function dalo_hunt_fields($input) {
    $res = ['groupname' => dalo_core_text($input['groupname'] ?? null, 4096, true, 'Huntgroup field'),
            'nasipaddress' => dalo_core_text($input['nasipaddress'] ?? null, 4096, true, 'Huntgroup field')];
    if (filter_var($res['nasipaddress'], FILTER_VALIDATE_IP) === false) { throw new InvalidArgumentException('Invalid IP address'); }
    $port = $input['nasportid'] ?? '';
    if (!is_string($port) || (trim($port) !== '' && !preg_match('/\A[0-9]+\z/', trim($port))) || strlen($port) > 4096) {
        throw new InvalidArgumentException('Invalid huntgroup port');
    }
    $port = ltrim(trim($port), '0');
    $res['nasportid'] = $port === '' ? '0' : $port;
    return $res;
}

function dalo_hunt_validate_capacity(PDO $pdo, $table, $fields) { dalo_core_check_capacity($pdo, $table, $fields, 'Huntgroup value'); }
function dalo_hunt_read(PDO $pdo, $table, $id, $lock = false) {
    return dalo_core_query($pdo, "SELECT id, groupname, nasipaddress, nasportid FROM {$table} WHERE id=?" . ($lock ? ' FOR UPDATE' : ''), [$id])->fetch(PDO::FETCH_ASSOC);
}
function dalo_hunt_mutate(PDO $pdo, $config, $operation) {
    $table = dalo_hunt_table($config);
    return dalo_core_with_lock($pdo, 'dalo_hunt_', $table, [$table], fn($p) => $operation($p, $table), 'Huntgroup');
}
function dalo_hunt_save(PDO $pdo, $config, $fields, $id = null) {
    return dalo_hunt_mutate($pdo, $config, function ($pdo, $table) use ($fields, $id) {
        dalo_core_check_capacity($pdo, $table, $fields, 'Huntgroup value');
        if ($id !== null && !dalo_hunt_read($pdo, $table, $id, true)) { throw new RuntimeException('Huntgroup item no longer exists'); }
        $sql = "SELECT id FROM {$table} WHERE nasipaddress=? AND nasportid=CAST(? AS DECIMAL(65,0))" . ($id !== null ? ' AND id<>?' : '') . ' ORDER BY id FOR UPDATE';
        $vals = $id !== null ? [$fields['nasipaddress'], $fields['nasportid'], $id] : [$fields['nasipaddress'], $fields['nasportid']];
        if (dalo_core_query($pdo, $sql, $vals)->fetchColumn() !== false) { return false; }
        if ($id === null) {
            dalo_core_query($pdo, "INSERT INTO {$table} (groupname,nasipaddress,nasportid) VALUES (?,?,?)", [$fields['groupname'], $fields['nasipaddress'], $fields['nasportid']]);
            $id = $pdo->lastInsertId();
        } else {
            dalo_core_query($pdo, "UPDATE {$table} SET groupname=?,nasipaddress=?,nasportid=? WHERE id=?", [$fields['groupname'], $fields['nasipaddress'], $fields['nasportid'], $id]);
        }
        $row = dalo_hunt_read($pdo, $table, $id);
        if (!$row || $row['groupname'] !== $fields['groupname'] || $row['nasipaddress'] !== $fields['nasipaddress'] || (string)$row['nasportid'] !== $fields['nasportid']) {
            throw new RuntimeException('Huntgroup stored value verification failed');
        }
        return 'huntgroup-' . $id;
    });
}
function dalo_hunt_delete(PDO $pdo, $config, $ids) {
    return dalo_hunt_mutate($pdo, $config, function ($pdo, $table) use ($ids) {
        foreach ($ids as $id) { if (!dalo_hunt_read($pdo, $table, $id, true)) { throw new RuntimeException('Stale Huntgroup selection'); } }
        $deleted = 0;
        foreach ($ids as $id) {
            $c = dalo_core_query($pdo, "DELETE FROM {$table} WHERE id=?", [$id])->rowCount();
            if ($c !== 1) { throw new RuntimeException('Huntgroup deletion conflict'); }
            $deleted += $c;
        }
        return $deleted;
    });
}
function dalo_hunt_options(PDO $pdo, $config) {
    $table = dalo_hunt_table($config);
    $res = [];
    foreach (dalo_core_rows($pdo, "SELECT id,groupname,nasipaddress,nasportid FROM {$table} ORDER BY groupname ASC,nasipaddress ASC") as $r) {
        $res['huntgroup-' . $r[0]] = sprintf('%s:%s (%s)', $r[2], $r[3], $r[1]);
    }
    return $res;
}
