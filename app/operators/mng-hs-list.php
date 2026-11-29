<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/hotspot_pages_pdo.php';

dalo_render_list_page([
    'intro' => 'mnghslist.php', 'help' => 'mnghslist',
    'extra_js' => ['static/js/request.js', 'static/js/readonly_info.js'],
    'checkbox_name' => 'name[]', 'del_action' => 'mng-hs-del.php', 'form_name' => 'form_' . rand(), 'escape_all' => true,
    'additional_controls' => fn($fn) => [['onclick' => "removeCheckbox('$fn','mng-hs-del.php')", 'label' => 'Delete', 'class' => 'btn-danger']],
    'errorMsg' => 'Unable to load hotspots',
    'cols' => fn() => ['id' => t('all', 'ID'), 'name' => t('all', 'HotSpot'), 'owner' => t('ContactInfo', 'OwnerName'),
                       'company' => t('ContactInfo', 'Company'), 'type' => t('ContactInfo', 'HotspotType')],
    'prepare' => fn() => ['pdo' => dalo_pdo_connect($GLOBALS['configValues'], $_SESSION['location_name'] ?? 'default'), 'tbl' => dalo_hotspot_table($GLOBALS['configValues'])],
    'count' => fn($c) => (int)dalo_hotspot_query($c['pdo'], "SELECT COUNT(id) FROM {$c['tbl']}")->fetchColumn(),
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_hotspot_query($c['pdo'], "SELECT id,name,owner,company,type FROM {$c['tbl']} ORDER BY $ob $ot LIMIT ?,?", [$off, $lim])->fetchAll(PDO::FETCH_NUM),
    'render_row' => function ($r, $c, $i, $raw) {
        $rawN = (string)$raw[1]; $aid = 'divContainerHotspotInfo' . $i;
        $tt = get_tooltip_list_str(['subject' => $r[1], 'onclick' => "daloInfo.hotspot('$aid','hotspot=" . rawurlencode($rawN) . "')", 'ajax_id' => $aid,
            'actions' => [['href' => 'mng-hs-edit.php?name=' . rawurlencode($rawN), 'label' => t('Tooltip', 'HotspotEdit')],
                          ['href' => 'acct-hotspot-compare.php', 'label' => t('all', 'Compare')]]]);
        return [get_checkbox_str(['name' => 'name[]', 'value' => $rawN, 'label' => $r[0]]), $tt, $r[2], $r[3], $r[4]];
    },
]);
