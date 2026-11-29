<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/include/menu/sidebar.php') !== false) {
    header('Location: ../../index.php');
    exit;
}

require_once dirname(__DIR__, 3) . '/common/includes/sidebar_helpers.php';

$basename = basename($_SERVER['PHP_SELF'], '.php');
$cat = explode('-', $basename)[0] ?? '';
$allowed = ['home', 'pref', 'acct', 'bill', 'graphs', 'help'];
if (!in_array($cat, $allowed, true)) {
    exit;
}

$menu = null;
switch ($cat) {
    case 'acct':
        global $startdate, $enddate;
        $menu = ['title' => 'Accounting', 'sections' => [[
            'title' => 'Users Accounting',
            'descriptors' => [sb_form(t('button', 'DateAccounting'), 'acct-date.php', [
                sb_date('startdate', $startdate ?? date('Y-m-01'), 'StartingDate', false),
                sb_date('enddate', $enddate ?? date('Y-m-t'), 'EndingDate', false),
            ], 'calendar-range')],
        ]]];
        break;

    case 'bill':
        global $invoice_id, $invoice_status_id, $startdate, $enddate, $failureMsg;
        require_once dirname(__DIR__, 2) . '/library/portal_pages_pdo.php';
        $statuses = [''];
        $pdo = null;
        try {
            $pdo = dalo_portal_handle($configValues);
            foreach (dalo_portal_statuses($pdo, $configValues) as $r) { $statuses[(int)$r[0]] = $r[1]; }
        } catch (Throwable $e) {
            $failureMsg = 'Invoice statuses unavailable';
        } finally { $pdo = null; }
        $menu = ['title' => 'User Billing', 'sections' => [[
            'title' => 'Invoice Report',
            'descriptors' => [
                sb_form(t('button', 'GenerateReport'), 'bill-invoice-report.php', [
                    sb_date('startdate', $startdate ?? date('Y-m-01'), 'StartingDate'),
                    sb_date('enddate', $enddate ?? date('Y-m-t'), 'EndingDate'),
                    sb_select('invoice_status', $statuses, isset($invoice_status_id) ? (int)$invoice_status_id : '',
                        ['caption' => 'Invoice Status', 'tooltipText' => t('Tooltip', 'invoiceID'), 'sidebar' => true, 'integer_value' => true]),
                ], 'database-gear'),
                sb_form(t('button', 'ShowInvoice'), 'bill-invoice-show.php', [
                    sb_field('number', 'invoice_id', $invoice_id ?? '', ['min' => '1', 'tooltipText' => t('Tooltip', 'invoiceID'), 'sidebar' => true, 'required' => true]),
                ], 'receipt'),
            ],
        ]]];
        break;

    case 'graphs':
        global $type, $size;
        $tu = sb_select('type', ['daily', 'monthly', 'yearly'], $type ?? '');
        $su = sb_select('size', ['megabytes', 'gigabytes'], $size ?? '');
        $menu = ['title' => 'Charts', 'sections' => [[
            'title' => 'User Charts',
            'descriptors' => [
                sb_form(t('button', 'UserLogins'), 'graphs-overall_logins.php', [$tu], 'graph-up'),
                sb_form(t('button', 'UserDownloads'), 'graphs-overall_download.php', [$tu, $su], 'graph-up'),
                sb_form(t('button', 'UserUploads'), 'graphs-overall_upload.php', [$tu, $su], 'graph-up'),
            ],
        ]]];
        break;

    case 'pref':
        $menu = ['title' => 'User Preferences', 'sections' => [[
            'title' => 'Settings',
            'descriptors' => [
                sb_link(t('button', 'ChangePortalPassword'), 'pref-portal-password-edit.php', 'house-lock-fill'),
                sb_link(t('button', 'ChangeAuthPassword'), 'pref-auth-password-edit.php', 'person-fill-lock'),
                sb_link(t('button', 'EditUserInfo'), 'pref-userinfo-edit.php', 'person-fill-gear'),
            ],
        ]]];
        break;

    case 'home':
    case 'help':
        $menu = ['title' => 'Home', 'sections' => [
            ['title' => 'Quick Navigation', 'descriptors' => [
                sb_link(t('button', 'Preferences'), 'pref-main.php', 'gear-fill'),
                sb_link(t('button', 'Accounting'), 'acct-main.php', 'person-lines-fill'),
                sb_link(t('button', 'Graphs'), 'graphs-main.php', 'bar-chart-line-fill'),
            ]],
            ['title' => 'Support', 'descriptors' => [[
                'type' => 'textarea', 'content' => 'Need help? Contact us!',
                'readmore' => ['href' => 'help-main.php', 'title' => 'Read More', 'label' => 'Read More'],
            ]]],
        ]];
        break;
}

if ($menu !== null) {
    menu_print($menu);
}
