<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/common/includes/pages_common.php') !== false) {
    http_response_code(404);
    exit;
}

if (!defined('GENERATED_PASSWORD_EXPORT_LIFETIME_SECONDS')) {
    define('GENERATED_PASSWORD_EXPORT_LIFETIME_SECONDS', 300);
}

if (!function_exists('createPassword')) {
    function createPassword($length, $chars = '') {
        if ($length <= 0) { return ''; }
        if (!$chars) { $chars = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789'; }
        $max = strlen($chars) - 1;
        $pass = '';
        for ($i = 0; $i < $length; $i++) {
            $pass .= $chars[random_int(0, $max)];
        }
        return $pass;
    }

    function cleanupGeneratedPasswordExports($now = null) {
        if (!isset($_SESSION['generated_password_exports']) || !is_array($_SESSION['generated_password_exports'])) {
            return;
        }
        $now = $now === null ? time() : intval($now);
        foreach ($_SESSION['generated_password_exports'] as $token => $export) {
            if (!is_array($export) || !isset($export['created_at']) ||
                intval($export['created_at']) <= ($now - GENERATED_PASSWORD_EXPORT_LIFETIME_SECONDS)) {
                unset($_SESSION['generated_password_exports'][$token]);
            }
        }
    }

    function toxbyte($size) {
        if (!is_numeric($size) || $size <= 0) { return '0 B'; }
        foreach (['TB' => 1099511627776, 'GB' => 1073741824, 'MB' => 1048576, 'KB' => 1024] as $label => $mag) {
            if ($size >= $mag) {
                return round($size / $mag, 2) . ' ' . $label;
            }
        }
        return "$size B";
    }

    function time2str($time, $abbreviate = false) {
        if (!is_numeric($time) || $time < 0) { return '(n/a)'; }
        $time = floor($time);
        if ($time == 0) { return '0 seconds'; }
        $labels = $abbreviate
            ? ['d' => 'd', 'h' => 'h', 'm' => 'm', 's' => 's']
            : ['d' => ' days', 'h' => ' hours', 'm' => ' minutes', 's' => ' seconds'];
        $parts = [];
        foreach (['d' => 86400, 'h' => 3600, 'm' => 60, 's' => 1] as $k => $div) {
            $n = $div > 1 ? floor($time / $div) : $time;
            if ($n > 0) {
                $parts[] = sprintf('%d%s', $n, $labels[$k]);
                $time %= $div;
            }
        }
        return implode(', ', $parts);
    }

    function getNextBillingDate($schedule, $period, $billDates = null) {
        $next = $billDates === null ? '0000-00-00' : $billDates['nextBillDate'];
        if ($schedule === 'Anniversary') {
            $offsets = [
                'Daily' => '+1 day', 'Weekly' => '+1 week', 'Monthly' => '+1 month',
                'Quarterly' => '+3 month', 'Semi-Yearly' => '+6 month', 'Yearly' => '+1 year',
            ];
            return isset($offsets[$period]) ? date('Y-m-d', strtotime($offsets[$period])) : $next;
        }
        $y = (int)date('Y');
        $m = (int)date('n');
        switch ($period) {
            case 'Daily':       return date('Y-m-d');
            case 'Weekly':      return date('Y-m-d', mktime(0, 0, 0, $m, (int)date('d') - (int)date('w') + 6, $y));
            case 'Monthly':     return date('Y-m-d', mktime(0, 0, 0, $m, (int)date('t'), $y));
            case 'Quarterly':   $em = (int)(ceil($m / 3) * 3); return date('Y-m-d', mktime(0, 0, 0, $em, (int)date('t', mktime(0, 0, 0, $em, 1, $y)), $y));
            case 'Semi-Yearly': $em = $m <= 6 ? 6 : 12; return date('Y-m-d', mktime(0, 0, 0, $em, (int)date('t', mktime(0, 0, 0, $em, 1, $y)), $y));
            case 'Yearly':      return date('Y-m-d', mktime(0, 0, 0, 12, 31, $y));
            default:            return $next;
        }
    }

    function printTableHead($cols, $orderBy = '', $orderType = 'asc', $partial_query_string = '') {
        $param_cols = array_filter($cols, fn($k) => !is_int($k), ARRAY_FILTER_USE_KEY);
        if (empty($orderBy) || !array_key_exists($orderBy, $param_cols)) {
            $orderBy = array_key_first($param_cols);
        }
        $orderType = in_array($orderType, ['desc', 'asc'], true) ? $orderType : 'asc';
        $pqs = str_replace('%', '%%', $partial_query_string);
        $en = '<a title="%s" class="novisit" href="%s">%s</a>';
        $dis = '<a title="%s" role="link" aria-disabled="true" style="opacity:0.25">%s</a>';
        $icons = ['asc' => '<i class="bi bi-sort-alpha-up ms-1 text-dark"></i>', 'desc' => '<i class="bi bi-sort-alpha-down ms-1 text-dark"></i>'];

        foreach ($cols as $param => $caption) {
            if (is_int($param)) {
                echo '<th>' . ($caption === 'selected' ? '<abbr title="selected">sel.</abbr>' : $caption) . '</th>';
                continue;
            }
            $plain = strip_tags($caption);
            $links = '';
            foreach (['asc' => 'ascending', 'desc' => 'descending'] as $dir => $word) {
                $title = sprintf('order by %s, sort %s', $plain, $word);
                if ($orderBy == $param && $orderType === $dir) {
                    $links .= sprintf($dis, $title, $icons[$dir]);
                } else {
                    $href = htmlspecialchars(sprintf('?orderBy=%s&orderType=%s' . $pqs, $param, $dir), ENT_QUOTES, 'UTF-8', false);
                    $links .= sprintf($en, $title, $href, $icons[$dir]);
                }
            }
            echo '<th>' . $caption . $links . '</th>';
        }
    }
}
