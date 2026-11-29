<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/ip_pool_pages_pdo.php';

dalo_render_delete_page([
    'intro' => 'mngradippooldel.php', 'help' => 'mngradippooldel',
    'param' => 'item', 'assoc_options' => true, 'fieldset_title' => ['title', 'IPPoolInfo'],
    'caption' => fn() => sprintf('%s - %s', t('all', 'PoolName'), t('all', 'IPAddress')),
    'preselect' => fn($raw) => array_map(fn($id) => 'ippool-' . $id, dalo_ippool_selection($raw)),
    'delete' => function ($raw) {
        global $configValues;
        $ids = dalo_ippool_selection($raw);
        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
        $del = dalo_ippool_delete($pdo, $configValues, $ids);
        return ['selected' => array_map(fn($id) => 'ippool-' . $id, $ids), 'success' => sprintf('Deleted %d ippool item(s)', $del), 'log' => 'Deleted IP pool selection on page: '];
    },
    'deleteError' => 'Unable to delete IP pool selection',
    'options' => fn() => dalo_ippool_options(dalo_pdo_connect($GLOBALS['configValues'], $_SESSION['location_name'] ?? 'default'), $GLOBALS['configValues']),
]);
