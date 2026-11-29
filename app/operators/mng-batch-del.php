<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/batch_delete.php';
require_once __DIR__ . '/library/catalog_reads_pdo.php';

dalo_render_delete_page([
    'intro' => 'mngbatchdel.php', 'help' => 'mngbatchdel',
    'param' => 'batch_name', 'multiple' => false, 'fieldset_title' => ['title', 'BatchRemoval'],
    'delete' => function ($raw, $post) {
        global $configValues;
        if ($raw !== null && !is_string($raw)) { throw new InvalidArgumentException('Invalid batch name'); }
        $name = is_string($raw) ? trim($raw) : '';
        $ids = dalo_batch_delete_ids($post['batch_id'] ?? null);
        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
        [$batches, $users] = dalo_delete_user_batches($pdo, $configValues, $ids, $name);
        $msg = sprintf('Successfully deleted %d batch(es) [%d user(s)]', $batches, $users);
        return ['success' => $msg, 'log' => "$msg on page: "];
    },
    'deleteError' => 'Failed to delete batch; no rows were deleted',
    'options' => function () {
        global $configValues;
        return dalo_catalog_read_options(dalo_catalog_read_open($configValues), $configValues, 'CONFIG_DB_TBL_DALOBATCHHISTORY', 'batch_name', true);
    },
    'fields' => fn($opts) => [array_merge(
        ['name' => 'batch_name', 'caption' => t('all', 'BatchName'), 'type' => 'text'],
        count($opts) > 0 ? ['datalist' => $opts] : ['disabled' => true]
    )],
]);
