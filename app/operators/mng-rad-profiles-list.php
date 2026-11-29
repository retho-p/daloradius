<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/group_profiles_pdo.php';

dalo_render_list_page([
    'intro' => 'mngradprofiles.php', 'help' => 'mngradprofileslist', 'defaultOrderType' => 'desc',
    'checkbox_name' => 'profile_names[]', 'del_action' => 'mng-rad-profiles-del.php', 'form_name' => 'form_' . rand(), 'escape_all' => true,
    'additional_controls' => fn($fn) => [['onclick' => "removeCheckbox('$fn','mng-rad-profiles-del.php')", 'label' => 'Delete', 'class' => 'btn-danger']],
    'cols' => fn() => ['selected', 'groupname' => t('all', 'Groupname'), 'users' => t('all', 'TotalUsers')],
    'prepare' => function () {
        global $configValues;
        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
        $rgr = dalo_group_table($configValues, 'CONFIG_DB_TBL_RADGROUPREPLY');
        $rgc = dalo_group_table($configValues, 'CONFIG_DB_TBL_RADGROUPCHECK');
        $rug = dalo_group_table($configValues, 'CONFIG_DB_TBL_RADUSERGROUP');
        return ['pdo' => $pdo,
                'countSql' => "SELECT COUNT(*) FROM (SELECT groupname FROM $rgr UNION SELECT groupname FROM $rgc) AS profiles",
                'sql' => "SELECT DISTINCT(rgr.groupname) AS groupname, COUNT(DISTINCT(rug.username)) AS users FROM $rgr AS rgr LEFT JOIN $rug AS rug ON rgr.groupname=rug.groupname GROUP BY rgr.groupname
                          UNION SELECT DISTINCT(rgc.groupname) AS groupname, COUNT(DISTINCT(rug.username)) AS users FROM $rgc AS rgc LEFT JOIN $rug AS rug ON rgc.groupname=rug.groupname GROUP BY rgc.groupname"];
    },
    'count' => fn($c) => (int)dalo_group_query($c['pdo'], $c['countSql'])->fetchColumn(),
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_group_query($c['pdo'], $c['sql'] . " ORDER BY `$ob` $ot LIMIT ?,?", [$off, $lim])->fetchAll(PDO::FETCH_NUM),
    'render_row' => function ($r) {
        $gn = $r[0]; $enc = urlencode($gn);
        $tt = get_tooltip_list_str(['subject' => $gn, 'actions' => [
            ['href' => "mng-rad-profiles-edit.php?profile_name=$enc", 'label' => t('button', 'EditProfile')],
            ['href' => "include/management/fileExport.php?reportType=usernameListByGroup&reportFormat=csv&groupname=$enc", 'label' => 'Export Users CSV'],
            ['href' => "mng-rad-profiles-del.php?profile_name=$enc", 'label' => t('button', 'RemoveProfile')],
        ]]);
        return [get_checkbox_str(['name' => 'profile_names[]', 'value' => $gn]), $tt, $r[1]];
    },
]);
