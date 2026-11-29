<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/dictionary_pages_pdo.php';

dalo_render_list_page([
    'intro' => 'mngradattributeslist.php', 'help' => 'mngradattributeslist',
    'extra_js' => ['static/js/request.js', 'static/js/readonly_info.js'],
    'checkbox_name' => 'vendor__attribute[]', 'del_action' => 'mng-rad-attributes-del.php', 'errorMsg' => 'Could not load dictionary list',
    'cols' => fn() => ['selected', 'id' => t('all', 'ID'), 'vendor' => t('all', 'VendorName'), 'attribute' => t('all', 'VendorAttribute')],
    'prepare' => function () {
        global $configValues, $vendor;
        $vendor = str_replace('%', '', dalo_dictionary_text($_GET['vendor'] ?? '', 256));
        $where = "(Type <> '' OR Type IS NOT NULL)" . ($vendor !== '' ? ' AND Vendor LIKE :filter' : '');
        $bind = $vendor !== '' ? [':filter' => '%' . $vendor . '%'] : [];
        return ['pdo' => dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default'),
                'tbl' => dalo_dictionary_table($configValues), 'where' => $where, 'bind' => $bind,
                'pqs' => $vendor !== '' ? '&vendor=' . urlencode($vendor) : ''];
    },
    'count' => function ($c) {
        $st = $c['pdo']->prepare("SELECT COUNT(id) FROM {$c['tbl']} WHERE {$c['where']}");
        $st->execute($c['bind']); return (int)$st->fetchColumn();
    },
    'rows' => function ($c, $ob, $ot, $off, $lim) {
        $st = $c['pdo']->prepare("SELECT id, Vendor, Attribute FROM {$c['tbl']} WHERE {$c['where']} ORDER BY $ob $ot LIMIT :offset, :limit");
        foreach ($c['bind'] as $k => $v) { $st->bindValue($k, $v, PDO::PARAM_STR); }
        $st->bindValue(':offset', $off, PDO::PARAM_INT); $st->bindValue(':limit', $lim, PDO::PARAM_INT);
        $st->execute(); return $st->fetchAll(PDO::FETCH_NUM);
    },
    'render_row' => function ($r, $c, $i) {
        [$id, $v, $a] = $r; $aid = 'divContainerAttributeInfo_' . $i;
        $tt = get_tooltip_list_str(['subject' => dalo_esc($id), 'onclick' => "daloInfo.attribute('$aid','attribute=" . rawurlencode((string)$a) . "')", 'ajax_id' => $aid,
            'actions' => [['href' => 'mng-rad-attributes-edit.php?vendor=' . rawurlencode((string)$v) . '&attribute=' . rawurlencode((string)$a), 'label' => t('Tooltip', 'AttributeEdit')]]]);
        return [get_checkbox_str(['name' => 'vendor__attribute[]', 'value' => dalo_dictionary_selection_token((string)$v, (string)$a)]), $tt, dalo_esc($v), dalo_esc($a)];
    },
]);
