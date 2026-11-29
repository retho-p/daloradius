<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/operator_reports_pdo.php';

dalo_render_list_page([
    'intro' => 'repbatchlist.php', 'help' => 'repbatchlist', 'escape_all' => true, 'clear_export_on_empty' => true,
    'prologue_end' => fn() => isset($GLOBALS['failureMsg']) ? [] : [get_csv_export_control()],
    'cols' => fn() => ['id' => t('all', 'BatchName'), t('all', 'HotSpot'), t('all', 'BatchStatus'), t('all', 'TotalUsers'),
                       t('all', 'ActiveUsers'), t('all', 'PlanName'), t('all', 'PlanCost'), t('all', 'BatchCost'),
                       'creationdate' => t('all', 'CreationDate'), 'creationby' => t('all', 'CreationBy')],
    'prepare' => function () {
        global $configValues;
        unset($_SESSION['reportExport'], $_SESSION['reportTable'], $_SESSION['reportQuery'], $_SESSION['reportType']);
        try { dalo_accounting_validate_request($_GET); } catch (Throwable $e) { http_response_code(400); exit('Invalid operator report filters'); }
        $_SESSION['reportType'] = 'reportsBatchList';
        $_SESSION['reportExport'] = ['source' => 'rep-batch-list', 'type' => 'reportsBatchList', 'filters' => []];
        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
        [$sql, $bind] = dalo_operator_query('rep-batch-list', [], $configValues);
        return ['pdo' => $pdo, 'sql' => $sql, 'bind' => $bind];
    },
    'count' => fn($c) => dalo_accounting_count($c['pdo'], $c['sql'], $c['bind'], $GLOBALS['configValues']),
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_operator_rows($c['pdo'], $c['sql'], $c['bind'], 'rep-batch-list', $ob, $ot, $off, $lim, false),
    'on_error' => fn($e) => dalo_accounting_failure($e),
    'render_row' => function ($r) {
        [, $bn, $desc, $st, $tu, $au, $pn, $pc, , $hs, $cd, $cb] = $r;
        $tu = (int)$tu; $au = (int)$au; $pc = (int)$pc;
        $tt = get_tooltip_list_str(['subject' => $bn, 'content' => sprintf('<strong>%s</strong>:<br>%s', t('all', 'batchDescription'), $desc ?: '(n/a)'),
            'actions' => [['href' => 'rep-batch-details.php?batch_name=' . urlencode($bn), 'label' => t('Tooltip', 'BatchDetails')]]]);
        return [$tt, $hs ?: '(n/d)', $st, $tu, $au, $pn ?: '(n/d)', $pc, $au * $pc, $cd, $cb];
    },
]);
