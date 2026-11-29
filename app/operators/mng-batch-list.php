<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/operator_reports_pdo.php';

dalo_render_list_page([
    'intro' => 'mngbatchlist.php', 'help' => 'mngbatchlist', 'defaultOrderType' => 'desc',
    'checkbox_name' => 'batch_id[]', 'del_action' => 'mng-batch-del.php', 'escape_all' => true, 'clear_export_on_empty' => true,
    'additional_controls' => [['onclick' => "removeCheckbox('listall','mng-batch-del.php')", 'label' => 'Delete', 'class' => 'btn-danger']],
    'prologue_end' => fn() => isset($GLOBALS['failureMsg']) ? [] : [get_csv_export_control()],
    'cols' => fn() => ['bid' => t('all', 'ID'), 'batch_name' => t('all', 'BatchName'), t('all', 'HotSpot'), t('all', 'BatchStatus'),
                       t('all', 'TotalUsers'), t('all', 'PlanName'), t('all', 'PlanCost'), t('all', 'BatchCost'),
                       'creationdate' => t('all', 'CreationDate'), 'creationby' => t('all', 'CreationBy')],
    'prepare' => function () {
        global $configValues;
        unset($_SESSION['reportExport'], $_SESSION['reportTable'], $_SESSION['reportQuery'], $_SESSION['reportType']);
        try { dalo_accounting_validate_request($_GET); } catch (Throwable $e) { http_response_code(400); exit('Invalid operator report filters'); }
        $_SESSION['reportType'] = 'reportsBatchList';
        $_SESSION['reportExport'] = ['source' => 'mng-batch-list', 'type' => 'reportsBatchList', 'filters' => []];
        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
        [$sql, $bind] = dalo_operator_query('mng-batch-list', [], $configValues);
        return ['pdo' => $pdo, 'sql' => $sql, 'bind' => $bind];
    },
    'count' => fn($c) => dalo_accounting_count($c['pdo'], $c['sql'], $c['bind'], $GLOBALS['configValues']),
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_operator_rows($c['pdo'], $c['sql'], $c['bind'], 'mng-batch-list', $ob, $ot, $off, $lim, false),
    'on_error' => fn($e) => dalo_accounting_failure($e),
    'render_row' => function ($r) {
        [$id, $bn, $desc, $st, $tu, $pn, $pc, , $hs, $cd, $cb] = $r;
        $tu = (int)$tu; $pc = (int)$pc;
        $tt = get_tooltip_list_str(['subject' => $bn, 'content' => sprintf('<strong>%s</strong>:<br>%s', t('all', 'batchDescription'), $desc ?: '(n/a)'),
            'actions' => [['href' => 'rep-batch-details.php?batch_name=' . urlencode($bn), 'label' => t('Tooltip', 'BatchDetails')]]]);
        return [get_checkbox_str(['name' => 'batch_id[]', 'value' => $id, 'label' => $id]), $tt, $hs ?: '(n/d)', $st, $tu, $pn ?: '(n/d)', $pc, $tu * $pc, $cd, $cb];
    },
]);
