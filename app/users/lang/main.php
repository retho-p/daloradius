<?php
include_once dirname(__DIR__, 2) . '/common/includes/validation.php';
require_once dirname(__DIR__, 2) . '/common/includes/lang.php';
$cookieName = 'daloradius_language';
$raw = isset($_COOKIE[$cookieName]) ? trim((string)$_COOKIE[$cookieName]) : '';
if ($raw !== '' && array_key_exists(strtolower($raw), $users_valid_languages)) {
    $selectedLanguage = $raw;
} else {
    $selectedLanguage = 'en';
    setcookie($cookieName, $selectedLanguage, time() + 31536000);
}
$langCode = dalo_lang_init(__DIR__, $selectedLanguage);
