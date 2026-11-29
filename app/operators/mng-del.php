<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/user_delete.php';

dalo_render_delete_page([
    'intro' => 'mngdel.php', 'help' => 'mngdel',
    'param' => 'username', 'keep_form_on_success' => true, 'fieldset_title' => ['title', 'AccountRemoval'],
    'delete' => function ($raw, $post) {
        global $configValues;
        if (array_key_exists('username', $post) && array_key_exists('clearSessionsUsers', $post)) {
            throw new InvalidArgumentException('Ambiguous deletion request');
        }
        $pdo = dalo_pdo_connect($configValues);
        if (array_key_exists('username', $post)) {
            if (array_key_exists('attribute', $post) || array_key_exists('tablename', $post)) {
                if (!is_string($post['username']) || !is_string($post['attribute'] ?? null) || !is_string($post['tablename'] ?? null)) {
                    throw new InvalidArgumentException('Invalid attribute removal');
                }
                dalo_user_delete_attribute($pdo, $configValues, $post['username'], $post['attribute'], $post['tablename']);
                return ['success' => sprintf('Deleted attribute %s for user %s', dalo_esc(explode('__', $post['attribute'], 2)[1]), dalo_esc($post['username'])),
                        'log' => 'Deleted user attribute on page: '];
            }
            $users = dalo_user_delete_selection($post['username']);
            $choice = $post['delradacct'] ?? '';
            if (!is_string($choice) || !in_array($choice, ['', 'yes', 'no'], true)) { throw new InvalidArgumentException('Invalid accounting selection'); }
            $count = dalo_user_delete_accounts($pdo, $configValues, $users, $choice === 'yes');
            return ['success' => sprintf('%d user(s) have been deleted', $count), 'log' => sprintf('%d user(s) deleted on page: ', $count)];
        }
        if (array_key_exists('clearSessionsUsers', $post)) {
            $count = dalo_user_delete_sessions($pdo, $configValues, dalo_user_delete_sessions_selection($post['clearSessionsUsers']));
            return ['success' => sprintf("%d user' session(s) have been cleaned", $count), 'log' => sprintf('%d session(s) cleaned on page: ', $count)];
        }
        throw new InvalidArgumentException('No users or sessions selected');
    },
    'errorMap' => fn($e) => $e instanceof DomainException ? dalo_esc($e->getMessage()) : 'Invalid or stale removal selection; no changes were saved',
    'options' => function () {
        global $configValues;
        $tbl = dalo_user_delete_table($configValues, 'CONFIG_DB_TBL_RADCHECK');
        return dalo_pdo_connect($configValues)->query("SELECT DISTINCT username FROM $tbl ORDER BY username")->fetchAll(PDO::FETCH_COLUMN);
    },
    'fields' => fn($opts) => [
        ['name' => 'username[]', 'id' => 'username', 'type' => 'select', 'caption' => t('all', 'Username'), 'options' => $opts, 'multiple' => true, 'size' => 5],
        ['name' => 'delradacct', 'type' => 'select', 'caption' => t('all', 'RemoveRadacctRecords'), 'options' => ['', 'yes', 'no']],
    ],
]);
