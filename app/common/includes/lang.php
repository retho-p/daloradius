<?php
/* Shared delta-backed i18n loader for Operators and Users portals. */
if (strpos($_SERVER['PHP_SELF'] ?? '', '/common/includes/lang.php') !== false) {
    http_response_code(404);
    exit;
}

function dalo_lang_init(string $langDir, string $selectedLang): string {
    global $l, $lDefault, $configValues;
    $enFile = $langDir . '/en.php';
    $lDefault = is_file($enFile) ? (require $enFile) : [];
    $l = $lDefault;
    $active = 'en';
    if ($selectedLang !== 'en') {
        $locFile = $langDir . '/' . $selectedLang . '.php';
        if (is_file($locFile)) {
            $delta = require $locFile;
            if (is_array($delta)) {
                foreach ($delta as $k => $v) {
                    if (is_string($v) && $v !== '') {
                        $l[$k] = $v;
                    }
                }
            }
            $active = $selectedLang;
        }
    }
    return str_replace('_', '-', $active);
}

if (!function_exists('t')) {
    function t($a, $b = null, $c = null, $d = null) {
        global $l, $lDefault, $configValues;
        $key = (string)$a;
        if ($b !== null) {
            $key .= '::' . $b;
            if ($c !== null) {
                $key .= '::' . $c;
                if ($d !== null) {
                    $key .= '::' . $d;
                }
            }
        }
        $val = (isset($l[$key]) && $l[$key] !== '') ? $l[$key] : ($lDefault[$key] ?? null);
        if ($val === null) {
            return 'Lang Error!';
        }
        if (strpos($val, '{{') !== false) {
            $val = str_replace(
                ['{{VERSION}}', '{{YEAR}}'],
                [(string)($configValues['DALORADIUS_VERSION'] ?? ''), date('Y')],
                $val
            );
        }
        return $val;
    }
}
