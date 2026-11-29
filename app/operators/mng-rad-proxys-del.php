<?php
require_once __DIR__ . '/library/page_engine.php';
include_once __DIR__ . '/include/management/realmProxyPdo.php';

dalo_render_delete_page([
    'intro' => 'mngradproxysdel.php', 'help' => 'mngradproxysdel',
    'param' => 'proxyname', 'caption' => ['all', 'ProxyName'], 'fieldset_title' => ['title', 'ProxyInfo'],
    'delete' => function ($raw) {
        global $configValues, $operator;
        $res = realm_proxy_mutate($configValues, $_SESSION['location_name'] ?? 'default', $operator, 'proxy', 'delete', is_string($raw) ? [$raw] : ($raw ?? []));
        $esc = array_map('dalo_esc', $res['names']);
        return ['success' => 'Deleted proxy(s): <strong>' . implode(', ', $esc) . '</strong>', 'log' => 'Successfully deleted proxy(s) on page: '];
    },
    'errorMap' => fn($e) => $e instanceof RealmProxyUncertainException
        ? 'Realm/proxy state uncertain; verify file and database before retrying'
        : 'Unable to delete proxy(s) and update configuration; no change applied',
    'options' => function () {
        global $configValues;
        [$pdo, $tables] = realm_proxy_connect($configValues, $_SESSION['location_name'] ?? 'default');
        return $pdo->query("SELECT DISTINCT(proxyname) FROM {$tables['proxy']} ORDER BY proxyname")->fetchAll(PDO::FETCH_COLUMN);
    },
]);
