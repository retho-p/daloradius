<?php
require_once __DIR__ . '/library/page_engine.php';

dalo_render_config_page([
    'intro' => 'configuser.php', 'help' => 'configuser',
    'apply' => function ($post, &$cfg) {
        global $failureMsg, $logAction;
        $inv = [];
        $enc = strtolower(trim((string)($post['CONFIG_DB_PASSWORD_ENCRYPTION'] ?? '')));
        if (in_array($enc, ['yes', 'no'], true)) { $cfg['CONFIG_DB_PASSWORD_ENCRYPTION'] = $enc; } else { $inv[] = 'Allow cleartext password in db'; }
        $rc = trim((string)($post['CONFIG_USER_ALLOWEDRANDOMCHARS'] ?? ''));
        if ($rc !== '' && preg_match(ALLOWED_RANDOM_CHARS_REGEX, $rc) === 1) { $cfg['CONFIG_USER_ALLOWEDRANDOMCHARS'] = $rc; } else { $inv[] = t('all', 'RandomChars'); }
        $min = intval($post['CONFIG_DB_PASSWORD_MIN_LENGTH'] ?? 0);
        if ($min > 0) {
            $cfg['CONFIG_DB_PASSWORD_MIN_LENGTH'] = $min;
            $max = intval($post['CONFIG_DB_PASSWORD_MAX_LENGTH'] ?? 0);
            $cfg['CONFIG_DB_PASSWORD_MAX_LENGTH'] = $max > $min ? $max : $min + 4;
        } else { $inv[] = 'Password max length'; $inv[] = 'Password min length'; }
        if ($inv) { $failureMsg = 'Invalid input: [' . implode(', ', $inv) . ']'; $logAction .= "$failureMsg on page: "; return false; }
        return true;
    },
    'form' => fn($cfg) => ['fieldsets' => [['title' => t('title', 'Settings'), 'fields' => [
        ['type' => 'select', 'options' => ['yes', 'no'], 'caption' => 'Allow cleartext password attributes in db', 'name' => 'CONFIG_DB_PASSWORD_ENCRYPTION', 'selected_value' => $cfg['CONFIG_DB_PASSWORD_ENCRYPTION'], 'tooltipText' => 'This setting only controls RADIUS password attributes in radcheck. User portal passwords are always stored as secure hashes.'],
        ['type' => 'text', 'caption' => t('all', 'RandomChars'), 'name' => 'CONFIG_USER_ALLOWEDRANDOMCHARS', 'value' => $cfg['CONFIG_USER_ALLOWEDRANDOMCHARS'], 'pattern' => trim(ALLOWED_RANDOM_CHARS_REGEX, '/')],
        ['type' => 'number', 'caption' => 'Password min length', 'name' => 'CONFIG_DB_PASSWORD_MIN_LENGTH', 'value' => $cfg['CONFIG_DB_PASSWORD_MIN_LENGTH'], 'min' => '1'],
        ['type' => 'number', 'caption' => 'Password max length', 'name' => 'CONFIG_DB_PASSWORD_MAX_LENGTH', 'value' => $cfg['CONFIG_DB_PASSWORD_MAX_LENGTH'], 'min' => '2'],
    ]]]],
]);
