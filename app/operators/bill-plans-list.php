<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/catalog_reads_pdo.php';

dalo_render_list_page([
    'intro' => 'billplanslist.php', 'help' => 'billplanslist',
    'checkbox_name' => 'planName[]', 'del_action' => 'bill-plans-del.php', 'escape_all' => true,
    'cols' => fn() => ['id' => t('all', 'ID'), 'planName' => t('all', 'PlanName'), 'planType' => t('all', 'PlanType'), 'planActive' => t('all', 'PlanActive')],
    'prepare' => function () {
        global $configValues;
        dalo_catalog_read_inputs($_GET, ['orderBy', 'orderType', 'planname']);
        $pdo = dalo_catalog_read_open($configValues);
        return ['pdo' => $pdo, 'tbl' => dalo_read_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOBILLINGPLANS')];
    },
    'count' => fn($c) => (int)dalo_catalog_read_rows($c['pdo'], "SELECT COUNT(*) FROM {$c['tbl']}")[0][0],
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_catalog_read_rows($c['pdo'], "SELECT id, planName, planType, planActive FROM {$c['tbl']} ORDER BY $ob $ot LIMIT :offset, :limit", [':offset' => $off, ':limit' => $lim]),
    'on_error' => fn($e) => dalo_catalog_read_failure($e),
    'render_row' => function ($r, $c, $i, $raw) {
        $rawName = (string)$raw[1];
        $tt = get_tooltip_list_str(['subject' => $r[1], 'actions' => [
            ['href' => 'bill-plans-edit.php?planName=' . urlencode($rawName), 'label' => t('button', 'EditPlan')],
            ['href' => 'bill-plans-del.php?planName=' . urlencode($rawName), 'label' => t('button', 'RemovePlan')],
        ]]);
        return [get_checkbox_str(['name' => 'planName[]', 'value' => $r[1], 'label' => $r[0]]), $tt, $r[2], $r[3]];
    },
]);
