<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/include/management/read_helpers_pdo.php';

$ieBtns = [
    ['onclick' => "location.href='mng-rad-nas-import.php'", 'label' => 'JSON Import', 'class' => 'btn-light'],
    ['onclick' => "location.href='mng-rad-nas-export.php'", 'label' => 'JSON Export', 'class' => 'btn-light'],
];

dalo_render_list_page([
    'intro' => 'mngradnaslist.php', 'help' => 'mngradnaslist',
    'checkbox_name' => 'nasname[]', 'del_action' => 'mng-rad-nas-del.php', 'del_method' => 'GET', 'form_name' => 'form_' . rand(), 'escape_all' => true,
    'additional_controls' => fn($fn) => [['onclick' => "removeCheckbox('$fn','mng-rad-nas-del.php')", 'label' => 'Delete', 'class' => 'btn-danger']],
    'prologue_end' => $ieBtns, 'empty_prologue_end' => $ieBtns, 'errorMsg' => 'Unable to read the NAS list',
    'cols' => fn() => ['id' => t('all', 'NasID'), 'nasname' => t('all', 'NasIPHost'), 'shortname' => t('all', 'NasShortname'),
                       'type' => t('all', 'NasType'), 'ports' => t('all', 'NasPorts'), 'secret' => t('all', 'NasSecret'),
                       'server' => t('all', 'NasVirtualServer'), 'community' => t('all', 'NasCommunity'), 'description' => t('all', 'NasDescription')],
    'prepare' => function () {
        global $configValues;
        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
        return ['pdo' => $pdo, 'tbl' => dalo_read_table($pdo, $configValues, 'CONFIG_DB_TBL_RADNAS'),
                'hide' => strtolower($configValues['CONFIG_IFACE_PASSWORD_HIDDEN']) == 'yes'];
    },
    'count' => fn($c) => (int)dalo_read_statement($c['pdo'], "SELECT COUNT(id) FROM {$c['tbl']}")->fetchColumn(),
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_read_statement($c['pdo'],
        "SELECT id, nasname, shortname, type, ports, secret, server, community, description FROM {$c['tbl']} ORDER BY $ob $ot LIMIT $off, $lim")->fetchAll(PDO::FETCH_NUM),
    'render_row' => function ($r, $c) {
        [$id, $nn, $sn, $tp, $pt, $sec, $srv, $com, $desc] = $r;
        $enc = urlencode($nn);
        $tt = get_tooltip_list_str(['subject' => $nn, 'actions' => [
            ['href' => "mng-rad-nas-edit.php?nasname=$enc", 'label' => t('button', 'EditNAS')],
            ['href' => "mng-rad-nas-del.php?nasname[]=$enc", 'label' => t('button', 'RemoveNAS')],
        ]]);
        return [get_checkbox_str(['name' => 'nasname[]', 'value' => $nn, 'label' => $id]), $tt, $sn, $tp, $pt, $c['hide'] ? '[secret is hidden]' : $sec, $srv, $com, $desc];
    },
]);
