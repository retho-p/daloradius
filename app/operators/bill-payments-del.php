<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/payments_pdo.php';

dalo_render_delete_page([
    'intro' => 'paymentsdel.php', 'help' => 'paymentsdel',
    'param' => 'payment_id', 'caption' => ['all', 'PaymentId'], 'fieldset_title' => ['title', 'PaymentInfo'],
    'keep_form_on_success' => true, 'assoc_options' => true,
    'delete' => function ($raw) {
        global $configValues, $operator;
        $ids = dalo_payment_ids($raw ?? []);
        $pdo = dalo_payment_open($configValues);
        $count = dalo_payment_mutate($pdo, $configValues, 'del', $ids, [], $operator);
        return ['success' => sprintf('Deleted %d payment(s)', $count), 'log' => 'Successful payment deletion on page: '];
    },
    'deleteError' => 'Failed to delete payments; verify the selected rows before retrying',
    'options' => function () {
        global $configValues;
        $pdo = dalo_payment_open($configValues);
        $tbl = dalo_payment_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOPAYMENTS');
        $opts = [];
        foreach (dalo_catalog_read_rows($pdo, "SELECT id FROM $tbl") as $r) { $opts[(int)$r[0]] = (int)$r[0]; }
        return $opts;
    },
]);
