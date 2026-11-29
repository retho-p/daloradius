<?php
require_once __DIR__ . '/library/page_engine.php';

$dbTables = fn() => [
    'CONFIG_DB_TBL_RADCHECK' => t('all', 'radcheck'), 'CONFIG_DB_TBL_RADREPLY' => t('all', 'radreply'),
    'CONFIG_DB_TBL_RADGROUPREPLY' => t('all', 'radgroupreply'), 'CONFIG_DB_TBL_RADGROUPCHECK' => t('all', 'radgroupcheck'),
    'CONFIG_DB_TBL_RADUSERGROUP' => t('all', 'usergroup'), 'CONFIG_DB_TBL_RADACCT' => t('all', 'radacct'),
    'CONFIG_DB_TBL_RADNAS' => t('all', 'nas'), 'CONFIG_DB_TBL_NASRELOAD' => 'nasreload', 'CONFIG_DB_TBL_RADHG' => t('all', 'hunt'),
    'CONFIG_DB_TBL_RADPOSTAUTH' => t('all', 'radpostauth'), 'CONFIG_DB_TBL_RADIPPOOL' => t('all', 'radippool'),
    'CONFIG_DB_TBL_CUI' => 'cui', 'CONFIG_DB_TBL_WIMAX' => 'wimax', 'CONFIG_DB_TBL_DALOUSERINFO' => t('all', 'userinfo'),
    'CONFIG_DB_TBL_DALODICTIONARY' => t('all', 'dictionary'), 'CONFIG_DB_TBL_DALOREALMS' => t('all', 'realms'),
    'CONFIG_DB_TBL_DALOPROXYS' => t('all', 'proxys'), 'CONFIG_DB_TBL_DALOBILLINGMERCHANT' => t('all', 'billingmerchant'),
    'CONFIG_DB_TBL_DALOBILLINGPAYPAL' => t('all', 'billingpaypal'), 'CONFIG_DB_TBL_DALOBILLINGPLANS' => t('all', 'billingplans'),
    'CONFIG_DB_TBL_DALOBILLINGRATES' => t('all', 'billingrates'), 'CONFIG_DB_TBL_DALOBILLINGHISTORY' => t('all', 'billinghistory'),
    'CONFIG_DB_TBL_DALOBATCHHISTORY' => t('button', 'BatchHistory'), 'CONFIG_DB_TBL_DALOBILLINGPLANSPROFILES' => 'Billing Plans Profiles',
    'CONFIG_DB_TBL_DALOUSERBILLINFO' => t('all', 'billinginfo'), 'CONFIG_DB_TBL_DALOBILLINGINVOICE' => t('all', 'Invoice'),
    'CONFIG_DB_TBL_DALOBILLINGINVOICEITEMS' => t('all', 'InvoiceItems'), 'CONFIG_DB_TBL_DALOBILLINGINVOICESTATUS' => t('all', 'InvoiceStatus'),
    'CONFIG_DB_TBL_DALOBILLINGINVOICETYPE' => t('all', 'InvoiceType'), 'CONFIG_DB_TBL_DALOPAYMENTTYPES' => t('all', 'payment_type'),
    'CONFIG_DB_TBL_DALOPAYMENTS' => t('all', 'payments'), 'CONFIG_DB_TBL_DALOOPERATORS' => t('all', 'operators'),
    'CONFIG_DB_TBL_DALOOPERATORS_ACL' => t('all', 'operators_acl'), 'CONFIG_DB_TBL_DALOOPERATORS_ACL_FILES' => t('all', 'operators_acl_files'),
    'CONFIG_DB_TBL_DALOHOTSPOTS' => t('all', 'hotspots'), 'CONFIG_DB_TBL_DALONODE' => t('all', 'node'), 'CONFIG_DB_TBL_MESSAGES' => 'messages',
];
$dbGeneric = fn() => ['CONFIG_DB_HOST' => t('all', 'DatabaseHostname'), 'CONFIG_DB_USER' => t('all', 'DatabaseUser'), 'CONFIG_DB_PASS' => t('all', 'DatabasePass'), 'CONFIG_DB_NAME' => t('all', 'DatabaseName')];

dalo_render_config_page([
    'intro' => 'configmain.php', 'help' => 'configmain',
    'apply' => function ($post, &$cfg) use ($dbTables, $dbGeneric) {
        global $valid_db_engines;
        $eng = strtolower((string)($post['CONFIG_DB_ENGINE'] ?? ''));
        if (array_key_exists($eng, $valid_db_engines)) { $cfg['CONFIG_DB_ENGINE'] = $eng; }
        if (isset($post['CONFIG_DB_PORT']) && intval($post['CONFIG_DB_PORT']) >= 0 && intval($post['CONFIG_DB_PORT']) <= 65535) { $cfg['CONFIG_DB_PORT'] = intval($post['CONFIG_DB_PORT']); }
        foreach (array_keys($dbGeneric()) as $k) { if (isset($post[$k])) { $cfg[$k] = $post[$k]; } }
        foreach (array_keys($dbTables()) as $k) { if (isset($post[$k]) && preg_match(DB_TABLE_NAME_REGEX, $post[$k]) === 1) { $cfg[$k] = $post[$k]; } }
        return true;
    },
    'form' => function ($cfg) use ($dbTables, $dbGeneric) {
        $f0 = [
            ['name' => 'CONFIG_DB_ENGINE', 'caption' => t('all', 'DBEngine'), 'selected_value' => $cfg['CONFIG_DB_ENGINE'], 'type' => 'select', 'options' => $GLOBALS['valid_db_engines']],
            ['name' => 'CONFIG_DB_PORT', 'caption' => t('all', 'DatabasePort'), 'value' => $cfg['CONFIG_DB_PORT'], 'type' => 'number', 'min' => '0', 'max' => '65535'],
        ];
        foreach ($dbGeneric() as $k => $lbl) { $f0[] = ['name' => $k, 'caption' => $lbl, 'value' => $cfg[$k], 'type' => 'text']; }
        $f1 = [];
        foreach ($dbTables() as $k => $lbl) { $f1[] = ['name' => $k, 'caption' => $lbl, 'value' => $cfg[$k], 'pattern' => trim(DB_TABLE_NAME_REGEX, '/'), 'type' => 'text']; }
        return ['tabs' => [
            ['key' => 'Settings', 'label' => 'Settings', 'fieldsets' => [['title' => t('title', 'Settings'), 'fields' => $f0]]],
            ['key' => 'DatabaseTables', 'label' => 'DatabaseTables', 'fieldsets' => [['title' => t('title', 'DatabaseTables'), 'fields' => $f1]]],
        ]];
    },
]);
