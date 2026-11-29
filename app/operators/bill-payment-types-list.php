<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/payment_types_pdo.php';

dalo_render_list_page([
    'intro' => 'paymenttypeslist.php', 'help' => 'paymenttypeslist',
    'checkbox_name' => 'paymentname[]', 'del_action' => 'bill-payment-types-del.php', 'escape_all' => true,
    'cols' => fn() => ['selected', 'id' => t('all', 'ID'), 'paymentname' => t('all', 'PayTypeName'), t('all', 'PayTypeNotes')],
    'prepare' => function () {
        global $configValues;
        foreach (['orderBy', 'orderType'] as $f) { dalo_payment_scalar($_GET, $f); }
        $pdo = dalo_payment_open($configValues);
        return ['pdo' => $pdo, 'tbl' => dalo_payment_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOPAYMENTTYPES')];
    },
    'count' => fn($c) => (int)dalo_catalog_read_rows($c['pdo'], "SELECT COUNT(id) FROM {$c['tbl']}")[0][0],
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_catalog_read_rows($c['pdo'], "SELECT id,value AS paymentName,notes FROM {$c['tbl']} ORDER BY $ob $ot LIMIT :offset,:limit", [':offset' => $off, ':limit' => $lim]),
    'on_error' => fn($e) => dalo_payment_type_read_failure($e),
    'render_row' => function ($r, $c, $i, $raw) {
        $rawName = (string)$raw[1];
        $tt = get_tooltip_list_str(['subject' => $r[0], 'actions' => [
            ['href' => 'bill-payment-types-edit.php?paymentname=' . urlencode($rawName), 'label' => t('Tooltip', 'EditPayType')],
            ['href' => 'bill-payment-types-del.php?paymentname=' . urlencode($rawName), 'label' => t('Tooltip', 'RemovePayType')],
        ]]);
        return [get_checkbox_str(['name' => 'paymentname[]', 'value' => $rawName]), $tt, $r[1], $r[2]];
    },
]);
