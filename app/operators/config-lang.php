<?php
require_once __DIR__ . '/library/page_engine.php';

dalo_render_config_page([
    'intro' => 'configlang.php', 'help' => 'configlang',
    'apply' => function ($post, &$cfg) {
        global $operators_valid_languages;
        $v = strtolower(trim((string)($post['CONFIG_LANG'] ?? '')));
        if ($v !== '' && array_key_exists($v, $operators_valid_languages)) {
            $cfg['CONFIG_LANG'] = $post['CONFIG_LANG'];
            return true;
        }
        return false;
    },
    'form' => fn($cfg) => ['fieldsets' => [['title' => t('title', 'Settings'), 'fields' => [
        ['name' => 'CONFIG_LANG', 'type' => 'select', 'caption' => t('all', 'PrimaryLanguage'), 'options' => $GLOBALS['operators_valid_languages'], 'selected_value' => $cfg['CONFIG_LANG']],
    ]]]],
]);
