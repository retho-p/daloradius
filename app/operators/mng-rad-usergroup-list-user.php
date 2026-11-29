<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/user_group_pages_pdo.php';

dalo_render_list_page([
    'intro' => 'mngradusergrouplistuser', 'help' => 'mngradusergrouplistuser', 'defaultOrderBy' => 'priority',
    'checkbox_name' => 'usergroup[]', 'del_action' => 'mng-rad-usergroup-del.php', 'form_name' => 'form_' . rand(),
    'additional_controls' => fn($fn) => [['onclick' => "removeCheckbox('$fn','mng-rad-usergroup-del.php')", 'label' => 'Delete', 'class' => 'btn-danger']],
    'errorMsg' => 'Unable to load user-group mappings.',
    'cols' => fn() => ['selected', 'mapping', 'groupname' => t('all', 'Groupname'), 'priority' => t('all', 'Priority')],
    'prepare' => function () {
        global $configValues, $username;
        $username = is_string($_GET['username'] ?? null) ? trim($_GET['username']) : '';
        return ['pdo' => dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default'),
                'tbl' => dalo_usergroup_table($configValues, 'CONFIG_DB_TBL_RADUSERGROUP'), 'u' => $username,
                'pqs' => $username !== '' ? '&username=' . urlencode($username) : '',
                'title_suffix' => $username !== '' ? ' :: ' . dalo_esc($username) : ''];
    },
    'count' => fn($c) => (int)dalo_usergroup_query($c['pdo'], "SELECT COUNT(*) FROM {$c['tbl']} WHERE username=?", [$c['u']])->fetchColumn(),
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_usergroup_query($c['pdo'], "SELECT groupname,priority FROM {$c['tbl']} WHERE username=? ORDER BY `$ob` $ot LIMIT ?,?", [$c['u'], $off, $lim])->fetchAll(PDO::FETCH_NUM),
    'render_row' => function ($r, $c, $i) {
        [$gn, $prio] = $r;
        $tt = get_tooltip_list_str(['subject' => $i, 'actions' => [
            ['href' => 'mng-rad-usergroup-edit.php?username=' . urlencode($c['u']) . '&current_group=' . urlencode($gn), 'label' => t('Tooltip', 'EditUserGroup')],
            ['href' => 'mng-rad-usergroup-del.php?username=' . urlencode($c['u']) . '&group=' . urlencode($gn), 'label' => t('Tooltip', 'DeleteUserGroup')],
        ]]);
        return [get_checkbox_str(['name' => 'usergroup[]', 'value' => dalo_esc(dalo_usergroup_selection($c['u'], $gn))]), $tt, dalo_esc($gn), dalo_esc($prio)];
    },
]);
