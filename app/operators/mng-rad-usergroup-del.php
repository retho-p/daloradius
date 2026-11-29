<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/user_group_pages_pdo.php';

$uInit = is_string($_GET['username'] ?? null) ? trim($_GET['username']) : '';
$gInit = is_string($_GET['group'] ?? null) ? trim($_GET['group']) : '';

dalo_render_delete_page([
    'intro' => 'mngradusergroupdel.php', 'help' => 'mngradusergroupdel',
    'param' => 'username', 'selectbox' => true, 'fieldset_title' => ['title', 'GroupInfo'],
    'delete' => function ($raw, $post) {
        global $configValues;
        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
        [$groups, $users] = dalo_usergroup_delete($pdo, $configValues, $post);
        return ['success' => sprintf('Deleted %d group mapping(s) for a total of %d user(s)', $groups, $users), 'log' => 'Deleted user-group mappings on page: '];
    },
    'deleteError' => 'Unable to delete user-group mappings: invalid or stale selection or database operation failed',
    'options' => function () use (&$uInit, &$gInit) {
        global $configValues;
        if ($uInit !== '' && $gInit !== '') {
            $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
            $tbl = dalo_usergroup_table($configValues, 'CONFIG_DB_TBL_RADUSERGROUP');
            if (dalo_usergroup_query($pdo, "SELECT id FROM $tbl WHERE username=? AND groupname=? LIMIT 1", [$uInit, $gInit])->fetchColumn() === false) {
                $uInit = $gInit = '';
            }
        }
        return get_groups();
    },
    'fields' => fn($opts) => [
        ['name' => 'username', 'caption' => t('all', 'Username'), 'type' => 'text', 'value' => $uInit, 'tooltipText' => t('Tooltip', 'usernameTooltip')],
        ['id' => 'group', 'name' => 'group', 'caption' => t('all', 'Groupname'), 'type' => 'select', 'options' => $opts, 'selected_value' => $gInit, 'tooltipText' => t('Tooltip', 'groupTooltip')],
    ],
]);
