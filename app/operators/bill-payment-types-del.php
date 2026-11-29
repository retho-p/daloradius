<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/payment_types_pdo.php';

dalo_render_delete_page([
    'intro' => 'paymenttypesdel.php', 'help' => 'paymenttypesdel',
    'param' => 'paymentname', 'caption' => ['all', 'PayTypeName'], 'fieldset_title' => ['title', 'PayTypeInfo'],
    'keep_form_on_success' => true,
    'delete' => function ($raw) {
        global $configValues, $operator;
        $names = dalo_payment_type_names($raw ?? []);
        $pdo = dalo_payment_open($configValues);
        $count = dalo_payment_type_mutate($pdo, $configValues, 'del', $names, '', $operator);
        return ['success' => sprintf('Deleted %d payment type(s)', $count), 'log' => 'Successful payment type deletion on page: '];
    },
    'deleteError' => 'Failed to delete payment types: invalid, missing, ambiguous or referenced selection; verify its state before retrying',
    'options' => function () {
        global $configValues;
        $pdo = dalo_payment_open($configValues);
        $tbl = dalo_payment_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOPAYMENTTYPES');
        return array_map(fn($r) => (string)$r[0], dalo_catalog_read_rows($pdo, "SELECT DISTINCT(value) FROM $tbl"));
    },
]);
