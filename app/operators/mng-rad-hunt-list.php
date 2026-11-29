<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/huntgroup_pages_pdo.php';

dalo_render_list_page([
    'intro' => 'mngradhuntlist.php', 'help' => 'mngradhuntlist',
    'checkbox_name' => 'item[]', 'del_action' => 'mng-rad-hunt-del.php', 'escape_all' => true,
    'errorMsg' => 'Unable to load huntgroups',
    'cols' => fn() => ['id' => t('all', 'HgID'), 'groupname' => t('all', 'HgGroupName'), 'nasipaddress' => t('all', 'HgIPHost'), 'nasportid' => t('all', 'HgPortId')],
    'prepare' => fn() => ['pdo' => dalo_pdo_connect($GLOBALS['configValues'], $_SESSION['location_name'] ?? 'default'), 'tbl' => dalo_hunt_table($GLOBALS['configValues'])],
    'count' => fn($c) => (int)dalo_hunt_query($c['pdo'], "SELECT COUNT(id) FROM {$c['tbl']}")->fetchColumn(),
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_hunt_query($c['pdo'], "SELECT id,groupname,nasipaddress,nasportid FROM {$c['tbl']} ORDER BY $ob $ot LIMIT ?,?", [$off, $lim])->fetchAll(PDO::FETCH_NUM),
    'render_row' => function ($r) {
        $item = 'huntgroup-' . $r[0];
        $tt = get_tooltip_list_str(['subject' => $r[1], 'actions' => [
            ['href' => "mng-rad-hunt-edit.php?item=$item", 'label' => t('Tooltip', 'EditHG')],
            ['href' => "mng-rad-hunt-del.php?item[]=$item", 'label' => t('Tooltip', 'RemoveHG')],
        ]]);
        return [get_checkbox_str(['name' => 'item[]', 'value' => $item, 'label' => $r[0]]), $tt, $r[2], $r[3]];
    },
]);
