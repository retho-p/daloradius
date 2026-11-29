<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/billing_rates_pdo.php';

dalo_render_delete_page([
    'intro' => 'billratesdel.php', 'help' => 'billratesdel',
    'param' => 'ratename', 'caption' => ['all', 'RateName'], 'fieldset_title' => ['title', 'RateInfo'],
    'delete' => function ($raw) {
        global $configValues, $operator;
        $pdo = dalo_catalog_read_open($configValues);
        $count = dalo_rate_mutate($pdo, $configValues, 'del', $raw ?? [], [], $operator);
        return ['success' => sprintf('Deleted %d rate(s)', $count), 'log' => 'Deleted rates on page: '];
    },
    'deleteError' => 'Failed deleting rate(s); check the selection and current state before retrying',
    'options' => function () {
        global $configValues;
        $pdo = dalo_catalog_read_open($configValues);
        $tbl = dalo_read_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOBILLINGRATES');
        return array_map(fn($r) => (string)$r[0], dalo_catalog_read_rows($pdo, "SELECT DISTINCT(rateName) FROM $tbl ORDER BY rateName ASC"));
    },
]);
