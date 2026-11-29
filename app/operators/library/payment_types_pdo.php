<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/library/payment_types_pdo.php') !== false) { http_response_code(404); exit; }
require_once __DIR__ . '/payments_pdo.php';
require_once dirname(__DIR__, 2) . '/common/includes/pdo_core.php';

function dalo_payment_type_text($value, $limit, $required = false) { return dalo_core_text($value, (int)$limit, (bool)$required, 'payment type input', true); }
function dalo_payment_type_names($input) { return dalo_core_name_selection($input, 32, 'payment type selection'); }
function dalo_payment_type_read(PDO $pdo, $config, $name) {
    $table = dalo_payment_table($pdo, $config, 'CONFIG_DB_TBL_DALOPAYMENTTYPES');
    $rows = dalo_core_rows($pdo, "SELECT id,value,notes,creationdate,creationby,updatedate,updateby FROM {$table} WHERE value=:name", [':name' => $name]);
    if (count($rows) !== 1 || (string)$rows[0][1] !== $name) { throw new DomainException('Missing or ambiguous payment type'); }
    return $rows[0];
}
function dalo_payment_type_read_failure(Throwable $error) {
    global $failureMsg, $logAction;
    $failureMsg = 'Unable to read payment type data';
    $logAction .= 'Payment type read failed [' . get_class($error) . '] on page: ';
}
function dalo_payment_type_mutate(PDO $pdo, $config, $mode, $input, $notes, $operator) {
    if (!in_array($mode, ['new', 'edit', 'del'], true)) { throw new RuntimeException('Payment type transaction unavailable'); }
    $names = dalo_payment_type_names($input);
    if ($mode !== 'del' && count($names) !== 1) { throw new InvalidArgumentException('One payment type required'); }
    $notes = dalo_payment_type_text($notes, 128);
    $operator = dalo_payment_type_text($operator, 128, true);
    $table = dalo_payment_table($pdo, $config, 'CONFIG_DB_TBL_DALOPAYMENTTYPES');
    $tables = [$table];
    if ($mode === 'del') { $tables[] = dalo_payment_table($pdo, $config, 'CONFIG_DB_TBL_DALOPAYMENTS'); }
    return dalo_core_with_lock($pdo, 'dalo-type:', $config['CONFIG_DB_TBL_DALOPAYMENTTYPES'], $tables,
        function (PDO $pdo) use ($config, $mode, $names, $notes, $operator, $table) {
            $ids = [];
            foreach ($names as $name) {
                $rows = dalo_core_rows($pdo, "SELECT id,value FROM {$table} WHERE value=?", [$name]);
                if ($mode === 'new') { if ($rows) { throw new DomainException('Payment type already exists'); } }
                else {
                    if (count($rows) !== 1 || (string)$rows[0][1] !== $name) { throw new DomainException('Missing or ambiguous payment type'); }
                    $ids[(int)$rows[0][0]] = $name;
                }
            }
            ksort($ids, SORT_NUMERIC);
            foreach ($ids as $id => $name) {
                $val = dalo_core_query($pdo, "SELECT value FROM {$table} WHERE id=? FOR UPDATE", [$id], false)->fetchColumn();
                if ($val === false || (string)$val !== $name) { throw new DomainException('Payment type changed'); }
            }
            if ($mode === 'del') {
                $payments = dalo_payment_table($pdo, $config, 'CONFIG_DB_TBL_DALOPAYMENTS');
                foreach (array_keys($ids) as $id) {
                    if (dalo_core_query($pdo, "SELECT id FROM {$payments} WHERE type_id=? LIMIT 1", [$id], false)->fetchColumn() !== false) {
                        throw new DomainException('Referenced payment type cannot be deleted');
                    }
                }
                $deleted = 0;
                foreach (array_keys($ids) as $id) { $deleted += dalo_core_query($pdo, "DELETE FROM {$table} WHERE id=?", [$id], false)->rowCount(); }
                return $deleted;
            }
            if ($mode === 'new') {
                dalo_core_query($pdo, "INSERT INTO {$table} (value,notes,creationdate,creationby,updatedate,updateby) VALUES (?,?,?,?,NULL,NULL)",
                    [$names[0], $notes, date('Y-m-d H:i:s'), $operator], false);
                $result = (int)$pdo->lastInsertId();
                if ($result < 1) { throw new RuntimeException('Missing payment type insert ID'); }
            } else {
                $result = array_key_first($ids);
                $params = [date('Y-m-d H:i:s'), $operator]; $set = 'updatedate=?,updateby=?';
                if ($notes !== '') { $set .= ',notes=?'; $params[] = $notes; }
                $params[] = $result;
                dalo_core_query($pdo, "UPDATE {$table} SET {$set} WHERE id=?", $params, false);
            }
            $stored = dalo_core_rows($pdo, "SELECT value,notes,creationby,updateby FROM {$table} WHERE id=?", [$result])[0] ?? null;
            if (!$stored || (string)$stored[0] !== $names[0] ||
                (($mode === 'new' || $notes !== '') && (string)$stored[1] !== $notes) ||
                (string)$stored[$mode === 'new' ? 2 : 3] !== $operator) {
                throw new RuntimeException('Payment type storage mismatch');
            }
            return $result;
        }, 'Payment type', 'READ COMMITTED');
}
