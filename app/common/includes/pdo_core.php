<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/common/includes/pdo_core.php') !== false) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/pdo_connection.php';

function dalo_core_open(array $config, ?PDO $pdo = null): PDO {
    return $pdo ?? dalo_pdo_connect($config, $_SESSION['location_name'] ?? 'default');
}

function dalo_core_table(array $config, string $key, ?array $allowed = null, ?PDO $pdo = null, string $label = 'table'): string {
    $name = $config[$key] ?? null;
    if (($allowed !== null && !in_array($key, $allowed, true)) || !is_string($name) ||
        !preg_match('/\A[A-Za-z_][A-Za-z0-9_]{0,63}\z/', $name)) {
        throw new InvalidArgumentException('Invalid ' . $label);
    }
    $quote = '`';
    if ($pdo !== null) {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if (!in_array($driver, ['mysql', 'pgsql'], true)) {
            throw new InvalidArgumentException('Unsupported database driver');
        }
        $quote = $driver === 'mysql' ? '`' : '"';
    }
    return $quote . $name . $quote;
}

function dalo_core_query(PDO $pdo, string $sql, array $params = [], bool $logSql = true): PDOStatement {
    global $logDebugSQL;
    $stmt = $pdo->prepare($sql);
    if ($stmt === false) {
        throw new RuntimeException('Database prepare failed');
    }
    $isList = array_is_list($params);
    foreach ($params as $k => $v) {
        if (!is_scalar($v) && $v !== null) {
            throw new InvalidArgumentException('Invalid query binding value');
        }
        $type = $v === null ? PDO::PARAM_NULL : (is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        if (!$stmt->bindValue($isList ? $k + 1 : $k, $v, $type)) {
            throw new RuntimeException('Database bind failed');
        }
    }
    if (!$stmt->execute()) {
        throw new RuntimeException('Database execute failed');
    }
    if ($logSql) {
        $logDebugSQL = ($logDebugSQL ?? '') . $sql . ";\n";
    }
    return $stmt;
}

function dalo_core_rows(PDO $pdo, string $sql, array $params = [], int $mode = PDO::FETCH_NUM, bool $logSql = false): array {
    $stmt = dalo_core_query($pdo, $sql, $params, $logSql);
    try {
        $rows = $stmt->fetchAll($mode);
        if ($rows === false || $stmt->errorCode() !== '00000') {
            throw new RuntimeException('Database fetch failed');
        }
        return $rows;
    } finally {
        $stmt->closeCursor();
    }
}

function dalo_core_text($value, int $maxLen = 4096, bool $required = true, string $label = 'field', bool $useMb = false): string {
    if (!is_string($value) || strpos($value, "\0") !== false || !preg_match('//u', $value)) {
        throw new InvalidArgumentException('Invalid ' . $label);
    }
    $value = trim($value);
    $len = ($useMb && function_exists('mb_strlen')) ? mb_strlen($value, 'UTF-8') : strlen($value);
    if (($required && $value === '') || $len > $maxLen) {
        throw new InvalidArgumentException('Invalid ' . $label);
    }
    return $value;
}

function dalo_core_assert_strings(array $input, array $fields, string $label = 'input'): void {
    foreach ($fields as $f) {
        if (array_key_exists($f, $input) && !is_string($input[$f])) {
            throw new InvalidArgumentException('Invalid ' . $label);
        }
    }
}

function dalo_core_prefixed_id($item, string $prefix, string $label = 'item'): string {
    if (!is_string($item) || !preg_match('/\A' . preg_quote($prefix, '/') . '-([1-9][0-9]{0,9})\z/', $item, $m) ||
        (strlen($m[1]) === 10 && strcmp($m[1], '4294967295') > 0)) {
        throw new InvalidArgumentException('Invalid ' . $label);
    }
    return $m[1];
}

function dalo_core_prefixed_selection($input, string $prefix, string $label = 'selection'): array {
    if (is_string($input)) { $input = [$input]; }
    if (!is_array($input) || !$input) { throw new InvalidArgumentException('Missing ' . $label); }
    $ids = [];
    foreach ($input as $item) {
        $id = dalo_core_prefixed_id($item, $prefix, $label);
        $ids[$id] = $id;
    }
    $ids = array_values($ids);
    usort($ids, fn($a, $b) => strlen($a) <=> strlen($b) ?: strcmp($a, $b));
    return $ids;
}

function dalo_core_name_selection($input, int $maxLen = 128, string $label = 'selection', int $maxCount = 500): array {
    $values = is_array($input) ? $input : [$input];
    $limit = (int)ini_get('max_input_vars');
    if (!$values || count($values) > $maxCount || ($limit > 0 && count($_POST, COUNT_RECURSIVE) >= $limit)) {
        throw new InvalidArgumentException('Invalid ' . $label);
    }
    $names = [];
    foreach ($values as $v) {
        $n = dalo_core_text($v, $maxLen, true, $label, true);
        if (!in_array($n, $names, true)) { $names[] = $n; }
    }
    sort($names, SORT_STRING);
    return $names;
}

function dalo_core_check_capacity(PDO $pdo, string $table, array $fields, string $label = 'value'): void {
    $cols = array_keys($fields);
    if (!$cols) { return; }
    $ph = implode(',', array_fill(0, count($cols), '?'));
    $rows = dalo_core_rows($pdo,
        "SELECT COLUMN_NAME, CHARACTER_MAXIMUM_LENGTH FROM INFORMATION_SCHEMA.COLUMNS
          WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME IN ({$ph})",
        array_merge([trim($table, '`')], $cols));
    $limits = [];
    foreach ($rows as $r) { $limits[$r[0]] = (int)$r[1]; }
    foreach ($fields as $name => $val) {
        $len = function_exists('mb_strlen') ? mb_strlen((string)$val, 'UTF-8') : strlen((string)$val);
        if (!isset($limits[$name]) || $limits[$name] <= 0 || $len > $limits[$name]) {
            throw new InvalidArgumentException($label . ' exceeds configured schema capacity');
        }
    }
}

function dalo_core_require_innodb(PDO $pdo, array $tables, string $label = 'operation', bool $lockZero = true): void {
    foreach ($tables as $t) {
        $quoted = strpos($t, '`') === 0 ? $t : '`' . $t . '`';
        $plain = trim($t, '`');
        if ($lockZero) {
            dalo_core_query($pdo, "SELECT 1 FROM {$quoted} WHERE 1=0 FOR UPDATE", [], false)->closeCursor();
        }
        $eng = dalo_core_query($pdo,
            'SELECT ENGINE FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',
            [$plain], false)->fetchColumn();
        if (!is_string($eng) || strcasecmp($eng, 'InnoDB') !== 0) {
            throw new RuntimeException($label . ' requires InnoDB');
        }
    }
}

function dalo_core_with_lock(PDO $pdo, string $lockPrefix, string $lockTarget, array $innodbTables, callable $op, string $label = 'operation', ?string $isolation = null) {
    if ($pdo->inTransaction()) {
        throw new LogicException($label . ' requires its own transaction');
    }
    $schema = (string)dalo_core_query($pdo, 'SELECT DATABASE()', [], false)->fetchColumn();
    $lockName = $lockPrefix . substr(hash('sha256', $schema . ':' . $lockTarget), 0, max(16, 64 - strlen($lockPrefix)));
    if ((int)dalo_core_query($pdo, 'SELECT GET_LOCK(?, 10)', [$lockName], false)->fetchColumn() !== 1) {
        throw new RuntimeException($label . ' is busy');
    }
    try {
        if ($isolation !== null) {
            $pdo->exec('SET TRANSACTION ISOLATION LEVEL ' . $isolation);
        }
        if (!$pdo->beginTransaction()) {
            throw new RuntimeException('Could not start transaction for ' . $label);
        }
        try {
            if ($innodbTables) {
                dalo_core_require_innodb($pdo, $innodbTables, $label);
            }
            $result = $op($pdo);
            if (!$pdo->commit()) {
                throw new RuntimeException('Could not commit transaction for ' . $label);
            }
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
    } finally {
        try { dalo_core_query($pdo, 'SELECT RELEASE_LOCK(?)', [$lockName], false)->closeCursor(); }
        catch (Throwable $ignored) {}
    }
}
