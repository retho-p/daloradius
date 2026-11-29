<?php
require_once __DIR__ . '/library/page_engine.php';
require_once dirname(__DIR__) . '/common/includes/pdo_core.php';
include_once __DIR__ . '/include/management/operator_identity.php';

dalo_render_list_page([
    'intro' => 'configoperatorslist.php', 'help' => 'configoperatorslist', 'defaultOrderType' => 'desc',
    'checkbox_name' => 'operator_username[]', 'del_action' => 'config-operators-del.php', 'escape_all' => true,
    'errorMsg' => 'Unable to load operators.',
    'cols' => fn() => ['id' => t('all', 'ID'), 'username' => t('all', 'Username'), 'auth_source' => t('all', 'AuthenticationSource'),
                       'identity_status' => t('all', 'ExternalIdentity'), 'fullname' => 'Full name', 'title' => 'Title'],
    'prepare' => function () {
        global $configValues;
        $pdo = dalo_core_open($configValues);
        return ['pdo' => $pdo, 'tbl' => dalo_core_table($configValues, 'CONFIG_DB_TBL_DALOOPERATORS', null, $pdo, 'operator catalog table')];
    },
    'count' => fn($c) => (int)$c['pdo']->query("SELECT COUNT(id) FROM {$c['tbl']}")->fetchColumn(),
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_core_rows($c['pdo'],
        "SELECT id, username, auth_source, CASE WHEN external_id IS NULL OR external_id='' THEN 'Not linked' ELSE 'Linked' END AS identity_status,
                CONCAT(firstname, ' ', lastname) AS fullname, title FROM {$c['tbl']} ORDER BY $ob $ot LIMIT :limit OFFSET :offset",
        [':limit' => $lim, ':offset' => $off]),
    'render_row' => function ($r) {
        [$id, $u, $src, $st, $fn, $title] = $r;
        $tt = get_tooltip_list_str(['subject' => $u, 'actions' => [['href' => 'config-operators-edit.php?operator_username=' . urlencode($u), 'label' => t('Tooltip', 'UserEdit')]]]);
        return [get_checkbox_str(['name' => 'operator_username[]', 'value' => $u, 'label' => $id]), $tt, operator_auth_source_label($src), $st === 'Linked' ? t('all', 'Linked') : t('all', 'NotLinked'), $fn, $title];
    },
]);
