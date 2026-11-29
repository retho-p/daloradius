<?php
require_once __DIR__ . '/library/page_engine.php';
require_once dirname(__DIR__) . '/common/includes/pdo_core.php';

dalo_render_list_page([
    'intro' => 'mngradrealms.php', 'help' => 'mngradrealmslist', 'defaultOrderType' => 'desc',
    'checkbox_name' => 'realmname[]', 'del_action' => 'mng-rad-realms-del.php', 'escape_all' => true, 'errorMsg' => 'Unable to load catalog',
    'cols' => fn() => ['selected', 'realmname' => t('all', 'RealmName'), 'creationdate' => t('all', 'CreationDate'),
                       'creationby' => t('all', 'CreationBy'), 'updatedate' => t('all', 'UpdateDate'), 'updateby' => t('all', 'UpdateBy')],
    'prepare' => function () {
        global $configValues;
        $pdo = dalo_core_open($configValues);
        return ['pdo' => $pdo, 'tbl' => dalo_core_table($configValues, 'CONFIG_DB_TBL_DALOREALMS', null, $pdo)];
    },
    'count' => fn($c) => (int)$c['pdo']->query("SELECT COUNT(id) FROM {$c['tbl']}")->fetchColumn(),
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_core_rows($c['pdo'],
        "SELECT realmname, creationdate, creationby, updatedate, updateby FROM {$c['tbl']} ORDER BY $ob $ot LIMIT :limit OFFSET :offset",
        [':limit' => $lim, ':offset' => $off]),
    'render_row' => function ($r) {
        $tt = get_tooltip_list_str(['subject' => $r[0], 'actions' => [['href' => 'mng-rad-realms-edit.php?realmname=' . urlencode($r[0]), 'label' => t('Tooltip', 'EditRealm')]]]);
        return [get_checkbox_str(['name' => 'realmname[]', 'value' => $r[0]]), $tt, $r[1], $r[2], $r[3], $r[4]];
    },
]);
