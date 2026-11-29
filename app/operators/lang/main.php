<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/lang/main.php') !== false) {
    header('Location: ../index.php');
    exit;
}
include_once dirname(__DIR__, 2) . '/common/includes/config_read.php';
require_once dirname(__DIR__, 2) . '/common/includes/lang.php';
$langCode = dalo_lang_init(__DIR__, (string)($configValues['CONFIG_LANG'] ?? 'en'));
