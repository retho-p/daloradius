<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/dictionary_pages_pdo.php';

dalo_render_delete_page([
    'intro' => 'mngradattributesdel.php', 'help' => 'mngradattributesdel',
    'param' => 'vendor__attribute', 'assoc_options' => true, 'size' => 25, 'keep_form_on_success' => true,
    'caption' => fn() => t('all', 'VendorName') . ' - ' . t('all', 'Attribute'),
    'fieldset_title' => ['title', 'VendorAttribute'],
    'delete' => function ($raw) {
        global $configValues;
        $pairs = dalo_dictionary_selection(is_string($raw) ? [$raw] : $raw);
        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
        $deleted = dalo_dictionary_delete($pdo, $configValues, $pairs);
        return ['success' => sprintf('Deleted %s dictionary row(s) in %s vendor/attribute(s)', $deleted, count($pairs)), 'log' => 'Deleted dictionary selection on page: '];
    },
    'deleteError' => 'Could not delete dictionary selection',
    'options' => function () {
        global $configValues;
        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
        $tbl = dalo_dictionary_table($configValues);
        $opts = [];
        foreach ($pdo->query("SELECT Vendor, Attribute FROM $tbl ORDER BY Vendor, Attribute")->fetchAll(PDO::FETCH_NUM) as [$v, $a]) {
            if ($v !== null && $a !== null && $v !== '' && $a !== '') {
                $opts[dalo_dictionary_selection_token($v, $a)] = $v . ' - ' . $a;
            }
        }
        return $opts;
    },
]);
