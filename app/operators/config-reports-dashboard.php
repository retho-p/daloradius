<?php
require_once __DIR__ . '/library/page_engine.php';

dalo_render_config_page([
    'intro' => 'configdashboard.php', 'help' => 'configdashboard',
    'apply' => function ($post, &$cfg) {
        if (trim((string)($post['CONFIG_DASHBOARD_DALO_SECRETKEY'] ?? '')) !== '') { $cfg['CONFIG_DASHBOARD_DALO_SECRETKEY'] = trim($post['CONFIG_DASHBOARD_DALO_SECRETKEY']); }
        if (in_array($post['CONFIG_DASHBOARD_DALO_DEBUG'] ?? '', ['yes', 'no'], true)) { $cfg['CONFIG_DASHBOARD_DALO_DEBUG'] = $post['CONFIG_DASHBOARD_DALO_DEBUG']; }
        foreach (['CONFIG_DASHBOARD_DALO_DELAYHARD', 'CONFIG_DASHBOARD_DALO_DELAYSOFT'] as $k) {
            if (intval($post[$k] ?? 0) > 0) { $cfg[$k] = intval($post[$k]); }
        }
        return true;
    },
    'form' => fn($cfg) => ['tabs' => [
        ['key' => 'Dashboard', 'label' => 'Dashboard', 'fieldsets' => [['title' => t('title', 'Dashboard'), 'fields' => [
            ['name' => 'CONFIG_DASHBOARD_DALO_SECRETKEY', 'caption' => t('all', 'DashboardSecretKey'), 'type' => 'text', 'value' => $cfg['CONFIG_DASHBOARD_DALO_SECRETKEY']],
            ['name' => 'CONFIG_DASHBOARD_DALO_DEBUG', 'caption' => t('all', 'DashboardDebug'), 'type' => 'select', 'selected_value' => $cfg['CONFIG_DASHBOARD_DALO_DEBUG'], 'options' => ['yes', 'no']],
        ]]]],
        ['key' => 'Settings', 'label' => 'Settings', 'fieldsets' => [['title' => t('title', 'Settings'), 'fields' => [
            ['name' => 'CONFIG_DASHBOARD_DALO_DELAYSOFT', 'caption' => t('all', 'DashboardDelaySoft'), 'type' => 'number', 'value' => $cfg['CONFIG_DASHBOARD_DALO_DELAYSOFT']],
            ['name' => 'CONFIG_DASHBOARD_DALO_DELAYHARD', 'caption' => t('all', 'DashboardDelayHard'), 'type' => 'number', 'value' => $cfg['CONFIG_DASHBOARD_DALO_DELAYHARD']],
        ]]]],
    ]],
]);
