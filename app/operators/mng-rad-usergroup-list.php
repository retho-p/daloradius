<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/user_group_pages_pdo.php';

dalo_render_list_page([
    'intro' => 'mngradusergrouplist', 'help' => 'mngradusergrouplist',
    'checkbox_name' => 'usergroup[]', 'del_action' => 'mng-rad-usergroup-del.php', 'form_name' => 'form_' . rand(),
    'additional_controls' => fn($fn) => [['onclick' => "removeCheckbox('$fn','mng-rad-usergroup-del.php')", 'label' => 'Delete', 'class' => 'btn-danger']],
    'errorMsg' => 'Unable to load user-group mappings.',
    'cols' => fn() => ['username' => t('all', 'Username'), 'fullname' => t('all', 'Name'), t('all', 'Groupname') . ' (' . t('all', 'Priority') . ')', 'selected'],
    'prepare' => function () {
        global $configValues, $username;
        $username = is_string($_GET['username'] ?? null) ? str_replace('%', '', trim($_GET['username'])) : '';
        return ['pdo' => dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default'),
                'mt' => dalo_usergroup_table($configValues, 'CONFIG_DB_TBL_RADUSERGROUP'),
                'it' => dalo_usergroup_table($configValues, 'CONFIG_DB_TBL_DALOUSERINFO'),
                'where' => $username !== '' ? ' WHERE rug1.username LIKE ?' : '',
                'bind' => $username !== '' ? ['%' . $username . '%'] : [],
                'pqs' => $username !== '' ? '&username=' . urlencode($username) : ''];
    },
    'count' => fn($c) => (int)dalo_usergroup_query($c['pdo'], "SELECT COUNT(DISTINCT(rug1.username)) FROM {$c['mt']} AS rug1{$c['where']}", $c['bind'])->fetchColumn(),
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_usergroup_query($c['pdo'],
        "SELECT rug1.username,MAX(CONCAT(dui.firstname,' ',dui.lastname)) AS fullname FROM {$c['mt']} AS rug1 LEFT JOIN {$c['it']} AS dui ON rug1.username=dui.username{$c['where']} GROUP BY rug1.username ORDER BY `$ob` $ot LIMIT ?,?",
        array_merge($c['bind'], [$off, $lim]))->fetchAll(PDO::FETCH_NUM),
    'custom_tbody' => function ($rows, $c) {
        $recs = []; $users = [];
        foreach ($rows as [$u, $fn]) { $users[] = $u; $recs[$u] = ['fullname' => trim((string)$fn) !== '' ? dalo_esc($fn) : '(n/d)', 'groups' => []]; }
        if ($users) {
            $ph = implode(',', array_fill(0, count($users), '?'));
            foreach (dalo_usergroup_query($c['pdo'], "SELECT username,groupname,priority FROM {$c['mt']} WHERE username IN ($ph) ORDER BY username ASC,priority ASC,groupname ASC", $users)->fetchAll(PDO::FETCH_NUM) as [$u, $g, $p]) {
                $recs[$u]['groups'][] = [$g, $p];
            }
        }
        $cell = function ($u, $g, $p) {
            echo '<td>';
            print_tooltip_list(['subject' => dalo_esc($g) . " ($p)", 'actions' => [
                ['href' => 'mng-rad-usergroup-edit.php?username=' . urlencode($u) . '&current_group=' . urlencode($g), 'label' => t('Tooltip', 'EditUserGroup')],
                ['href' => 'mng-rad-usergroup-list-user.php?username=' . urlencode($u) . '&group=' . urlencode($g), 'label' => t('Tooltip', 'ListUserGroups')],
            ]]);
            echo '</td><td>';
            print_checkbox(['name' => 'usergroup[]', 'value' => dalo_esc(dalo_usergroup_selection($u, $g))]);
            echo '</td>';
        };
        foreach ($recs as $u => $data) {
            if (!$data['groups']) { continue; }
            $rs = count($data['groups']);
            echo '<tr>';
            printf('<td rowspan="%d">%s</td><td rowspan="%d">%s</td>', $rs, dalo_esc($u), $rs, $data['fullname']);
            $cell($u, $data['groups'][0][0], $data['groups'][0][1]);
            echo '</tr>';
            for ($i = 1; $i < $rs; $i++) { echo '<tr>'; $cell($u, $data['groups'][$i][0], $data['groups'][$i][1]); echo '</tr>'; }
        }
    },
]);
