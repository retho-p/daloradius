<?php
require_once __DIR__ . '/library/page_engine.php';
include_once __DIR__ . '/include/management/realmProxyPdo.php';

dalo_render_delete_page([
    'intro' => 'mngradrealmsdel.php', 'help' => 'mngradrealmsdel',
    'param' => 'realmname', 'caption' => ['all', 'RealmName'], 'fieldset_title' => ['title', 'RealmInfo'],
    'delete' => function ($raw) {
        global $configValues, $operator;
        $res = realm_proxy_mutate($configValues, $_SESSION['location_name'] ?? 'default', $operator, 'realm', 'delete', is_string($raw) ? [$raw] : ($raw ?? []));
        $esc = array_map('dalo_esc', $res['names']);
        return ['success' => 'Deleted realm(s): <strong>' . implode(', ', $esc) . '</strong>', 'log' => 'Successfully deleted realm(s) on page: '];
    },
    'errorMap' => fn($e) => $e instanceof RealmProxyUncertainException
        ? 'Realm/proxy state uncertain; verify file and database before retrying'
        : 'Unable to delete realm(s) and update configuration; no change applied',
    'options' => function () {
        global $configValues;
        [$pdo, $tables] = realm_proxy_connect($configValues, $_SESSION['location_name'] ?? 'default');
        return $pdo->query("SELECT DISTINCT(realmname) FROM {$tables['realm']} ORDER BY realmname")->fetchAll(PDO::FETCH_COLUMN);
    },
]);
