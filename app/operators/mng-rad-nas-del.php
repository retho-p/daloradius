<?php
require_once __DIR__ . '/library/page_engine.php';
include_once __DIR__ . '/include/management/nasImportExport.php';
include_once __DIR__ . '/include/management/nasManagementPdo.php';

dalo_render_delete_page([
    'intro' => 'mngradnasdel.php', 'help' => 'mngradnasdel',
    'param' => 'nasname', 'assoc_options' => true, 'caption' => ['all', 'NasIPHost'], 'fieldset_title' => ['title', 'NASInfo'],
    'delete' => function ($raw) {
        global $configValues;
        $list = is_string($raw) ? [$raw] : $raw;
        if (!is_array($list) || !$list || count($list) > 5000) { throw new InvalidArgumentException('Invalid NAS selection'); }
        $names = [];
        foreach ($list as $v) {
            if (!is_string($v) || trim($v) === '') { throw new InvalidArgumentException('Invalid NAS selection'); }
            $names[trim($v)] = trim($v);
        }
        $names = array_values($names);
        [$pdo, $table] = nas_management_connect($configValues, $_SESSION['location_name'] ?? 'default', true);
        $lock = null;
        try {
            $lock = nas_management_lock($pdo, $configValues);
            if (!$pdo->beginTransaction()) { throw new RuntimeException('NAS transaction unavailable'); }
            $targets = [];
            foreach ($names as $n) {
                $row = nas_management_find($pdo, $table, $n, true);
                if ($row === null) { throw new InvalidArgumentException('Stale NAS selection'); }
                $targets[] = $row;
            }
            usort($targets, fn($a, $b) => $a['id'] <=> $b['id']);
            $del = $pdo->prepare("DELETE FROM $table WHERE id=? AND HEX(nasname)=?");
            foreach ($targets as $row) {
                $del->execute([$row['id'], strtoupper(bin2hex($row['nasname']))]);
                if ($del->rowCount() !== 1) { throw new RuntimeException('NAS delete changed unexpectedly'); }
            }
            if (!$pdo->commit()) { throw new RuntimeException('NAS commit failed'); }
            $esc = array_map('dalo_esc', $names);
            $lbl = count($esc) === 1 ? 'NAS device' : 'NAS devices';
            return ['success' => sprintf('Successfully deleted %d %s: <strong>%s</strong>.<br><strong>Restart FreeRADIUS for the changes to take effect.</strong>', count($esc), $lbl, implode(', ', $esc)),
                    'log' => "Successfully deleted $lbl on page: "];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        } finally { nas_management_finish($pdo, $lock); }
    },
    'errorMap' => fn($e) => $e instanceof InvalidArgumentException ? 'Invalid or stale NAS selection; nothing was deleted.' : 'Unable to delete NAS; please retry',
    'options' => function () {
        global $configValues;
        [$pdo, $table] = nas_management_connect($configValues, $_SESSION['location_name'] ?? 'default', false);
        $opts = [];
        foreach ($pdo->query("SELECT nasname FROM $table ORDER BY nasname")->fetchAll(PDO::FETCH_COLUMN) as $n) { $opts[$n] = $n; }
        return $opts;
    },
]);
