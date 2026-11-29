<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/billing_rates_pdo.php';

dalo_render_list_page([
    'intro' => 'billrateslist.php', 'help' => 'billrateslist',
    'checkbox_name' => 'ratename[]', 'del_action' => 'bill-rates-del.php', 'escape_all' => true,
    'cols' => fn() => ['id' => t('all', 'ID'), 'ratename' => t('all', 'RateName'), 'ratetype' => t('all', 'RateType'), 'ratecost' => t('all', 'RateCost')],
    'prepare' => function () {
        global $configValues;
        $pdo = dalo_catalog_read_open($configValues);
        return ['pdo' => $pdo, 'tbl' => dalo_read_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOBILLINGRATES')];
    },
    'count' => fn($c) => (int)dalo_catalog_read_rows($c['pdo'], "SELECT COUNT(id) FROM {$c['tbl']}")[0][0],
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_catalog_read_rows($c['pdo'], "SELECT id,rateName,rateType,rateCost FROM {$c['tbl']} ORDER BY $ob $ot LIMIT :offset,:limit", [':offset' => $off, ':limit' => $lim]),
    'on_error' => fn($e) => dalo_rate_failure($e),
    'render_row' => function ($r, $c, $i, $raw) {
        $rawN = (string)$raw[1];
        $tt = get_tooltip_list_str(['subject' => $r[1], 'actions' => [
            ['href' => 'bill-rates-edit.php?ratename=' . urlencode($rawN), 'label' => t('button', 'EditRate')],
            ['href' => 'bill-rates-del.php?ratename=' . urlencode($rawN), 'label' => t('button', 'RemoveRate')],
        ]]);
        return [get_checkbox_str(['name' => 'ratename[]', 'value' => $rawN, 'label' => $r[0]]), $tt, $r[2], $r[3]];
    },
]);
