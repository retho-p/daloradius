<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/invoice_delete.php';
require_once __DIR__ . '/library/invoice_reads_pdo.php';

dalo_render_delete_page([
    'intro' => 'billinvoicedel.php', 'help' => 'billinvoicedel',
    'param' => 'invoice_id', 'caption' => ['all', 'InvoiceID'], 'fieldset_title' => ['title', 'InvoiceRemoval'],
    'keep_form_on_success' => true, 'assoc_options' => true,
    'delete' => function ($raw) {
        global $configValues;
        $ids = dalo_invoice_ids_from_post($raw ?? []);
        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
        [$inv, $items, $pay] = dalo_delete_invoices($pdo, $configValues, $ids);
        $msg = sprintf('Deleted %d invoice id(s), %d item(s) and %d payment(s)', $inv, $items, $pay);
        return ['success' => $msg, 'log' => "Successfully $msg on page: "];
    },
    'errorMap' => fn($e) => $e instanceof InvalidArgumentException ? 'Empty or invalid invoice id(s)' : 'Failed to delete invoice(s) and dependent records',
    'options' => function () {
        global $configValues;
        $pdo = dalo_invoice_read_open($configValues);
        $tbl = dalo_invoice_read_table($configValues, 'CONFIG_DB_TBL_DALOBILLINGINVOICE');
        $opts = [];
        foreach (dalo_invoice_read_rows($pdo, "SELECT id FROM $tbl") as $r) { $opts[(int)$r[0]] = (int)$r[0]; }
        return $opts;
    },
]);
