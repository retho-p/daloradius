<?php
require_once __DIR__ . '/library/page_engine.php';
require_once dirname(__DIR__) . '/common/includes/pdo_core.php';

dalo_render_list_page([
    'intro' => 'mngradproxys.php', 'help' => 'mngradproxyslist',
    'checkbox_name' => 'item[]', 'del_action' => 'mng-rad-proxys-del.php', 'escape_all' => true, 'errorMsg' => 'Unable to load catalog',
    'cols' => fn() => ['id' => t('all', 'ID'), 'proxyname' => t('all', 'ProxyName'), 'creationdate' => t('all', 'CreationDate'),
                       'creationby' => t('all', 'CreationBy'), 'updatedate' => t('all', 'UpdateDate'), 'updateby' => t('all', 'UpdateBy')],
    'prepare' => function () {
        global $configValues;
        $pdo = dalo_core_open($configValues);
        return ['pdo' => $pdo, 'tbl' => dalo_core_table($configValues, 'CONFIG_DB_TBL_DALOPROXYS', null, $pdo)];
    },
    'count' => fn($c) => (int)$c['pdo']->query("SELECT COUNT(id) FROM {$c['tbl']}")->fetchColumn(),
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_core_rows($c['pdo'],
        "SELECT id, proxyname, creationdate, creationby, updatedate, updateby FROM {$c['tbl']} ORDER BY $ob $ot LIMIT :limit OFFSET :offset",
        [':limit' => $lim, ':offset' => $off]),
    'render_row' => function ($r) {
        $id = (int)$r[0]; $item = "proxy-$id";
        $tt = get_tooltip_list_str(['subject' => $r[1], 'actions' => [['href' => "mng-rad-proxys-edit.php?item=$item", 'label' => t('Tooltip', 'EditProxy')]]]);
        return [get_checkbox_str(['name' => 'item[]', 'value' => $item, 'label' => $id]), $tt, $r[2], $r[3], $r[4], $r[5]];
    },
]);
