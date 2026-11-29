<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/pos_delete.php';
require_once __DIR__ . '/library/catalog_reads_pdo.php';

dalo_render_delete_page([
    'intro' => 'billposdel.php', 'help' => 'billposdel',
    'param' => 'username', 'multiple' => false, 'keep_form_on_success' => true,
    'fieldset_title' => ['title', 'AccountRemoval'],
    'delete' => function ($raw, $post) {
        global $configValues;
        $u = is_string($raw) ? trim($raw) : '';
        $acct = $post['delradacct'] ?? '';
        if ($u === '' || !is_string($acct) || !in_array(strtolower(trim($acct)), ['', 'yes', 'no'], true)) {
            return ['failure' => 'Empty or invalid username'];
        }
        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
        dalo_delete_pos_user($pdo, $configValues, $u, strtolower(trim($acct)) === 'yes');
        return ['success' => 'Deleted user: <strong>' . dalo_esc($u) . '</strong>', 'log' => "Successfully deleted user [$u] on page: "];
    },
    'deleteError' => 'Failed to delete user',
    'options' => function () {
        global $configValues;
        return array_merge([''], dalo_catalog_read_options(dalo_catalog_read_open($configValues), $configValues, 'CONFIG_DB_TBL_RADCHECK', 'username'));
    },
    'fields' => fn($opts, $sel) => [
        ['name' => 'username', 'type' => 'select', 'caption' => t('all', 'Username'), 'options' => $opts, 'selected_value' => $sel[0] ?? ''],
        ['name' => 'delradacct', 'type' => 'select', 'caption' => t('all', 'RemoveRadacctRecords'), 'options' => ['', 'yes', 'no']],
    ],
]);
