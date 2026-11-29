<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/library/billing_rates_pdo.php') !== false) { http_response_code(404); exit; }
require_once __DIR__ . '/catalog_reads_pdo.php';
require_once dirname(__DIR__, 2) . '/common/includes/pdo_core.php';

function dalo_rate_text($value, $required = false) { return dalo_core_text($value, 128, (bool)$required, 'rate input', true); }
function dalo_rate_integer($value) {
    if (!is_string($value) || !preg_match('/\A[0-9]+(?:\.[0-9]+)?\z/', $value)) { throw new InvalidArgumentException('Invalid rate number'); }
    $whole = ltrim(explode('.', $value)[0], '0');
    if ($whole === '') { return 0; }
    if (strlen($whole) > 10 || (int)$whole > 2147483647) { throw new InvalidArgumentException('Rate number out of range'); }
    return (int)$whole;
}
function dalo_rate_values($post, $create) {
    dalo_core_assert_strings($post, ['ratecost', 'ratetypenum', 'ratetypetime'], 'rate control');
    $values = [];
    $cost = trim($post['ratecost'] ?? '');
    if ($cost !== '' && ($c = dalo_rate_integer($cost)) > 0) { $values['rateCost'] = $c; }
    $num = trim($post['ratetypenum'] ?? '');
    $num = $num === '' ? 0 : dalo_rate_integer($num);
    $unit = trim($post['ratetypetime'] ?? '');
    if ($unit !== '' && !in_array($unit, ['second', 'minute', 'hour', 'day', 'week', 'month'], true)) {
        throw new InvalidArgumentException('Invalid rate unit');
    }
    if ($create && (!isset($values['rateCost']) || $num < 1 || $unit === '')) { throw new InvalidArgumentException('Missing required rate fields'); }
    if ($unit !== '') { $values['rateType'] = max(1, $num) . '/' . $unit; }
    return $values;
}
function dalo_rate_names($input) { return dalo_core_name_selection($input, 128, 'rate selection'); }
function dalo_rate_read(PDO $pdo, $config, $name) {
    $table = dalo_read_table($pdo, $config, 'CONFIG_DB_TBL_DALOBILLINGRATES');
    $rows = dalo_core_rows($pdo, "SELECT id,rateName,rateType,rateCost,creationdate,creationby,updatedate,updateby FROM {$table} WHERE rateName=:name", [':name' => $name]);
    if (count($rows) !== 1 || (string)$rows[0][1] !== $name) { throw new DomainException('Missing or ambiguous rate'); }
    return $rows[0];
}
function dalo_rate_failure(Throwable $error) {
    global $failureMsg, $logAction;
    $failureMsg = 'Unable to read billing rate data';
    $logAction = ($logAction ?? '') . 'Billing rate read failed [' . get_class($error) . '] on page: ';
}
function dalo_rate_mutate(PDO $pdo, $config, $mode, $input, $post, $operator) {
    if (!in_array($mode, ['new', 'edit', 'del'], true)) { throw new RuntimeException('Rate transaction unavailable'); }
    if ($mode !== 'del' && !is_string($input)) { throw new InvalidArgumentException('Scalar rate name required'); }
    $names = dalo_rate_names($input);
    if ($mode !== 'del' && count($names) !== 1) { throw new InvalidArgumentException('One rate required'); }
    $values = $mode === 'del' ? [] : dalo_rate_values($post, $mode === 'new');
    $operator = dalo_rate_text($operator, true);
    $table = dalo_read_table($pdo, $config, 'CONFIG_DB_TBL_DALOBILLINGRATES');
    return dalo_core_with_lock($pdo, 'dalo-rate:', $config['CONFIG_DB_TBL_DALOBILLINGRATES'], [$table],
        function (PDO $pdo) use ($config, $mode, $names, $values, $operator, $table) {
            $ids = [];
            foreach ($names as $name) {
                $rows = dalo_core_rows($pdo, "SELECT id,rateName FROM {$table} WHERE rateName=? FOR UPDATE", [$name]);
                if ($mode === 'new') { if ($rows) { throw new DomainException('Rate already exists'); } }
                else {
                    if (count($rows) !== 1 || (string)$rows[0][1] !== $name) { throw new DomainException('Missing or ambiguous rate'); }
                    $ids[(int)$rows[0][0]] = $name;
                }
            }
            if ($mode === 'del') {
                $deleted = 0;
                foreach (array_keys($ids) as $id) { $deleted += dalo_core_query($pdo, "DELETE FROM {$table} WHERE id=?", [$id], false)->rowCount(); }
                return $deleted;
            }
            $now = date('Y-m-d H:i:s');
            if ($mode === 'new') {
                dalo_core_query($pdo, "INSERT INTO {$table} (rateName,rateType,rateCost,creationdate,creationby,updatedate,updateby) VALUES (?,?,?,?,?,NULL,NULL)",
                    [$names[0], $values['rateType'], $values['rateCost'], $now, $operator], false);
                $result = (int)$pdo->lastInsertId();
                if ($result < 1) { throw new RuntimeException('Missing rate insert ID'); }
            } else {
                $result = array_key_first($ids);
                $set = ['updatedate=?', 'updateby=?']; $params = [$now, $operator];
                foreach ($values as $col => $val) { $set[] = "{$col}=?"; $params[] = $val; }
                $params[] = $result;
                dalo_core_query($pdo, "UPDATE {$table} SET " . implode(',', $set) . ' WHERE id=?', $params, false);
            }
            $stored = dalo_rate_read($pdo, $config, $names[0]);
            foreach (['rateType' => 2, 'rateCost' => 3] as $col => $idx) {
                if (isset($values[$col]) && (string)$stored[$idx] !== (string)$values[$col]) { throw new RuntimeException('Rate storage mismatch'); }
            }
            if ((string)$stored[$mode === 'new' ? 5 : 7] !== $operator) { throw new RuntimeException('Rate metadata storage mismatch'); }
            return $result;
        }, 'Rate');
}
function dalo_rate_divisor($type) {
    if (!is_string($type) || !preg_match('/\A([1-9][0-9]*)\/(second|minute|hour|day|week|month)\z/', $type, $m)) {
        throw new DomainException('Invalid stored rate type');
    }
    $units = ['second' => 1, 'minute' => 60, 'hour' => 3600, 'day' => 86400, 'week' => 604800, 'month' => 187488000];
    return dalo_rate_integer($m[1]) * $units[$m[2]];
}
function dalo_billing_date($input, $key, $default) {
    $v = $input[$key] ?? $default;
    if (!is_string($v)) { throw new InvalidArgumentException('Invalid billing date input'); }
    return (preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $v, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) ? $v : $default;
}
function dalo_billing_like($value) { return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value) . '%'; }
