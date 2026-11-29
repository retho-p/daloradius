<?php
require_once __DIR__ . '/library/page_engine.php';

$invalid = [];
dalo_render_config_page([
    'intro' => 'configinterface.php', 'help' => 'configinterface',
    'apply' => function ($post, &$cfg) use (&$invalid) {
        global $failureMsg, $logAction;
        $yn = ['CONFIG_IFACE_PASSWORD_HIDDEN' => t('all', 'PasswordHidden'), 'CONFIG_IFACE_TABLES_LISTING_NUM' => t('all', 'TablesListingNum'), 'CONFIG_IFACE_AUTO_COMPLETE' => t('all', 'AjaxAutoComplete')];
        foreach ($yn as $k => $lbl) {
            $v = strtolower(trim((string)($post[$k] ?? '')));
            if (in_array($v, ['yes', 'no'], true)) { $cfg[$k] = $post[$k]; } else { $invalid[$k] = $lbl; }
        }
        $n = intval(trim((string)($post['CONFIG_IFACE_TABLES_LISTING'] ?? '')));
        if ($n >= 1 && $n <= 100) { $cfg['CONFIG_IFACE_TABLES_LISTING'] = $n; } else { $invalid['CONFIG_IFACE_TABLES_LISTING'] = t('all', 'TablesListing'); }
        if ($invalid) { $failureMsg = 'Invalid input: [' . implode(', ', $invalid) . ']'; $logAction .= "$failureMsg on page: "; return false; }
        return true;
    },
    'form' => function ($cfg) use (&$invalid) {
        $yn = ['CONFIG_IFACE_PASSWORD_HIDDEN' => t('all', 'PasswordHidden'), 'CONFIG_IFACE_TABLES_LISTING_NUM' => t('all', 'TablesListingNum'), 'CONFIG_IFACE_AUTO_COMPLETE' => t('all', 'AjaxAutoComplete')];
        $fields = [];
        foreach ($yn as $k => $lbl) { $fields[] = ['type' => 'select', 'options' => ['yes', 'no'], 'caption' => $lbl, 'name' => $k, 'selected_value' => isset($invalid[$k]) ? 'yes' : $cfg[$k]]; }
        $fields[] = ['type' => 'number', 'caption' => t('all', 'TablesListing'), 'name' => 'CONFIG_IFACE_TABLES_LISTING', 'value' => isset($invalid['CONFIG_IFACE_TABLES_LISTING']) ? '' : $cfg['CONFIG_IFACE_TABLES_LISTING'], 'min' => 1, 'max' => 100];
        return ['fieldsets' => [['title' => t('title', 'Settings'), 'fields' => $fields]]];
    },
]);
