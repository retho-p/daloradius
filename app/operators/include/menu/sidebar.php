<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/include/menu/sidebar.php') !== false) {
    header('Location: ../../index.php');
    exit;
}

require_once dirname(__DIR__, 3) . '/common/includes/sidebar_helpers.php';
include_once dirname(__DIR__, 3) . '/common/includes/validation.php';

$autocomplete = isset($configValues['CONFIG_IFACE_AUTO_COMPLETE']) &&
                strtolower($configValues['CONFIG_IFACE_AUTO_COMPLETE']) === 'yes';

$tree = [
    'home'   => [],
    'mng'    => ['batch', 'hs', 'rad-nas', 'rad-usergroup', 'rad-profiles', 'rad-hunt', 'rad-attributes', 'rad-realms', 'rad-ippool'],
    'rep'    => ['logs', 'stat', 'batch', 'hb'],
    'acct'   => ['plans', 'custom', 'hotspot', 'maintenance'],
    'bill'   => ['plans', 'rates', 'merchant', 'history', 'invoice', 'payments'],
    'gis'    => [],
    'graphs' => [],
    'config' => ['reports', 'maint', 'operators', 'backup', 'mail'],
    'help'   => [],
];

$tmp = explode('-', basename($_SERVER['PHP_SELF'], '.php'));
$cat = $tmp[0] ?? '';
if (count($tmp) > 1 && !array_key_exists($cat, $tree)) {
    exit;
}
if ($cat === 'mng' && ($tmp[1] ?? '') === 'rad' && count($tmp) > 2) {
    $sub = ($tmp[2] === 'proxys') ? 'rad-realms' : 'rad-' . $tmp[2];
} elseif ($cat === 'bill' && ($tmp[1] ?? '') === 'payment' && count($tmp) > 2) {
    $sub = 'payments';
} else {
    $sub = $tmp[1] ?? 'default';
}
if (!in_array($sub, $tree[$cat] ?? [], true)) {
    $sub = 'default';
}

$key = $cat . '/' . $sub;
$grpImgs = ['static/images/icons/groupsAdd.png', 'static/images/icons/groupsList.png', 'static/images/icons/groupsEdit.png', 'static/images/icons/groupsRemove.png'];
$usrImgs = ['static/images/icons/userNew.gif', 'static/images/icons/userList.gif', 'static/images/icons/userEdit.gif', 'static/images/icons/userRemove.gif'];

$menu = null;
switch ($key) {
    case 'home/default':
        $menu = ['title' => t('sidebar', 'Home'), 'sections' => [
            ['title' => t('sidebar', 'Status'), 'descriptors' => [
                sb_link(t('button', 'ServerStatus'), 'rep-stat-server.php', 'pc', 'static/images/icons/reportsStatus.png'),
                sb_link(t('button', 'LastConnectionAttempts'), 'rep-lastconnect.php', 'clock-history', 'static/images/icons/userList.gif'),
            ]],
            ['title' => t('sidebar', 'Logs'), 'descriptors' => [
                sb_link(t('button', 'RadiusLog'), 'rep-logs-radius.php', 'file-earmark-text'),
                sb_link(t('button', 'SystemLog'), 'rep-logs-system.php', 'file-earmark-text'),
            ]],
            ['title' => t('sidebar', 'Support'), 'descriptors' => [sb_support_box($configValues)]],
        ]];
        break;

    case 'help/default':
        $menu = ['title' => t('sidebar', 'Help'), 'sections' => [
            ['title' => t('sidebar', 'Support'), 'descriptors' => [sb_support_box($configValues)]],
        ]];
        break;

    case 'gis/default':
        $menu = ['title' => t('sidebar', 'GIS'), 'sections' => [[
            'title' => t('sidebar', 'GISMapping'),
            'descriptors' => [
                sb_link(t('button', 'ViewMAP'), 'gis-viewmap.php', 'globe-europe-africa'),
                sb_link(t('button', 'EditMAP'), 'gis-editmap.php', 'geo-alt-fill'),
            ],
        ]]];
        break;

    case 'graphs/default':
        global $type, $size, $username, $logged_users_on_date;
        $tu = sb_select('type', ['daily' => t('all', 'Daily'), 'monthly' => t('all', 'Monthly'), 'yearly' => t('all', 'Yearly')], $type ?? '');
        $su = sb_select('size', ['megabytes' => t('all', 'Megabytes'), 'gigabytes' => t('all', 'Gigabytes')], $size ?? '');
        $ui = sb_ajax_user('CONFIG_DB_TBL_RADACCT', $username ?? '', ['required' => true, 'caption' => null]);
        unset($ui['caption']);
        $menu = ['title' => t('sidebar', 'Charts'), 'sections' => [[
            'title' => t('sidebar', 'UserCharts'),
            'descriptors' => [
                sb_form(t('button', 'UserLogins'), 'graphs-overall_logins.php', [$ui, $tu], 'graph-up'),
                sb_form(t('button', 'UserDownloads'), 'graphs-overall_download.php', [$ui, $tu, $su], 'graph-up'),
                sb_form(t('button', 'UserUploads'), 'graphs-overall_upload.php', [$ui, $tu, $su], 'graph-up'),
                sb_form(t('button', 'TotalLogins'), 'graphs-alltime_logins.php', [$tu], 'graph-up'),
                sb_form(t('button', 'TotalTraffic'), 'graphs-alltime_traffic_compare.php', [$tu, $su], 'graph-up'),
                sb_form(t('button', 'LoggedUsers'), 'graphs-logged_users.php', [
                    sb_field('date', 'logged_users_on_date', $logged_users_on_date ?? date('Y-m-d'),
                        ['caption' => t('all', 'Date'), 'tooltipText' => t('Tooltip', 'Date'), 'sidebar' => true]),
                ], 'graph-up'),
            ],
        ]]];
        break;

    case 'acct/default':
        global $username, $startdate, $enddate, $ipaddress, $nasipaddress;
        include_once 'include/management/populate_selectbox.php';
        $d = [];
        if (has_users('CONFIG_DB_TBL_RADACCT')) {
            $u = sb_ajax_user('CONFIG_DB_TBL_RADACCT', $username ?? '', ['required' => true]);
            unset($u['caption']);
            $d[] = sb_form(t('button', 'UserAccounting'), 'acct-username.php', [$u], 'person-fill');
            $d[] = sb_form(t('button', 'DateAccounting'), 'acct-date.php', [$u, sb_date('startdate', $startdate ?? '', 'StartingDate', false), sb_date('enddate', $enddate ?? '', 'EndingDate', false)], 'calendar-range');
        }
        $d[] = sb_form(t('button', 'IPAccounting'), 'acct-ipaddress.php', [
            sb_field('text', 'ipaddress', $ipaddress ?? '', ['caption' => t('all', 'IPAddress'), 'tooltipText' => t('Tooltip', 'IPAddress'), 'sidebar' => true, 'pattern' => trim(LOOSE_IP_REGEX, '/')]),
        ], 'ethernet');
        $d[] = sb_form(t('button', 'NASIPAccounting'), 'acct-nasipaddress.php', [
            sb_field('text', 'nasipaddress', $nasipaddress ?? '', ['caption' => t('all', 'NASIPAddress'), 'tooltipText' => t('all', 'NASIPAddress'), 'sidebar' => true, 'pattern' => trim(LOOSE_IP_REGEX, '/')]),
        ], 'router-fill');
        $d[] = sb_link(t('button', 'AllRecords'), 'acct-all.php', 'table');
        $d[] = sb_link(t('button', 'ActiveRecords'), 'acct-active.php', 'table');
        $menu = ['title' => t('sidebar', 'Accounting'), 'sections' => [['title' => t('sidebar', 'UsersAccounting'), 'descriptors' => $d]]];
        break;

    case 'acct/custom':
        global $startdate, $enddate, $acct_custom_query_options_all, $where_field, $where_operator, $accounting_custom_value,
               $acct_custom_query_options_default, $sqlfields, $orderBy, $orderType;
        $c = array_merge([
            sb_date('startdate', $startdate ?? '', 'StartingDate'),
            sb_date('enddate', $enddate ?? '', 'EndingDate'),
            sb_select('where_field', $acct_custom_query_options_all, $where_field ?? $acct_custom_query_options_all[0], ['caption' => t('button', 'Where')]),
            sb_select('where_operator', ['equals', 'contains'], $where_operator ?? 'equals', ['caption' => t('all', 'Operator')]),
            sb_field('text', 'where_value', $accounting_custom_value ?? '', ['caption' => t('sidebar', 'Filter'), 'tooltipText' => t('Tooltip', 'Filter'), 'sidebar' => true]),
        ], sb_order_fields($acct_custom_query_options_all, $acct_custom_query_options_default, $sqlfields ?? null, $orderBy ?? null, $orderType ?? null, 10, 'desc'));
        $menu = ['title' => t('sidebar', 'Accounting'), 'sections' => [['title' => t('sidebar', 'CustomQuery'), 'descriptors' => [sb_form(t('button', 'ProcessQuery'), 'acct-custom-query.php', $c, 'filter-circle-fill')]]]];
        break;

    case 'acct/hotspot':
        global $hotspot;
        include_once 'include/management/populate_selectbox.php';
        $opts = get_hotspots();
        array_unshift($opts, '');
        $menu = ['title' => t('sidebar', 'Accounting'), 'sections' => [[
            'title' => t('sidebar', 'HotspotsAccounting'),
            'descriptors' => [
                sb_form(t('button', 'HotspotAccounting'), 'acct-hotspot-accounting.php', [
                    sb_select('hotspot[]', $opts, $hotspot ?? '', ['caption' => t('all', 'HotSpots'), 'tooltipText' => sprintf(t('sidebar', 'PleaseSelectOneOrMultiple'), t('all', 'HotSpots')), 'multiple' => true, 'size' => 5, 'show_controls' => true]),
                ], 'router-fill'),
                sb_link(t('button', 'HotspotsComparison'), 'acct-hotspot-compare.php', 'router-fill'),
            ],
        ]]];
        break;

    case 'acct/maintenance':
        $menu = ['title' => t('sidebar', 'Accounting'), 'sections' => [[
            'title' => t('sidebar', 'Maintenance'),
            'descriptors' => [
                sb_link(t('maintenance', 'title'), 'acct-maintenance-cleanup.php', 'tools'),
                sb_link(t('maintenance', 'history'), 'acct-maintenance-delete.php', 'x-circle-fill'),
            ],
        ]]];
        break;

    case 'acct/plans':
        global $username, $startdate, $enddate, $planname;
        include_once 'include/management/populate_selectbox.php';
        $plans = get_plans();
        array_unshift($plans, '');
        $menu = ['title' => t('sidebar', 'Accounting'), 'sections' => [[
            'title' => t('sidebar', 'PlanAccounting'),
            'descriptors' => [sb_form(t('button', 'PlanUsage'), 'acct-plans-usage.php', [
                sb_ajax_user('CONFIG_DB_TBL_RADCHECK', $username ?? '', ['required' => true, 'tooltipText' => t('Tooltip', 'usernameTooltip')]),
                sb_date('startdate', $startdate ?? '', 'StartingDate', false),
                sb_date('enddate', $enddate ?? '', 'EndingDate', false),
                sb_select('planname', $plans, $planname ?? '', ['caption' => t('all', 'PlanName'), 'tooltipText' => t('Tooltip', 'PlanName')]),
            ], 'card-list')],
        ]]];
        break;

    case 'bill/default':
        global $planname, $username;
        include_once 'include/management/populate_selectbox.php';
        $d = [sb_link(t('button', 'NewUser'), 'bill-pos-new.php', 'person-fill-add')];
        $plans = get_plans();
        if (count($plans) > 0) {
            $d[] = sb_form(t('button', 'ListUsers'), 'bill-pos-list.php', [
                sb_select('planname', $plans, $planname ?? '', ['required' => true, 'caption' => t('all', 'PlanName'), 'tooltipText' => t('Tooltip', 'BillingPlanName')]),
            ], 'person-lines-fill');
        }
        if (has_users('CONFIG_DB_TBL_DALOUSERBILLINFO')) {
            $d[] = sb_form(t('button', 'EditUser'), 'bill-pos-edit.php', [sb_ajax_user('CONFIG_DB_TBL_DALOUSERBILLINFO', $username ?? '')], 'pencil-square');
            $d[] = sb_link(t('button', 'RemoveUsers'), 'bill-pos-del.php', 'person-fill-x');
        }
        $menu = ['title' => t('sidebar', 'Billing'), 'sections' => [['title' => t('sidebar', 'PointOfSalesManagement'), 'descriptors' => $d]]];
        break;

    case 'bill/history':
        global $username, $billaction, $sqlfields, $orderBy, $orderType, $valid_billactions, $bill_history_query_options_default, $bill_history_query_options_all;
        $c = array_merge([
            sb_ajax_user('CONFIG_DB_TBL_DALOUSERBILLINFO', $username ?? ''),
            sb_select('billaction', $valid_billactions, $billaction ?? $valid_billactions[0], ['caption' => t('all', 'BillAction')]),
        ], sb_order_fields($bill_history_query_options_all, $bill_history_query_options_default, $sqlfields ?? null, $orderBy ?? null, $orderType ?? null));
        $menu = ['title' => t('sidebar', 'Billing'), 'sections' => [['title' => t('sidebar', 'TrackBillingHistory'), 'descriptors' => [sb_form(t('button', 'ProcessQuery'), 'bill-history-query.php', $c, 'filter-circle-fill')]]]];
        break;

    case 'bill/invoice':
        global $username, $invoice_status_id, $user_id, $invoice_id, $startdate, $enddate;
        include_once 'include/management/populate_selectbox.php';
        $users = [];
        foreach (dalo_selectbox_rows(fn(PDO $pdo, $cfg) => 'SELECT id, username FROM ' . dalo_selectbox_table($pdo, $cfg, 'CONFIG_DB_TBL_DALOUSERINFO') . ' ORDER BY username ASC') as $r) {
            $users[(int)$r[0]] = $r[1];
        }
        $statuses = get_invoice_status_id();
        $statuses[] = '';
        $uField = sb_ajax_user('CONFIG_DB_TBL_DALOUSERINFO', $username ?? '');
        $sField = sb_select('invoice_status_id', $statuses, $invoice_status_id ?? '', ['caption' => t('all', 'InvoiceStatus'), 'tooltipText' => t('Tooltip', 'invoiceID'), 'sidebar' => true, 'integer_value' => true]);
        $menu = ['title' => t('sidebar', 'Billing'), 'sections' => [
            ['title' => t('sidebar', 'InvoiceManagement'), 'descriptors' => [
                sb_form(t('button', 'ListInvoices'), 'bill-invoice-list.php', [$uField, $sField], 'list'),
                sb_form(t('button', 'NewInvoice'), 'bill-invoice-new.php', [
                    sb_select('user_id', $users, $user_id ?? '', ['caption' => t('all', 'Username'), 'tooltipText' => t('Tooltip', 'usernameTooltip'), 'sidebar' => true, 'integer_value' => true]),
                ], 'plus-circle-fill'),
                sb_form(t('button', 'EditInvoice'), 'bill-invoice-edit.php', [
                    sb_field('number', 'invoice_id', $invoice_id ?? '', ['min' => '1', 'tooltipText' => t('Tooltip', 'invoiceID'), 'sidebar' => true]),
                ], 'pencil-square'),
                sb_link(t('button', 'RemoveInvoice'), 'bill-invoice-del.php', 'x-circle-fill'),
            ]],
            ['title' => t('sidebar', 'InvoiceReport'), 'descriptors' => [
                sb_form(t('button', 'GenerateReport'), 'bill-invoice-report.php', [
                    sb_date('startdate', $startdate ?? '', 'StartingDate'), sb_date('enddate', $enddate ?? '', 'EndingDate'), $sField, $uField,
                ], 'database-gear'),
            ]],
        ]];
        break;

    case 'bill/merchant':
        global $billing_paypal_paymentstatus, $startdate, $enddate, $valid_vendorTypes, $billing_paypal_vendor_type,
               $billing_paypal_payeremail, $valid_paymentStatus, $bill_merchant_transactions_options_all,
               $bill_merchant_transactions_options_default, $sqlfields, $orderBy, $orderType;
        $c = array_merge([
            sb_date('startdate', $startdate ?? '', 'StartingDate'),
            sb_date('enddate', $enddate ?? '', 'EndingDate'),
            sb_select('vendor_type', $valid_vendorTypes, $billing_paypal_vendor_type ?? $valid_vendorTypes[0], ['caption' => t('all', 'VendorType')]),
            sb_field('email', 'payer_email', $billing_paypal_payeremail ?? '', ['caption' => t('all', 'PayerEmail')]),
            sb_select('payment_status', $valid_paymentStatus, $billing_paypal_paymentstatus ?? $valid_paymentStatus[0], ['caption' => t('all', 'PaymentStatus')]),
        ], sb_order_fields($bill_merchant_transactions_options_all, $bill_merchant_transactions_options_default, $sqlfields ?? null, $orderBy ?? null, $orderType ?? null, 7, 'asc', $bill_merchant_transactions_options_default[0]));
        $menu = ['title' => t('sidebar', 'Billing'), 'sections' => [['title' => t('sidebar', 'TrackMerchantTransactions'), 'descriptors' => [sb_form(t('button', 'ProcessQuery'), 'bill-merchant-transactions.php', $c, 'filter-circle-fill')]]]];
        break;

    case 'bill/payments':
        global $username, $invoice_id, $payment_id, $paymentname;
        include_once 'include/management/populate_selectbox.php';
        $d1 = [
            sb_link(t('button', 'NewPayment'), 'bill-payments-new.php', 'plus-circle-fill'),
            sb_form(t('button', 'ListPayments'), 'bill-payments-list.php', [
                sb_ajax_user('CONFIG_DB_TBL_DALOUSERBILLINFO', $username ?? ''),
                sb_field('number', 'invoice_id', $invoice_id ?? '', ['min' => '1', 'tooltipText' => t('Tooltip', 'invoiceID'), 'sidebar' => true]),
            ], 'list'),
            sb_form(t('button', 'EditPayment'), 'bill-payments-edit.php', [
                sb_field('number', 'payment_id', $payment_id ?? '', ['min' => '1', 'tooltipText' => t('Tooltip', 'PaymentId'), 'sidebar' => true]),
            ], 'pencil-square'),
            sb_link(t('button', 'RemovePayment'), 'bill-payments-del.php', 'x-circle-fill'),
        ];
        $d2 = sb_crud(get_payment_types(), [
            'icons' => ['plus-circle-fill', 'list', 'pencil-square', 'x-circle-fill'],
            'new' => [t('button', 'NewPayType'), 'bill-payment-types-new.php'],
            'list' => [t('button', 'ListPayTypes'), 'bill-payment-types-list.php'],
            'edit' => [t('button', 'EditPayType'), 'bill-payment-types-edit.php'],
            'del' => [t('button', 'RemovePayType'), 'bill-payment-types-del.php'],
            'field' => fn($o) => sb_select('paymentname', $o, $paymentname ?? '', ['required' => true, 'caption' => t('all', 'PayTypeName'), 'title' => t('Tooltip', 'PayTypeName'), 'sidebar' => true]),
        ]);
        $menu = ['title' => t('sidebar', 'Billing'), 'sections' => [
            ['title' => t('sidebar', 'PaymentsManagement'), 'descriptors' => $d1],
            ['title' => t('sidebar', 'PaymentsTypesManagement'), 'descriptors' => $d2],
        ]];
        break;

    case 'bill/plans':
        global $planName;
        include_once 'include/management/populate_selectbox.php';
        $d = sb_crud(get_plans(), [
            'icons' => ['plus-circle-fill', 'list', 'pencil-square', 'x-circle-fill'],
            'new' => [t('button', 'NewPlan'), 'bill-plans-new.php'],
            'list' => [t('button', 'ListPlans'), 'bill-plans-list.php'],
            'edit' => [t('button', 'EditPlan'), 'bill-plans-edit.php'],
            'del' => [t('button', 'RemovePlan'), 'bill-plans-del.php'],
            'field' => fn($o) => sb_select('planName', $o, $planName ?? '', ['required' => true, 'caption' => t('all', 'PlanName'), 'tooltipText' => t('Tooltip', 'BillingPlanName')]),
        ]);
        $menu = ['title' => t('sidebar', 'Management'), 'sections' => [['title' => t('sidebar', 'PlansManagement'), 'descriptors' => $d]]];
        break;

    case 'bill/rates':
        global $ratename, $username, $startdate, $enddate;
        include_once 'include/management/populate_selectbox.php';
        $rates = get_ratenames();
        $rSel = sb_select('ratename', $rates, $ratename ?? '', ['required' => true, 'caption' => t('all', 'RateName'), 'tooltipText' => t('Tooltip', 'RateName'), 'sidebar' => true]);
        $d1 = [sb_form(t('button', 'DateAccounting'), 'bill-rates-date.php', [
            $rSel, sb_ajax_user('CONFIG_DB_TBL_DALOUSERBILLINFO', $username ?? ''),
            sb_date('startdate', $startdate ?? '', 'StartingDate'), sb_date('enddate', $enddate ?? '', 'EndingDate'),
        ], 'calendar-range')];
        $d2 = sb_crud($rates, [
            'icons' => ['plus-circle-fill', 'list', 'pencil-square', 'x-circle-fill'],
            'new' => [t('button', 'NewRate'), 'bill-rates-new.php'],
            'list' => [t('button', 'ListRates'), 'bill-rates-list.php'],
            'edit' => [t('button', 'EditRate'), 'bill-rates-edit.php'],
            'del' => [t('button', 'RemoveRate'), 'bill-rates-del.php'],
            'field' => $rSel,
        ]);
        $menu = ['title' => t('sidebar', 'Billing'), 'sections' => [
            ['title' => t('sidebar', 'TrackRates'), 'descriptors' => $d1],
            ['title' => t('sidebar', 'RatesManagement'), 'descriptors' => $d2],
        ]];
        break;

    case 'config/default':
        $menu = ['title' => t('sidebar', 'Configuration'), 'sections' => [['title' => t('sidebar', 'GlobalSettings'), 'descriptors' => [
            sb_link(t('button', 'UserSettings'), 'config-user.php', 'person-gear'),
            sb_link(t('button', 'DatabaseSettings'), 'config-db.php', 'database'),
            sb_link(t('button', 'LanguageSettings'), 'config-lang.php', 'translate'),
            sb_link(t('button', 'LoggingSettings'), 'config-logging.php', 'tools'),
            sb_link(t('button', 'InterfaceSettings'), 'config-interface.php', 'tools'),
            sb_link(t('sidebar', 'MessageSettings'), 'config-messages.php', 'chat-text'),
            sb_link(t('sidebar', 'RecurringTasksSettings'), 'config-crontab.php', 'stopwatch'),
        ]]]];
        break;

    case 'config/backup':
        $menu = ['title' => t('sidebar', 'Configuration'), 'sections' => [['title' => t('sidebar', 'BackupSettings'), 'descriptors' => [
            sb_link(t('button', 'ManageBackups'), 'config-backup-managebackups.php', 'list-task', 'static/images/icons/configMaintenance.png'),
            sb_link(t('button', 'CreateBackups'), 'config-backup-createbackups.php', 'tools', 'static/images/icons/configMaintenance.png'),
        ]]]];
        break;

    case 'config/mail':
        $menu = ['title' => t('sidebar', 'Configuration'), 'sections' => [['title' => t('sidebar', 'Mail'), 'descriptors' => [
            sb_link(t('button', 'MailSettings'), 'config-mail-settings.php', 'envelope-at'),
            sb_link(t('sidebar', 'TestEmail'), 'config-mail-testing.php', 'envelope-at'),
        ]]]];
        break;

    case 'config/maint':
        $menu = ['title' => t('sidebar', 'Configuration'), 'sections' => [['title' => t('sidebar', 'GlobalSettings'), 'descriptors' => [
            sb_link(t('button', 'TestUserConnectivity'), 'config-maint-test-user.php', 'person-exclamation', 'static/images/icons/configMaintenance.png'),
            sb_link(t('button', 'DisconnectUser'), 'config-maint-disconnect-user.php', 'person-x', 'static/images/icons/configMaintenance.png'),
        ]]]];
        break;

    case 'config/reports':
        $menu = ['title' => t('sidebar', 'Configuration'), 'sections' => [['title' => t('sidebar', 'ReportingSettings'), 'descriptors' => [
            sb_link(t('button', 'DashboardSettings'), 'config-reports-dashboard.php', 'speedometer2', 'static/images/icons/configMaintenance.png'),
        ]]]];
        break;

    case 'config/operators':
        global $operator_username;
        include_once 'include/management/populate_selectbox.php';
        $d = sb_crud(get_operators(), [
            'icons' => ['person-fill-add', 'person-lines-fill', 'person-fill-gear', 'person-fill-x'],
            'imgs' => $usrImgs,
            'new' => [t('button', 'NewOperator'), 'config-operators-new.php'],
            'extra_top' => [sb_link(t('sidebar', 'TwoFactorAuthentication'), 'config-operator-2fa.php', 'shield-lock', 'static/images/icons/userEdit.gif')],
            'list' => [t('button', 'ListOperators'), 'config-operators-list.php'],
            'edit' => [t('button', 'EditOperator'), 'config-operators-edit.php'],
            'del' => [t('button', 'RemoveOperator'), 'config-operators-del.php'],
            'field' => fn($o) => ['name' => 'operator_username', 'type' => 'text', 'value' => $operator_username ?? '', 'required' => true,
                                  'datalist' => $autocomplete ? $o : [], 'tooltipText' => t('Tooltip', 'OperatorName'), 'caption' => t('all', 'Operator')],
        ]);
        $menu = ['title' => t('sidebar', 'Configuration'), 'sections' => [['title' => t('sidebar', 'OperatorsManagement'), 'descriptors' => $d]]];
        break;

    case 'mng/default':
        global $username;
        include_once 'include/management/populate_selectbox.php';
        $d1 = [
            sb_link(t('button', 'NewUser'), 'mng-new.php', 'person-fill-add', 'static/images/icons/userNew.gif'),
            sb_link(t('button', 'NewUserQuick'), 'mng-new-quick.php', 'person-fill-add', 'static/images/icons/userNew.gif'),
        ];
        if (has_users('CONFIG_DB_TBL_RADCHECK')) {
            $u = sb_ajax_user('CONFIG_DB_TBL_RADCHECK', $username ?? '', ['required' => true, 'tooltipText' => t('Tooltip', 'usernameTooltip')]);
            $d1[] = sb_link(t('button', 'ListUsers'), 'mng-list-all.php', 'person-lines-fill', 'static/images/icons/userList.gif');
            $d1[] = sb_form(t('button', 'EditUser'), 'mng-edit.php', [$u], 'person-fill-gear', 'static/images/icons/userEdit.gif');
            $d1[] = sb_form(t('button', 'SearchUsers'), 'mng-search.php', [$u], 'search', 'static/images/icons/userSearch.gif');
            $d1[] = sb_link(t('button', 'RemoveUsers'), 'mng-del.php', 'person-fill-x', 'static/images/icons/userRemove.gif');
        }
        $menu = ['title' => t('sidebar', 'Management'), 'sections' => [
            ['title' => t('sidebar', 'UsersManagement'), 'descriptors' => $d1],
            ['title' => t('sidebar', 'ExtendedCapabilities'), 'descriptors' => [sb_link(t('button', 'ImportUsers'), 'mng-import-users.php', 'upload', 'static/images/icons/userNew.gif')]],
        ]];
        break;

    case 'mng/batch':
        $menu = ['title' => t('sidebar', 'Management'), 'sections' => [['title' => t('sidebar', 'BatchManagement'), 'descriptors' => [
            sb_link(t('button', 'BatchAddUsers'), 'mng-batch-add.php', 'person-fill-add', 'static/images/icons/userNew.gif'),
            sb_link(t('button', 'ListBatches'), 'mng-batch-list.php', 'person-lines-fill', 'static/images/icons/userList.gif'),
            sb_link(t('button', 'RemoveBatch'), 'mng-batch-del.php', 'person-fill-x', 'static/images/icons/userRemove.gif'),
        ]]]];
        break;

    case 'mng/hs':
        global $name;
        include_once 'include/management/populate_selectbox.php';
        $d = sb_crud(get_hotspots(), [
            'imgs' => $usrImgs,
            'new' => [t('button', 'NewHotspot'), 'mng-hs-new.php'],
            'list' => [t('button', 'ListHotspots'), 'mng-hs-list.php'],
            'edit' => [t('button', 'EditHotspot'), 'mng-hs-edit.php'],
            'del' => [t('button', 'RemoveHotspot'), 'mng-hs-del.php'],
            'field' => fn($o) => sb_field('text', 'name', $name ?? '', ['required' => true, 'datalist' => ['type' => 'traditional', 'options' => $autocomplete ? $o : []], 'tooltipText' => t('Tooltip', 'HotspotName'), 'caption' => t('all', 'HotSpot'), 'sidebar' => true]),
        ]);
        $menu = ['title' => t('sidebar', 'Management'), 'sections' => [['title' => t('sidebar', 'HotspotsManagement'), 'descriptors' => $d]]];
        break;

    case 'mng/rad-hunt':
        global $item;
        include_once 'include/management/populate_selectbox.php';
        $d = sb_crud(get_huntgroups(), [
            'imgs' => $grpImgs, 'unshift' => true,
            'new' => [t('button', 'NewHG'), 'mng-rad-hunt-new.php'],
            'list' => [t('button', 'ListHG'), 'mng-rad-hunt-list.php'],
            'edit' => [t('button', 'EditHG'), 'mng-rad-hunt-edit.php'],
            'del' => [t('button', 'RemoveHG'), 'mng-rad-hunt-del.php'],
            'field' => fn($o) => sb_select('item', $o, $item ?? '', ['required' => true, 'caption' => t('sidebar', 'Huntgroup'), 'tooltipText' => sprintf(t('sidebar', 'PleaseSelectA'), t('sidebar', 'Huntgroup'))]),
        ]);
        $menu = ['title' => t('sidebar', 'Management'), 'sections' => [['title' => t('sidebar', 'HuntgroupsManagement'), 'descriptors' => $d]]];
        break;

    case 'mng/rad-ippool':
        global $item;
        include_once 'include/management/populate_selectbox.php';
        $d = sb_crud(get_ippools(), [
            'imgs' => $grpImgs, 'unshift' => true,
            'new' => [t('button', 'NewIPPool'), 'mng-rad-ippool-new.php'],
            'list' => [t('button', 'ListIPPools'), 'mng-rad-ippool-list.php'],
            'edit' => [t('button', 'EditIPPool'), 'mng-rad-ippool-edit.php'],
            'del' => [t('button', 'RemoveIPPool'), 'mng-rad-ippool-del.php'],
            'field' => fn($o) => sb_select('item', $o, $item ?? '', ['required' => true, 'caption' => sprintf('%s - %s', t('all', 'PoolName'), t('all', 'IPAddress')), 'tooltipText' => sprintf('Please select a %s - %s pair', t('all', 'PoolName'), t('all', 'IPAddress'))]),
        ]);
        $menu = ['title' => t('sidebar', 'Management'), 'sections' => [['title' => t('sidebar', 'IPPoolsManagement'), 'descriptors' => $d]]];
        break;

    case 'mng/rad-nas':
        global $nasname;
        include_once 'include/management/populate_selectbox.php';
        $d = sb_crud(get_nas_names(), [
            'new' => [t('button', 'NewNAS'), 'mng-rad-nas-new.php'],
            'list' => [t('button', 'ListNAS'), 'mng-rad-nas-list.php'],
            'edit' => [t('button', 'EditNAS'), 'mng-rad-nas-edit.php'],
            'del' => [t('button', 'RemoveNAS'), 'mng-rad-nas-del.php'],
            'field' => fn($o) => sb_field('text', 'nasname', $nasname ?? '', ['required' => true, 'datalist' => ['type' => 'traditional', 'options' => $autocomplete ? $o : []], 'tooltipText' => sprintf(t('sidebar', 'PleaseInsertAValid'), t('all', 'NasIPHost')), 'caption' => t('all', 'NasIPHost'), 'sidebar' => true]),
        ]);
        $menu = ['title' => t('sidebar', 'Management'), 'sections' => [['title' => t('sidebar', 'NASManagement'), 'descriptors' => $d]]];
        break;

    case 'mng/rad-profiles':
        global $profile_name;
        include_once 'include/management/populate_selectbox.php';
        $d = sb_crud(get_groups(), [
            'imgs' => $grpImgs, 'unshift' => true,
            'new' => [t('button', 'NewProfile'), 'mng-rad-profiles-new.php'],
            'list' => [t('button', 'ListProfiles'), 'mng-rad-profiles-list.php'],
            'edit' => [t('button', 'EditProfile'), 'mng-rad-profiles-edit.php'],
            'extra_mid' => [sb_link(t('button', 'DuplicateProfile'), 'mng-rad-profiles-duplicate.php', 'gear', 'static/images/icons/groupsEdit.png')],
            'del' => [t('button', 'RemoveProfile'), 'mng-rad-profiles-del.php'],
            'field' => fn($o) => sb_select('profile_name', $o, $profile_name ?? '', ['caption' => t('all', 'Profile'), 'tooltipText' => sprintf(t('sidebar', 'PleaseSelectA'), t('all', 'Profile'))]),
        ]);
        $menu = ['title' => t('sidebar', 'Management'), 'sections' => [['title' => t('sidebar', 'ProfilesManagement'), 'descriptors' => $d]]];
        break;

    case 'mng/rad-realms':
        global $realmname, $item;
        include_once 'include/management/populate_selectbox.php';
        $d1 = sb_crud(get_realms(), [
            'imgs' => $grpImgs, 'unshift' => true,
            'new' => [t('button', 'NewRealm'), 'mng-rad-realms-new.php'],
            'list' => [t('button', 'ListRealms'), 'mng-rad-realms-list.php'],
            'edit' => [t('button', 'EditRealm'), 'mng-rad-realms-edit.php'],
            'del' => [t('button', 'RemoveRealm'), 'mng-rad-realms-del.php'],
            'field' => fn($o) => sb_select('realmname', $o, $realmname ?? '', ['required' => true, 'caption' => t('all', 'Realm'), 'tooltipText' => sprintf(t('sidebar', 'PleaseSelectA'), t('all', 'Realm'))]),
        ]);
        $d2 = sb_crud(get_proxies(), [
            'imgs' => $grpImgs, 'unshift' => true,
            'new' => [t('button', 'NewProxy'), 'mng-rad-proxys-new.php'],
            'list' => [t('button', 'ListProxys'), 'mng-rad-proxys-list.php'],
            'edit' => [t('button', 'EditProxy'), 'mng-rad-proxys-edit.php'],
            'del' => [t('button', 'RemoveProxy'), 'mng-rad-proxys-del.php'],
            'field' => fn($o) => sb_select('item', $o, $item ?? '', ['required' => true, 'caption' => t('all', 'Proxy'), 'tooltipText' => sprintf(t('sidebar', 'PleaseSelectA'), t('all', 'Proxy'))]),
        ]);
        $menu = ['title' => t('sidebar', 'Management'), 'sections' => [
            ['title' => t('sidebar', 'RealmsManagement'), 'descriptors' => $d1],
            ['title' => t('sidebar', 'ProxiesManagement'), 'descriptors' => $d2],
        ]];
        break;

    case 'mng/rad-attributes':
        global $vendor, $attribute;
        include_once 'include/management/populate_selectbox.php';
        $vendors = get_vendors();
        $attrs = get_attributes();
        $d1 = [sb_link(t('button', 'NewVendorAttribute'), 'mng-rad-attributes-new.php', 'plus-circle-fill', 'static/images/icons/groupsAdd.png')];
        if (count($vendors) > 0 && count($attrs) > 0) {
            array_unshift($vendors, '');
            $vField = sb_select('vendor', $vendors, $vendor ?? '', ['required' => true, 'caption' => t('all', 'VendorName'), 'tooltipText' => t('Tooltip', 'VendorName'), 'sidebar' => true]);
            $id1 = 'id_' . rand();
            $aField = ['id' => $id1, 'name' => 'attribute', 'type' => 'text', 'value' => $attribute ?? '', 'required' => true,
                       'datalist' => ['type' => 'traditional', 'options' => $attrs], 'tooltipText' => t('Tooltip', 'AttributeName'), 'sidebar' => true];
            $aShared = ['id' => 'random', 'name' => 'attribute', 'type' => 'text', 'value' => $attribute ?? '', 'required' => true,
                        'datalist' => ['type' => 'shared', 'id' => $id1], 'tooltipText' => t('Tooltip', 'AttributeName'), 'sidebar' => true];
            $d1[] = sb_form(t('button', 'ListAttributesforVendor'), 'mng-rad-attributes-list.php', [$vField], 'list-ul', 'static/images/icons/groupsList.png');
            $d1[] = sb_form(t('button', 'EditVendorAttribute'), 'mng-rad-attributes-edit.php', [$vField, $aField], 'pencil-square', 'static/images/icons/groupsEdit.png');
            $d1[] = sb_form(t('button', 'SearchVendorAttribute'), 'mng-rad-attributes-search.php', [$aShared], 'search');
            $d1[] = sb_link(t('button', 'RemoveVendorAttribute'), 'mng-rad-attributes-del.php', 'x-circle-fill', 'static/images/icons/groupsRemove.png');
        }
        $menu = ['title' => t('sidebar', 'Management'), 'sections' => [
            ['title' => t('sidebar', 'AttributesManagement'), 'descriptors' => $d1],
            ['title' => t('sidebar', 'ExtendedCapabilities'), 'descriptors' => [sb_link(t('button', 'ImportVendorDictionary'), 'mng-rad-attributes-import.php', 'upload', 'static/images/icons/groupsAdd.png')]],
        ]];
        break;

    case 'mng/rad-usergroup':
        global $username, $current_groupname;
        include_once 'include/management/populate_selectbox.php';
        $uOpts = get_users_that_have_groups();
        $gOpts = get_groups_that_have_users();
        $d1 = [sb_link(t('button', 'NewUserGroup'), 'mng-rad-usergroup-new.php', 'person-fill-add', 'static/images/icons/userNew.gif')];
        if (count($uOpts) > 0) {
            $id0 = 'id_' . rand();
            $uField = ['id' => $id0, 'name' => 'username', 'type' => 'text', 'value' => $username ?? '', 'required' => true,
                       'datalist' => ['type' => 'traditional', 'options' => $autocomplete ? $uOpts : []], 'tooltipText' => t('Tooltip', 'Username'), 'caption' => t('all', 'Username'), 'sidebar' => true];
            $uShared = array_merge($uField, ['id' => 'random', 'datalist' => ['type' => 'shared', 'id' => $id0]]);
            $gField = sb_field('text', 'current_group', $current_groupname ?? '', ['required' => true, 'datalist' => ['type' => 'traditional', 'options' => $autocomplete ? $gOpts : []], 'tooltipText' => t('Tooltip', 'GroupName'), 'caption' => t('all', 'Groupname'), 'sidebar' => true]);
            $d1[] = sb_link(t('button', 'ListUserGroup'), 'mng-rad-usergroup-list.php', 'person-lines-fill', 'static/images/icons/userList.gif');
            $d1[] = sb_form(t('button', 'ListUsersGroup'), 'mng-rad-usergroup-list-user.php', [$uField], 'person-lines-fill', 'static/images/icons/userList.gif');
            $d1[] = sb_form(t('button', 'EditUserGroup'), 'mng-rad-usergroup-edit.php', [$uShared, $gField], 'pencil-square', 'static/images/icons/userList.gif');
            $d1[] = sb_link(t('button', 'RemoveUserGroup'), 'mng-rad-usergroup-del.php', 'person-fill-x', 'static/images/icons/userRemove.gif');
        }
        $menu = ['title' => t('sidebar', 'Management'), 'sections' => [['title' => t('sidebar', 'UserGroupManagement'), 'descriptors' => $d1]]];
        break;

    case 'rep/batch':
        global $batch_name;
        include_once 'include/management/populate_selectbox.php';
        $menu = ['title' => t('sidebar', 'BatchUsers'), 'sections' => [['title' => t('sidebar', 'List'), 'descriptors' => [
            sb_link(t('button', 'BatchHistory'), 'rep-batch-list.php', 'clock-history'),
            sb_form(t('button', 'BatchDetails'), 'rep-batch-details.php', [
                sb_field('text', 'batch_name', $batch_name ?? '', ['required' => true, 'datalist' => ['type' => 'traditional', 'options' => $autocomplete ? get_batch_names() : []], 'tooltipText' => t('Tooltip', 'BatchName'), 'caption' => t('all', 'BatchName'), 'sidebar' => true]),
            ], 'info-circle'),
        ]]]];
        break;

    case 'rep/default':
        global $username, $startdate, $enddate, $radiusReply, $valid_radiusReplys, $orderBy;
        include_once 'include/management/populate_selectbox.php';
        $online = get_online_users();
        $dates = [sb_date('startdate', $startdate ?? '', 'StartingDate', false), sb_date('enddate', $enddate ?? '', 'EndingDate', false)];
        $orderOpts = ['Time' => t('all', 'TotalTime'), 'Download' => t('all', 'Download'), 'Upload' => t('all', 'Upload')];
        $d1 = [];
        if (count($online) > 0) {
            $d1[] = sb_form(t('button', 'OnlineUsers'), 'rep-online.php', [
                sb_field('text', 'username', $username ?? '', ['datalist' => ['type' => 'traditional', 'options' => $autocomplete ? $online : []], 'tooltipText' => t('Tooltip', 'Username'), 'caption' => t('all', 'Username'), 'sidebar' => true]),
            ], 'person-lines-fill');
        }
        $uAjax = sb_ajax_user('CONFIG_DB_TBL_RADACCT', $username ?? '');
        $d1[] = sb_form(t('button', 'LastConnectionAttempts'), 'rep-lastconnect.php', array_merge([
            $uAjax,
            sb_select('radiusReply', $valid_radiusReplys, $radiusReply ?? $valid_radiusReplys[0], ['caption' => t('all', 'RADIUSReply'), 'tooltipText' => t('sidebar', 'FilterRADIUSReply')]),
        ], $dates), 'person-lines-fill');
        $d1[] = sb_form(t('button', 'NewUsers'), 'rep-newusers.php', $dates, 'person-lines-fill');
        $d1[] = sb_form(t('button', 'TopUser'), 'rep-topusers.php', array_merge([$uAjax], $dates, [
            sb_select('orderBy', $orderOpts, $orderBy ?? array_key_first($orderOpts), ['caption' => t('button', 'OrderBy'), 'tooltipText' => sprintf(t('sidebar', 'OrderResultsBy'), implode(' or ', array_values($orderOpts)))]),
        ]), 'person-lines-fill');
        $menu = ['title' => t('sidebar', 'Reports'), 'sections' => [
            ['title' => t('sidebar', 'UserReports'), 'descriptors' => $d1],
            ['title' => t('sidebar', 'OtherReports'), 'descriptors' => [sb_link(t('button', 'History'), 'rep-history.php', 'clock-history')]],
        ]];
        break;

    case 'rep/hb':
        $menu = ['title' => t('sidebar', 'Heartbeat'), 'sections' => [['title' => t('button', 'Dashboard'), 'descriptors' => [
            sb_link(t('button', 'Dashboard'), 'rep-hb-dashboard.php', 'speedometer2'),
        ]]]];
        break;

    case 'rep/logs':
        global $count, $filter;
        $cSel = sb_select('count', ['20' => '20 Lines', '50' => '50 Lines', '100' => '100 Lines', '500' => '500 Lines', '1000' => '1000 Lines'], $count ?? '',
            ['integer_value' => true, 'caption' => t('sidebar', 'LinesCount'), 'tooltipText' => t('sidebar', 'ShowOnlySelectedLines')]);
        $txtF = sb_field('text', 'filter', $filter ?? '', ['caption' => t('sidebar', 'Filter'), 'tooltipText' => t('Tooltip', 'Filter'), 'sidebar' => true]);
        $menu = ['title' => t('sidebar', 'Logs'), 'sections' => [['title' => t('sidebar', 'LogFiles'), 'descriptors' => [
            sb_form(t('button', 'daloRADIUSLog'), 'rep-logs-daloradius.php', [
                sb_select('filter', ['', 'QUERY' => 'Query Only', 'NOTICE' => 'Notice Only', 'INSERT' => 'SQL INSERT Only', 'SELECT' => 'SQL SELECT Only'], $filter ?? '', ['caption' => t('sidebar', 'Filter')]),
                $cSel,
            ]),
            sb_form(t('button', 'RadiusLog'), 'rep-logs-radius.php', [
                sb_select('filter', ['', 'Auth' => 'Auth Only', 'Info' => 'Info Only', 'Error' => 'Error Only'], $filter ?? '', ['caption' => t('sidebar', 'Filter')]),
                $cSel,
            ]),
            sb_form(t('button', 'SystemLog'), 'rep-logs-system.php', [$txtF, $cSel]),
            sb_form(t('button', 'BootLog'), 'rep-logs-boot.php', [$txtF, $cSel]),
        ]]]];
        break;

    case 'rep/stat':
        $menu = ['title' => t('sidebar', 'Status'), 'sections' => [
            ['title' => t('sidebar', 'Status'), 'descriptors' => [sb_link(t('button', 'ServerStatus'), 'rep-stat-server.php', 'pc')]],
            ['title' => t('sidebar', 'ExtendedPeripherals'), 'descriptors' => [
                sb_link(t('sidebar', 'CRONStatus'), 'config-crontab.php', 'calendar-date'),
                sb_link(t('sidebar', 'UPSStatus'), 'rep-stat-ups.php', 'battery-charging'),
                sb_link(t('sidebar', 'RAIDStatus'), 'rep-stat-raid.php', 'hdd-stack-fill'),
            ]],
        ]];
        break;
}

if ($menu !== null) {
    menu_print($menu);
}
