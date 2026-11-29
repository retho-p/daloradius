<?php
require_once __DIR__ . '/library/page_engine.php';

$ynMap = fn() => ['CONFIG_LOG_PAGES' => t('all', 'PagesLogging'), 'CONFIG_LOG_QUERIES' => t('all', 'QueriesLogging'), 'CONFIG_LOG_ACTIONS' => t('all', 'ActionsLogging'), 'CONFIG_DEBUG_SQL' => t('all', 'LoggingDebugInfo'), 'CONFIG_DEBUG_SQL_ONPAGE' => t('all', 'LoggingDebugOnPages')];
$lfMap = fn() => ['CONFIG_SYSLOG_FILE' => 'SYSLOG ' . t('all', 'FilenameLogging'), 'CONFIG_RADIUSLOG_FILE' => 'RADIUSLOG ' . t('all', 'FilenameLogging'), 'CONFIG_BOOTLOG_FILE' => 'BOOTLOG ' . t('all', 'FilenameLogging')];

dalo_render_config_page([
    'intro' => 'configlogging.php', 'help' => 'configlogging',
    'apply' => function ($post, &$cfg) use ($ynMap, $lfMap) {
        global $failureMsg, $logAction;
        $errs = [];
        foreach (array_keys($ynMap()) as $k) {
            if (in_array(strtolower(trim((string)($post[$k] ?? ''))), ['yes', 'no'], true)) { $cfg[$k] = $post[$k]; }
        }
        $prefix = $cfg['CONFIG_PATH_DALO_VARIABLE_DATA'] . '/log';
        $cand = trim((string)($post['CONFIG_LOG_FILE'] ?? ''));
        if ($cand !== '' && is_dir($prefix) && str_starts_with($cand, $prefix) && strpos($cand, '..') === false && str_ends_with($cand, '.log') && (is_writable($cand) || is_writable(dirname($cand)))) {
            $cfg['CONFIG_LOG_FILE'] = $cand;
        } else { $errs[] = 'CONFIG_LOG_FILE'; }
        $lfs = $lfMap();
        foreach (array_keys($lfs) as $k) {
            if (!empty($post[$k]) && preg_match(LOG_FILEPATH_REGEX, $post[$k]) === 1) { $cfg[$k] = $post[$k]; } else { $errs[] = $k; }
        }
        if (!$errs) { return true; }
        $failureMsg = 'Error while saving configuration. ';
        if (in_array('CONFIG_LOG_FILE', $errs, true)) {
            $failureMsg .= sprintf('Ensure that daloRADIUS log file name locates a writable .log file contained in %s', $prefix);
            $errs = array_diff($errs, ['CONFIG_LOG_FILE']);
        }
        if ($errs) { $failureMsg .= sprintf('You have specified invalid path(s) for the following log file(s): %s.', implode(', ', array_map(fn($k) => $lfs[$k], $errs))); }
        $logAction .= "$failureMsg on page: ";
        return false;
    },
    'form' => function ($cfg) use ($ynMap, $lfMap) {
        $f0 = [];
        foreach ($ynMap() as $k => $lbl) { $f0[] = ['type' => 'select', 'options' => ['yes', 'no'], 'caption' => $lbl, 'name' => $k, 'selected_value' => $cfg[$k]]; }
        $f0[] = ['type' => 'text', 'caption' => t('all', 'FilenameLogging'), 'name' => 'CONFIG_LOG_FILE', 'value' => $cfg['CONFIG_LOG_FILE']];
        $f1 = [];
        foreach ($lfMap() as $k => $lbl) { $f1[] = ['type' => 'text', 'caption' => $lbl, 'name' => $k, 'value' => $cfg[$k]]; }
        return ['tabs' => [
            ['key' => 'daloLogs', 'label' => 'daloRADIUS Logging settings', 'fieldsets' => [['title' => 'daloRADIUS Logging settings', 'fields' => $f0]]],
            ['key' => 'otherLogs', 'label' => 'Other logging settings', 'fieldsets' => [['title' => 'Other logging settings', 'fields' => $f1]]],
        ]];
    },
]);
