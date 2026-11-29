<?php
/* Declarative handlers for operator report, search, accounting, and billing query pages. */
if (strpos($_SERVER['PHP_SELF'] ?? '', '/library/report_pages.php') !== false) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/page_engine.php';

function _dalo_validate_report_get(array $extraKeys = ['batch_name', 'radiusReply'], string $err = 'Invalid operator report filters'): void {
    unset($_SESSION['reportExport'], $_SESSION['reportTable'], $_SESSION['reportQuery'], $_SESSION['reportType']);
    try {
        dalo_accounting_validate_request($_GET);
        foreach ($extraKeys as $k) { if (isset($_GET[$k])) { dalo_accounting_scalar($_GET, $k); } }
    } catch (Throwable $e) {
        http_response_code(400);
        exit($err);
    }
    if (isset($_REQUEST['page']) && !is_string($_REQUEST['page'])) { $_REQUEST['page'] = '1'; }
}

function _dalo_chart_canvas(string $src, string $alt): void {
    printf('<div class="my-3 text-center" style="height:384px"><canvas data-chart-source="%s" aria-label="%s" role="img"></canvas></div>', $src, $alt);
}

function dalo_user_listing_page(string $source): void {
    $isSearch = ($source === 'mng-search');
    dalo_render_list_page([
        'intro' => $isSearch ? 'mngsearch.php' : 'mnglistall.php',
        'help' => $isSearch ? '' : 'mnglistall',
        'extra_js' => ['static/js/request.js', 'static/js/readonly_info.js', 'static/js/pages_common.js'],
        'cols' => function (): array {
            global $configValues;
            $c = ['id' => t('all', 'ID'), 'fullname' => t('all', 'Name'), 'username' => t('all', 'Username')];
            if (strtolower($configValues['CONFIG_IFACE_PASSWORD_HIDDEN']) != 'yes') { $c['auth'] = t('all', 'Password'); }
            $c['framedipaddress'] = t('all', 'FramedIPAddress');
            $c['lastlogin'] = t('all', 'LastLoginTime');
            $c[] = t('title', 'Groups');
            return $c;
        },
        'prepare' => function () use ($source, $isSearch): array {
            global $configValues, $logQuery;
            require_once __DIR__ . '/operator_reports_pdo.php';
            _dalo_validate_report_get();
            $u = $isSearch ? dalo_accounting_scalar($_GET, 'username') : '';
            $uEnc = dalo_esc($u);
            $logQuery = $isSearch ? 'performed query for ' . ($u !== '' ? "user(s) related to $u " : 'all users ') . 'on page: ' : 'performed query for listing of records on page: ';
            $filters = $isSearch ? ['username' => $u] : [];
            $_SESSION['reportType'] = 'usernameListGeneric';
            $_SESSION['reportExport'] = ['source' => $source, 'type' => 'usernameListGeneric', 'filters' => $filters];
            $ctx = ['pdo' => null, 'filters' => $filters, 'hide' => strtolower($configValues['CONFIG_IFACE_PASSWORD_HIDDEN']) == 'yes', 'pqs' => $u !== '' ? '&username=' . urlencode($u) : ''];
            if ($isSearch) {
                $ctx['title_suffix'] = $uEnc !== '' ? " :: $uEnc" : '';
                $ctx['raw_help'] = ($uEnc !== '' ? "user(s) related to <em>$uEnc</em>" : 'all users') . ' are shown';
                $ctx['globals'] = ['search_username' => $uEnc];
            }
            return $ctx;
        },
        'before_table' => function (): void { echo '<div id="returnMessages"></div>'; },
        'count' => function (array &$ctx) use ($source): int {
            global $configValues;
            $ctx['pdo'] = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
            return dalo_operator_user_count($ctx['pdo'], $source, $ctx['filters'], $configValues);
        },
        'rows' => function (array $ctx, string $by, string $dir, int $off, int $lim) use ($source): array {
            global $configValues;
            return dalo_operator_user_rows($ctx['pdo'], $source, $ctx['filters'], $configValues, $by, $dir, $off, $lim);
        },
        'on_error' => fn(Throwable $e) => dalo_accounting_failure($e),
        'checkbox_name' => 'username[]', 'del_action' => 'mng-del.php', 'clear_export_on_empty' => true,
        'additional_controls' => function (): array {
            global $configValues;
            $c = [
                ['onclick' => "javascript:removeCheckbox('listall','mng-del.php')", 'label' => 'Delete', 'class' => 'btn-danger'],
                ['onclick' => "disableCheckbox('listall','library/ajax/user_actions.php')", 'label' => 'Disable', 'class' => 'btn-primary'],
                ['onclick' => "enableCheckbox('listall','library/ajax/user_actions.php')", 'label' => 'Enable', 'class' => 'btn-secondary'],
            ];
            if (strtolower($configValues['CONFIG_MAIL_ENABLED']) === 'yes') {
                $c[] = ['onclick' => "mailCheckbox('listall','library/ajax/user_actions.php')", 'label' => 'Send Mail', 'class' => 'btn-primary'];
            }
            return $c;
        },
        'prologue_end' => fn() => isset($GLOBALS['failureMsg']) ? [] : [get_csv_export_control()],
        'custom_tbody' => function (array $rows, array $ctx): void {
            global $configValues;
            $recs = []; $names = [];
            foreach ($rows as $r) {
                $u = (string)$r['username'];
                if (isset($recs[$u])) { continue; }
                $type = ($r['attribute'] == 'Auth-Type' && $r['auth'] == 'Accept') ? ((preg_match(MACADDR_REGEX, $u) || preg_match(IP_REGEX, $u)) ? 'MAC' : 'PIN') : 'USER';
                $recs[$u] = ['auth' => $r['auth'], 'fullname' => $r['fullname'], 'enabled' => true, 'groups' => [], 'type' => $type, 'id' => (int)$r['id'], 'ip' => $r['framedipaddress'], 'last' => $r['lastlogin']];
                $names[] = $u;
            }
            if ($names) {
                try {
                    foreach (dalo_operator_groups($ctx['pdo'], $names, $configValues) as $g) {
                        if (!isset($recs[$g['username']])) { continue; }
                        if ($g['groupname'] === 'daloRADIUS-Disabled-Users') { $recs[$g['username']]['enabled'] = false; }
                        else { $recs[$g['username']]['groups'][] = dalo_esc($g['groupname']); }
                    }
                } catch (Throwable $e) { dalo_accounting_failure($e); $recs = []; }
            }
            $i = 0;
            foreach ($recs as $rawU => $d) {
                $uEnc = dalo_esc($rawU);
                $img = sprintf('<i class="bi bi-%s-circle-fill text-%s me-1" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="%s"></i>',
                    $d['enabled'] ? 'check' : 'dash', $d['enabled'] ? 'success' : 'danger', $d['enabled'] ? 'enabled' : 'disabled');
                $ico = match ($d['type']) { 'PIN' => '123', 'MAC' => 'ethernet', default => 'person-fill' };
                $badge = sprintf('<i class="bi bi-%s me-1" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="%s"></i>', $ico, strtolower($d['type']));
                $aid = 'divContainerUserInfo_' . $i++;
                $t1 = get_tooltip_list_str(['subject' => sprintf('%s%s<span class="badge bg-primary ms-1">%s</span>', $img, $badge, $uEnc),
                    'onclick' => "daloInfo.user('$aid','username=" . urlencode($rawU) . "')", 'ajax_id' => $aid,
                    'actions' => [['href' => 'mng-edit.php?username=' . urlencode($rawU), 'label' => t('Tooltip', 'UserEdit')],
                                  ['href' => 'acct-username.php?username=' . urlencode($rawU), 'label' => t('all', 'Accounting')]]]);
                $ip = !empty($d['ip']) ? dalo_esc($d['ip']) : '(n/a)';
                $t2 = preg_match(LOOSE_IP_REGEX, $ip) === 1
                    ? get_tooltip_list_str(['subject' => $ip, 'actions' => [['href' => 'acct-ipaddress.php?ipaddress=' . urlencode($ip), 'label' => t('button', 'IPAccounting')]]]) : $ip;
                $tr = [get_checkbox_str(['name' => 'username[]', 'value' => $uEnc, 'label' => $d['id']]), dalo_esc($d['fullname']), $t1];
                if (!$ctx['hide']) { $tr[] = $d['type'] === 'USER' ? dalo_esc($d['auth']) : '(n/a)'; }
                $tr[] = $t2; $tr[] = !empty($d['last']) ? dalo_esc($d['last']) : '(n/a)'; $tr[] = implode('<br>', $d['groups']);
                print_table_row($tr);
            }
        },
    ]);
}

function dalo_rep_online_page(): void {
    dalo_render_list_page([
        'intro' => 'reponline.php', 'help' => 'reponline',
        'extra_js' => ['static/js/chart.umd.min.js', 'static/js/daloradius-charts.js', 'static/js/request.js', 'static/js/readonly_info.js'],
        'cols' => fn() => ['selected', 'username' => t('all', 'Username'), t('all', 'Name'), 'framedipaddress' => t('all', 'Framed IP Address'), 'calledstationid' => t('all', 'Calling Station ID'), 'nasshortname' => t('all', 'Nas'), 'hotspot' => t('all', 'HotSpot'), 'acctstarttime' => t('all', 'StartTime'), 'acctsessiontime' => t('all', 'TotalTime'), t('all', 'TotalTraffic')],
        'tabs_always' => true,
        'tabs' => fn() => [
            ['stats', t('all', 'Statistics'), null],
            ['online-users', 'Online/offline users', fn() => _dalo_chart_canvas('library/graphs/online_users.php', t('button', 'OnlineUsers'))],
            ['online-nas', 'Online NAS', fn() => _dalo_chart_canvas('library/graphs/online_nas.php', 'Online NAS')],
        ],
        'prepare' => function (): array {
            global $logQuery;
            require_once __DIR__ . '/operator_reports_pdo.php';
            _dalo_validate_report_get();
            $u = dalo_accounting_scalar($_GET, 'username');
            $logQuery = 'performed query for ' . ($u !== '' ? "username(s) starting with [$u] " : 'all usernames ') . 'on page: ';
            $_SESSION['reportType'] = 'reportsOnlineUsers';
            $_SESSION['reportExport'] = ['source' => 'rep-online', 'type' => 'reportsOnlineUsers', 'filters' => ['username' => $u]];
            return ['u' => $u, 'pqs' => $u !== '' ? '&username=' . urlencode($u) : '', 'globals' => ['username' => $u]];
        },
        'count' => function (array &$ctx): int {
            global $configValues;
            $ctx['pdo'] = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
            [$ctx['sql'], $ctx['bind']] = dalo_operator_query('rep-online', ['username' => $ctx['u']], $configValues);
            return dalo_accounting_count($ctx['pdo'], $ctx['sql'], $ctx['bind'], $configValues);
        },
        'rows' => fn(array $ctx, string $by, string $dir, int $off, int $lim) => dalo_operator_rows($ctx['pdo'], $ctx['sql'], $ctx['bind'], 'rep-online', $by, $dir, $off, $lim, false),
        'on_error' => fn(Throwable $e) => dalo_accounting_failure($e),
        'checkbox_name' => 'clearSessionsUsers[]', 'del_action' => 'mng-del.php', 'clear_export_on_empty' => true,
        'additional_controls' => fn() => [['onclick' => "removeCheckbox('listall','mng-del.php')", 'label' => t('button', 'ClearSessions'), 'class' => 'btn-danger']],
        'prologue_end' => fn() => isset($GLOBALS['failureMsg']) ? [] : [get_csv_export_control()],
        'escape_all' => true,
        'render_row' => function (array $r, array $ctx, int $i, array $raw): array {
            [$u, $ip, $csi, $st, $dur, $nasIp, , , $up, $dn, $hs, $nasShort, $nasId, $fn, $ln] = $r;
            $tot = (is_numeric($up) ? $up : 0) + (is_numeric($dn) ? $dn : 0);
            $traf = $tot > 0 ? get_tooltip_list_str(['subject' => toxbyte($tot), 'content' => t('all', 'Upload') . ': ' . toxbyte($up) . '<br>' . t('all', 'Download') . ': ' . toxbyte($dn)]) : t('all', 'NotDefined');
            $aid = 'divContainerUserInfo_' . $i;
            $rawU = (string)($raw[0] ?? '');
            $ca = sprintf('Acct-Session-Id=%s,Framed-IP-Address=%s', (string)($raw[7] ?? ''), (string)($raw[1] ?? ''));
            $t2 = get_tooltip_list_str(['subject' => $u, 'onclick' => "daloInfo.user('$aid','username=" . urlencode($rawU) . "')", 'ajax_id' => $aid, 'actions' => [
                ['href' => 'rep-online.php?username=' . urlencode($rawU), 'label' => 'Filter this user'],
                ['href' => 'mng-edit.php?username=' . urlencode($rawU), 'label' => t('Tooltip', 'UserEdit')],
                ['href' => sprintf('config-maint-disconnect-user.php?username=%s&nas_id=nas-%d&customAttributes=%s', urlencode($rawU), (int)$nasId, urlencode($ca)), 'label' => t('all', 'Disconnect')],
            ]]);
            return [get_checkbox_str(['name' => 'clearSessionsUsers[]', 'value' => "$u||$st"]), $t2, trim($fn) . trim($ln) !== '' ? "$fn<br>$ln" : t('all', 'NotDefined'), $ip, $csi, get_nas_tooltip_str($nasShort, $nasIp), $hs !== '' ? $hs : t('all', 'NotDefined'), $st, time2str($dur), $traf];
        },
    ]);
}

function dalo_rep_lastconnect_page(): void {
    dalo_render_list_page([
        'intro' => 'replastconnect.php', 'help' => 'replastconnect', 'defaultOrderType' => 'desc', 'clear_export_on_empty' => true,
        'cols' => function (): array {
            global $configValues, $valid_radiusReplys;
            $v1 = (($configValues['FREERADIUS_VERSION'] ?? '') == '1');
            $rr = (isset($_GET['radiusReply']) && is_string($_GET['radiusReply']) && in_array(trim($_GET['radiusReply']), $valid_radiusReplys)) ? trim($_GET['radiusReply']) : $valid_radiusReplys[0];
            $c = [$v1 ? 'user' : 'username' => t('all', 'Username'), 'fullname' => t('all', 'Name')];
            if (strtolower($configValues['CONFIG_IFACE_PASSWORD_HIDDEN']) != 'yes') { $c['pass'] = t('all', 'Password'); }
            if ($rr === 'Any') { $c['reply'] = t('all', 'RADIUSReply'); } else { $c[] = t('all', 'RADIUSReply'); }
            $c[$v1 ? 'date' : 'authdate'] = t('all', 'StartTime');
            return $c;
        },
        'prepare' => function (string $by): array {
            global $configValues, $valid_radiusReplys;
            require_once __DIR__ . '/operator_reports_pdo.php';
            _dalo_validate_report_get();
            $def = date_range_default('last_7_days');
            $sd = dalo_accounting_date($_GET, 'startdate', $def['start']);
            $ed = dalo_accounting_date($_GET, 'enddate', $def['end']);
            $rr = (isset($_GET['radiusReply']) && is_string($_GET['radiusReply']) && in_array(trim($_GET['radiusReply']), $valid_radiusReplys)) ? trim($_GET['radiusReply']) : $valid_radiusReplys[0];
            $u = dalo_accounting_scalar($_GET, 'username');
            $f = ['username' => $u, 'startdate' => $sd, 'enddate' => $ed, 'radiusReply' => $rr];
            $_SESSION['reportType'] = 'reportsLastConnectionAttempts';
            $_SESSION['reportExport'] = ['source' => 'rep-lastconnect', 'type' => 'reportsLastConnectionAttempts', 'filters' => $f];
            $p = array_filter([$sd ? "startdate=$sd" : '', $ed ? "enddate=$ed" : '', $u !== '' ? 'username=' . urlencode($u) : '', $rr ? "radiusReply=$rr" : '']);
            $dCol = (($configValues['FREERADIUS_VERSION'] ?? '') == '1') ? 'date' : 'authdate';
            return ['f' => $f, 'hide' => strtolower($configValues['CONFIG_IFACE_PASSWORD_HIDDEN']) == 'yes', 'pqs' => $p ? '&' . implode('&', $p) : '',
                    'orderBy' => isset($_GET['orderBy']) ? $by : $dCol, 'globals' => ['startdate' => $sd, 'enddate' => $ed, 'username' => $u, 'radiusReply' => $rr]];
        },
        'count' => function (array &$ctx): int {
            global $configValues;
            $ctx['pdo'] = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
            [$ctx['sql'], $ctx['bind']] = dalo_operator_query('rep-lastconnect', $ctx['f'], $configValues);
            return dalo_accounting_count($ctx['pdo'], $ctx['sql'], $ctx['bind'], $configValues);
        },
        'rows' => fn(array $ctx, string $by, string $dir, int $off, int $lim) => dalo_operator_rows($ctx['pdo'], $ctx['sql'], $ctx['bind'], 'rep-lastconnect', $by, $dir, $off, $lim, false),
        'on_error' => fn(Throwable $e) => dalo_accounting_failure($e),
        'prologue_end' => fn() => isset($GLOBALS['failureMsg']) ? [] : [get_csv_export_control()],
        'render_row' => function (array $row, array $ctx): array {
            [$fn, $u, $pw, $rep, $dt] = array_map(fn($v) => dalo_esc(trim((string)($v ?? ''))), $row);
            $rej = ($rep === 'Access-Reject');
            $badge = sprintf('<span class="badge %s"><i class="bi bi-%s me-1"></i>%s</span>', $rej ? 'text-bg-danger' : 'text-bg-success', $rej ? 'x-circle-fill' : 'check-circle-fill', $rep);
            $tr = [$u, $fn !== '' ? $fn : t('all', 'NotAvailable')];
            if (!$ctx['hide']) { $tr[] = $pw; }
            $tr[] = $badge; $tr[] = $dt !== '' ? date('Y-m-d H:i:s', strtotime($dt)) : t('all', 'NotAvailable');
            return $tr;
        },
    ]);
}

function dalo_rep_topusers_page(): void {
    dalo_render_list_page([
        'intro' => 'reptopusers.php', 'help' => 'reptopusers', 'clear_export_on_empty' => true,
        'cols' => fn() => ['username' => t('all', 'Username'), 'framedipaddress' => t('all', 'IPAddress'), 'nasshortname' => t('all', 'Nas'), 'acctstarttime' => t('all', 'StartTime'), 'acctstoptime' => t('all', 'StopTime'), 'Time' => t('all', 'TotalTime'), 'Upload' => t('all', 'Upload'), 'Download' => t('all', 'Download'), 'acctterminatecause' => t('all', 'Termination')],
        'prepare' => function (string $by): array {
            global $logQuery;
            require_once __DIR__ . '/operator_reports_pdo.php';
            _dalo_validate_report_get();
            $def = date_range_default('last_30_days');
            $sd = dalo_accounting_date($_GET, 'startdate', $def['start']);
            $ed = dalo_accounting_date($_GET, 'enddate', $def['end']);
            $u = dalo_accounting_scalar($_GET, 'username');
            $f = ['username' => $u, 'startdate' => $sd, 'enddate' => $ed];
            $logQuery = "performed query for [order by: $by] on page: ";
            $_SESSION['reportType'] = 'TopUsers';
            $_SESSION['reportExport'] = ['source' => 'rep-topusers', 'type' => 'TopUsers', 'filters' => $f];
            return ['f' => $f, 'help_suffix' => " $by", 'globals' => ['startdate' => $sd, 'enddate' => $ed, 'username' => $u]];
        },
        'count' => function (array &$ctx): int {
            global $configValues;
            $ctx['pdo'] = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
            [$ctx['sql'], $ctx['bind']] = dalo_operator_query('rep-topusers', $ctx['f'], $configValues);
            return dalo_accounting_count($ctx['pdo'], $ctx['sql'], $ctx['bind'], $configValues);
        },
        'rows' => fn(array $ctx, string $by, string $dir, int $off, int $lim) => dalo_operator_rows($ctx['pdo'], $ctx['sql'], $ctx['bind'], 'rep-topusers', $by, $dir, $off, $lim, false),
        'on_error' => fn(Throwable $e) => dalo_accounting_failure($e),
        'prologue_end' => fn() => isset($GLOBALS['failureMsg']) ? [] : [get_csv_export_control()],
        'escape_all' => true,
        'render_row' => fn(array $r) => [$r[0], $r[1], get_nas_tooltip_str($r[2], $r[9]), $r[3], $r[4], time2str($r[5]), toxbyte($r[6]), toxbyte($r[7]), $r[8]],
    ]);
}

function dalo_rep_newusers_page(): void {
    dalo_render_list_page([
        'intro' => 'repnewusers.php', 'help' => 'repnewusers', 'defaultOrderType' => 'desc', 'clear_export_on_empty' => true,
        'extra_js' => ['static/js/chart.umd.min.js', 'static/js/daloradius-charts.js'],
        'cols' => fn() => ['month' => t('all', 'Month'), 'users' => t('all', 'Users')],
        'tabs' => fn(array $ctx) => [
            ['stats', t('all', 'Statistics'), null],
            ['graphs', t('menu', 'Graphs'), fn() => _dalo_chart_canvas(sprintf('library/graphs/new_users.php?startdate=%s&enddate=%s', $ctx['sd'], $ctx['ed']), 'monthly number of new users')],
        ],
        'prepare' => function (): array {
            global $logQuery;
            require_once __DIR__ . '/operator_reports_pdo.php';
            _dalo_validate_report_get();
            $def = date_range_default('year_to_date');
            $sd = dalo_accounting_date($_GET, 'startdate', $def['start']);
            $ed = dalo_accounting_date($_GET, 'enddate', $def['end']);
            $logQuery = 'performed query for new user(s)' . ($sd ? " from $sd" : '') . ($ed ? " to $ed" : '') . 'on page: ';
            $p = array_filter([$sd ? "startdate=$sd" : '', $ed ? "enddate=$ed" : '']);
            return ['sd' => $sd, 'ed' => $ed, 'pqs' => $p ? '&' . implode('&', $p) : '', 'globals' => ['startdate' => $sd, 'enddate' => $ed]];
        },
        'count' => function (array &$ctx): int {
            global $configValues;
            $ctx['pdo'] = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
            [$ctx['sql'], $ctx['bind']] = dalo_operator_query('rep-newusers', ['startdate' => $ctx['sd'], 'enddate' => $ctx['ed']], $configValues);
            return dalo_accounting_count($ctx['pdo'], $ctx['sql'], $ctx['bind'], $configValues);
        },
        'rows' => fn(array $ctx, string $by, string $dir, int $off, int $lim) => dalo_operator_rows($ctx['pdo'], $ctx['sql'], $ctx['bind'], 'rep-newusers', $by, $dir, $off, $lim, false),
        'on_error' => fn(Throwable $e) => dalo_accounting_failure($e),
        'escape_all' => true,
        'render_row' => fn(array $r) => [$r[0], $r[1]],
    ]);
}

function dalo_rep_history_page(): void {
    dalo_render_list_page([
        'intro' => 'rephistory.php', 'help' => 'rephistory', 'defaultOrderBy' => 'creationdate', 'defaultOrderType' => 'desc', 'clear_export_on_empty' => true,
        'cols' => fn() => ['section' => t('all', 'Section'), 'item' => t('all', 'Item'), 'creationdate' => t('all', 'CreationDate'), 'creationby' => t('all', 'CreationBy'), 'updatedate' => t('all', 'UpdateDate'), 'updateby' => t('all', 'UpdateBy')],
        'prepare' => function (): array {
            require_once __DIR__ . '/operator_reports_pdo.php';
            _dalo_validate_report_get();
            unset($_SESSION['reportParams']);
            return [];
        },
        'count' => function (array &$ctx): int {
            global $configValues;
            $ctx['pdo'] = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
            [$ctx['sql'], $ctx['bind']] = dalo_operator_query('rep-history', [], $configValues);
            return dalo_accounting_count($ctx['pdo'], $ctx['sql'], $ctx['bind'], $configValues);
        },
        'rows' => fn(array $ctx, string $by, string $dir, int $off, int $lim) => dalo_operator_rows($ctx['pdo'], $ctx['sql'], $ctx['bind'], 'rep-history', $by, $dir, $off, $lim, false),
        'on_error' => fn(Throwable $e) => dalo_accounting_failure($e),
        'render_row' => fn(array $r) => array_map(fn($v) => !empty($v) ? dalo_esc($v) : '(n/a)', $r),
    ]);
}

function dalo_rep_hb_dashboard_page(): void {
    dalo_render_list_page([
        'intro' => 'rephbdashboard.php', 'help' => 'rephbdashboard', 'clear_export_on_empty' => true,
        'cols' => fn() => ['id' => t('all', 'HotSpot'), t('all', 'Firmware'), t('all', 'WanIface'), t('all', 'LanIface'), t('all', 'WifiIface'), t('all', 'Uptime'), t('all', 'CPU'), t('all', 'Memfree'), t('all', 'BandwidthUp'), t('all', 'BandwidthDown'), t('all', 'CheckinTime')],
        'prepare' => function (): array {
            require_once __DIR__ . '/operator_reports_pdo.php';
            _dalo_validate_report_get();
            return [];
        },
        'count' => function (array &$ctx): int {
            global $configValues;
            $ctx['pdo'] = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
            [$ctx['sql'], $ctx['bind']] = dalo_operator_query('rep-hb-dashboard', [], $configValues);
            return dalo_accounting_count($ctx['pdo'], $ctx['sql'], $ctx['bind'], $configValues);
        },
        'rows' => fn(array $ctx, string $by, string $dir, int $off, int $lim) => dalo_operator_rows($ctx['pdo'], $ctx['sql'], $ctx['bind'], 'rep-hb-dashboard', $by, $dir, $off, $lim, true),
        'on_error' => fn(Throwable $e) => dalo_accounting_failure($e),
        'escape_all' => true,
        'render_row' => function (array $r, array $ctx, int $i, array $raw): array {
            global $configValues;
            $kv = fn(string $k, string $v) => sprintf('<strong>%s</strong>: %s', t('all', $k), $v);
            $t0 = get_tooltip_list_str(['subject' => $r['hotspotname'], 'content' => $kv('NASMAC', $r['mac']), 'actions' => [['href' => 'mng-hs-edit.php?name=' . urlencode((string)($raw['hotspotname'] ?? '')), 'label' => t('Tooltip', 'HotspotEdit')]]]);
            $t1 = get_tooltip_list_str(['subject' => $kv('WanIP', $r['wan_ip']), 'content' => $kv('WanIface', $r['wan_iface']) . $kv('WanMAC', $r['wan_mac']) . $kv('WanIP', $r['wan_ip']) . $kv('WanGateway', $r['wan_gateway'])]);
            $t2 = get_tooltip_list_str(['subject' => $kv('LanIP', $r['lan_ip']), 'content' => $kv('LanIface', $r['lan_iface']) . $kv('LanMAC', $r['lan_mac']) . $kv('LanIP', $r['lan_ip'])]);
            $t3 = get_tooltip_list_str(['subject' => $kv('WifiSSID', $r['wifi_ssid']) . $kv('WifiKey', $r['wifi_key']), 'content' => $kv('WifiIface', $r['wifi_iface']) . $kv('WifiMAC', $r['wifi_mac']) . $kv('WifiIP', $r['wifi_ip']) . $kv('WifiSSID', $r['wifi_ssid']) . $kv('WifiKey', $r['wifi_key']) . $kv('WifiChannel', $r['wifi_channel'])]);
            $delta = time() - strtotime($r['time']);
            $col = $delta >= $configValues['CONFIG_DASHBOARD_DALO_DELAYHARD'] * 60 ? 'red' : ($delta >= $configValues['CONFIG_DASHBOARD_DALO_DELAYSOFT'] * 60 ? 'orange' : 'green');
            return [$t0, $r['firmware'] . '<br/>' . $r['firmware_revision'], $t1, $t2, $t3, time2str($r['uptime']), $r['cpu'], $r['memfree'], toxbyte($r['wan_bup']), toxbyte($r['wan_bdown']), "<span style=\"color: {$col}\">{$r['time']}</span>"];
        },
    ]);
}

function dalo_rep_batch_details_page(): void {
    dalo_render_list_page([
        'intro' => 'repbatchdetails.php', 'help' => 'repbatchdetails',
        'extra_js' => ['static/js/request.js', 'static/js/readonly_info.js'],
        'cols' => fn() => ['selected', 'username' => t('all', 'Username'), 'status' => 'Accounted', 'acctstarttime' => 'First accounted on'],
        'form_name' => 'form_' . rand(), 'checkbox_name' => 'username[]', 'del_action' => 'mng-del.php',
        'additional_controls' => fn(string $fn) => [
            ['onclick' => "removeCheckbox('$fn','mng-del.php')", 'label' => 'Delete', 'class' => 'btn-danger'],
            ['onclick' => "disableCheckbox('$fn','library/ajax/user_actions.php')", 'label' => 'Disable', 'class' => 'btn-primary'],
            ['onclick' => "enableCheckbox('$fn','library/ajax/user_actions.php')", 'label' => 'Enable', 'class' => 'btn-secondary'],
        ],
        'prologue_end' => fn() => isset($GLOBALS['failureMsg']) ? [] : [get_csv_export_control('', 'Active Users CSV Export')],
        'prepare' => function (string $by, string $dir): array {
            global $configValues, $logQuery, $failureMsg;
            require_once __DIR__ . '/operator_reports_pdo.php';
            _dalo_validate_report_get();
            $bn = dalo_accounting_scalar($_GET, 'batch_name');
            $u = dalo_accounting_scalar($_GET, 'username');
            $logQuery = "performed query for batch [$bn] on page: ";
            $bid = 0; $pdo = null; $summary = [];
            try {
                $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                if ($bn !== '') {
                    $tbl = dalo_export_table($configValues, 'CONFIG_DB_TBL_DALOBATCHHISTORY');
                    $bid = (int)dalo_accounting_execute($pdo, "SELECT id FROM $tbl WHERE batch_name=:b LIMIT 1", [':b' => $bn])->fetchColumn();
                }
                if ($bid > 0) {
                    $_SESSION['reportParams']['batch_id'] = $bid;
                    $_SESSION['reportType'] = 'reportsBatchActiveUsers';
                    $_SESSION['reportExport'] = ['source' => 'rep-batch-details', 'type' => 'reportsBatchActiveUsers', 'filters' => ['batch_id' => $bid, 'username' => $u]];
                    [$sSql, $sBind] = dalo_operator_query('batch-summary', ['batch_name' => $bn], $configValues);
                    $summary = dalo_accounting_execute($pdo, $sSql, $sBind)->fetchAll(PDO::FETCH_NUM);
                }
            } catch (Throwable $e) { dalo_accounting_failure($e); }
            if ($bid <= 0 && !isset($failureMsg)) { $failureMsg = 'Batch name not valid'; }
            $p = ['batch_name=' . urlencode($bn)];
            if ($u !== '') { $p[] = 'username=' . urlencode($u); }
            return ['pdo' => $pdo, 'bn' => $bn, 'u' => $u, 'bid' => $bid, 'summary' => $summary, 'by' => $by, 'dir' => $dir,
                    'pqs' => '&' . implode('&', $p), 'skip' => $bid <= 0, 'globals' => ['batch_name' => $bn, 'username' => $u]];
        },
        'before_table' => function (array $ctx): void {
            global $failureMsg;
            echo '<div id="returnMessages"></div>';
            if ($ctx['bid'] <= 0) { return; }
            $nUrl = 'include/common/notifications.php?type=batch-details&batch_name=' . urlencode($ctx['bn']);
            $ctrl = [
                ['onclick' => "window.open('{$nUrl}&action=preview')", 'label' => 'Preview PDF', 'class' => 'btn-light'],
                ['onclick' => "window.open('{$nUrl}&action=download')", 'label' => 'Download PDF', 'class' => 'btn-light'],
                ['onclick' => "location.href='{$nUrl}&action=email'", 'label' => 'Email PDF to Business/Hotspot', 'class' => 'btn-light'],
            ];
            if (!isset($failureMsg)) { $ctrl[] = get_csv_export_control('reportType=reportsBatchTotalUsers'); }
            print_table_prologue(['end' => $ctrl]);
            print_table_top();
            foreach ([t('all', 'BatchName'), t('all', 'HotSpot'), t('all', 'BatchStatus'), t('all', 'TotalUsers'), t('all', 'ActiveUsers'), t('all', 'PlanName'), t('all', 'PlanCost'), t('all', 'BatchCost'), t('all', 'CreationDate'), t('all', 'CreationBy')] as $h) { printf('<th>%s</th>', $h); }
            print_table_middle();
            foreach ($ctx['summary'] as $row) {
                $r = array_map('dalo_esc', $row);
                $tt = get_tooltip_list_str(['subject' => $r[1], 'content' => sprintf('<strong>%s</strong>:<br>%s', t('all', 'batchDescription'), $r[2] !== '' ? $r[2] : '(n/a)')]);
                print_table_row([$tt, $r[9] !== '' ? $r[9] : '(n/d)', $r[3], (int)$r[4], (int)$r[5], $r[6] !== '' ? $r[6] : '(n/d)', (int)$r[7], (int)$r[5] * (int)$r[7], $r[10], $r[11]]);
            }
            print_table_bottom();
            echo '<h4>Users in this batch</h4>';
            open_form(['method' => 'GET', 'name' => 'form_' . rand()]);
            foreach ([['type' => 'hidden', 'name' => 'orderBy', 'value' => $ctx['by']], ['type' => 'hidden', 'name' => 'orderType', 'value' => $ctx['dir']], ['type' => 'hidden', 'name' => 'batch_name', 'value' => $ctx['bn']], ['type' => 'text', 'name' => 'username', 'value' => $ctx['u'], 'caption' => t('button', 'SearchUsers')], ['type' => 'submit', 'value' => t('button', 'SearchUsers'), 'icon' => 'search', 'name' => 'button_' . rand()]] as $f) { print_form_component($f); }
            close_form();
        },
        'count' => function (array &$ctx): int {
            global $configValues;
            [$ctx['sql'], $ctx['bind']] = dalo_operator_query('rep-batch-details', ['batch_id' => $ctx['bid'], 'username' => $ctx['u']], $configValues);
            return dalo_accounting_count($ctx['pdo'], $ctx['sql'], $ctx['bind'], $configValues);
        },
        'rows' => function (array &$ctx, string $by, string $dir, int $off, int $lim): array {
            global $configValues;
            $rows = dalo_operator_rows($ctx['pdo'], $ctx['sql'], $ctx['bind'], 'rep-batch-details', $by, $dir, $off, $lim);
            $ctx['gmap'] = [];
            foreach (dalo_operator_groups($ctx['pdo'], array_column($rows, 0), $configValues) as $m) { $ctx['gmap'][$m['username']][] = $m['groupname']; }
            return $rows;
        },
        'on_error' => fn(Throwable $e) => dalo_accounting_failure($e),
        'emptyMsg' => 'No active users in this batch', 'escape_all' => true,
        'render_row' => function (array $r, array $ctx, int $i, array $raw): array {
            $rawU = (string)($raw[0] ?? '');
            $act = ($r[1] !== '0');
            $dis = in_array('daloRADIUS-Disabled-Users', $ctx['gmap'][$rawU] ?? []);
            $img = sprintf('<i class="bi bi-%s-circle-fill text-%s me-1" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="%s"></i>', $dis ? 'dash' : 'check', $dis ? 'danger' : 'success', $dis ? 'disabled' : 'enabled');
            $aid = 'divContainerUserInfo_' . $i;
            $acts = [['href' => 'mng-edit.php?username=' . urlencode($rawU), 'label' => t('Tooltip', 'UserEdit')]];
            if ($act) { $acts[] = ['href' => 'acct-username.php?username=' . urlencode($rawU), 'label' => t('all', 'Accounting')]; }
            $tt = get_tooltip_list_str(['subject' => $img . $r[0], 'onclick' => "daloInfo.user('$aid','username=" . urlencode($rawU) . "')", 'ajax_id' => $aid, 'actions' => $acts]);
            return [get_checkbox_str(['name' => 'username[]', 'value' => $r[0]]), $tt, sprintf('<span class="badge bg-%s ms-1">%s</span>', $act ? 'success' : 'danger', $act ? 'yes' : 'no'), $r[2] !== '' ? $r[2] : '(n/a)'];
        },
        'after_table' => function (array $ctx): void {
            global $failureMsg;
            if (!empty($ctx['summary']) && ($failureMsg ?? '') === 'No active users in this batch') { return; }
            if (isset($failureMsg) || $ctx['bid'] <= 0) { unset($_SESSION['reportExport'], $_SESSION['reportTable'], $_SESSION['reportQuery'], $_SESSION['reportType']); }
        },
    ]);
}

function dalo_acct_active_page(): void {
    dalo_render_list_page([
        'intro' => 'acctactive.php', 'help' => 'acctactive', 'defaultOrderType' => 'desc', 'clear_export_on_empty' => true,
        'extra_js' => ['static/js/request.js', 'static/js/readonly_info.js'],
        'cols' => fn() => ['username' => t('all', 'Username'), 'attribute' => t('all', 'Attribute'), 'maxtimeexpiration' => t('all', 'MaxTimeExpiration'), 'usedtime' => t('all', 'UsedTime'), t('all', 'Status'), t('all', 'Usage')],
        'prepare' => function (): array {
            global $logQuery;
            require_once __DIR__ . '/accounting_pages_pdo.php';
            _dalo_validate_report_get([], 'Invalid accounting filters');
            $u = dalo_accounting_scalar($_GET, 'username');
            $sd = dalo_accounting_date($_GET, 'startdate', ''); $ed = dalo_accounting_date($_GET, 'enddate', '');
            $logQuery = "performed query for user [$u] and start date [$sd] and end date [$ed] on page: ";
            return ['now' => new DateTime('today'), 'globals' => ['username' => $u, 'startdate' => $sd, 'enddate' => $ed]];
        },
        'count' => function (array &$ctx): int {
            global $configValues;
            $ctx['pdo'] = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
            [$ctx['sql'], $ctx['bind']] = dalo_accounting_query('acct-active', [], $configValues);
            return dalo_accounting_count($ctx['pdo'], $ctx['sql'], $ctx['bind'], $configValues);
        },
        'rows' => fn(array $ctx, string $by, string $dir, int $off, int $lim) => dalo_accounting_rows($ctx['pdo'], $ctx['sql'], $ctx['bind'], 'acct-active', $by, $dir, $off, $lim),
        'on_error' => fn(Throwable $e) => dalo_accounting_failure($e),
        'escape_all' => true,
        'render_row' => function (array $r, array $ctx, int $i, array $raw): array {
            [$u, $attr, $max, $used] = $r; $st = $usg = '';
            if ($attr === 'Expiration') {
                $ts = strtotime($max);
                $d = (int)((new DateTime())->setTimestamp($ts === false ? 0 : $ts)->diff($ctx['now'])->format('%r%a'));
                $st = $d > 0 ? '<span class="badge text-bg-danger">Expired</span>' : '<span class="badge text-bg-success">Active</span>';
                $usg = sprintf('<span class="badge text-bg-secondary">%s day(s)</span> %s expiration', abs($d), $d > 0 ? 'since' : 'until');
            } elseif ($attr === 'Max-All-Session') {
                $left = time2str(abs($max - $used), true);
                $over = ($used >= $max);
                $st = $over ? '<span class="badge text-bg-danger">Ended</span>' : '<span class="badge text-bg-success">Active</span>';
                $usg = sprintf('credit %s: <span class="badge text-bg-secondary">%s</span>', $over ? 'overdue' : 'left', $left);
            }
            $aid = 'divContainerUserInfo_' . $i; $rawU = (string)($raw[0] ?? '');
            $tt = get_tooltip_list_str(['subject' => $u, 'onclick' => "daloInfo.user('$aid','username=" . urlencode($rawU) . "')", 'ajax_id' => $aid, 'actions' => [['href' => 'mng-edit.php?username=' . urlencode($rawU), 'label' => t('Tooltip', 'UserEdit')]]]);
            return [$tt, $attr, $max, time2str($used, true), $st, $usg];
        },
    ]);
}

function dalo_acct_hotspot_compare_page(): void {
    dalo_render_list_page([
        'intro' => 'accthotspotcompare.php', 'help' => 'accthotspotcompare', 'defaultOrderType' => 'desc', 'no_prologue' => true, 'clear_export_on_empty' => true,
        'extra_js' => ['static/js/chart.umd.min.js', 'static/js/daloradius-charts.js'],
        'cols' => fn() => ['hotspot' => t('all', 'HotSpot'), 'uniqueusers' => t('all', 'UniqueUsers'), 'totalhits' => t('all', 'TotalHits'), 'avgsessiontime' => t('all', 'AverageTime'), 'totaltime' => t('all', 'TotalTime'), 'sumInputOctets' => 'Total Uploads', 'sumOutputOctets' => 'Total Downloads'],
        'tabs' => fn() => [
            ['AccountInfo', 'Account Info', null],
            ['UniqueUsers', 'Unique Users Chart', fn() => _dalo_chart_canvas('library/graphs/hotspot_details.php?category=unique_users', 'hotspot details (category: unique users)')],
            ['LoginHits', 'Login Hits Chart', fn() => _dalo_chart_canvas('library/graphs/hotspot_details.php?category=login_hits', 'hotspot details (category: login hits)')],
            ['TotalSessionTime', 'Total Sess. Time Chart', fn() => _dalo_chart_canvas('library/graphs/hotspot_details.php?category=total_session_time', 'hotspot details (category: total session time)')],
            ['AvgSessionTime', 'Average Sess. Time Chart', fn() => _dalo_chart_canvas('library/graphs/hotspot_details.php?category=avg_session_time', 'hotspot details (category: avg session time)')],
        ],
        'prepare' => function (): array { require_once __DIR__ . '/accounting_pages_pdo.php'; _dalo_validate_report_get([], 'Invalid accounting filters'); return []; },
        'count' => function (array &$ctx): int {
            global $configValues;
            $ctx['pdo'] = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
            [$ctx['sql'], $ctx['bind']] = dalo_accounting_query('acct-hotspot-compare', [], $configValues);
            return dalo_accounting_count($ctx['pdo'], $ctx['sql'], $ctx['bind'], $configValues);
        },
        'rows' => fn(array $ctx, string $by, string $dir, int $off, int $lim) => dalo_accounting_rows($ctx['pdo'], $ctx['sql'], $ctx['bind'], 'acct-hotspot-compare', $by, $dir, $off, $lim),
        'on_error' => fn(Throwable $e) => dalo_accounting_failure($e),
        'escape_all' => true,
        'render_row' => fn(array $r) => [$r[0], $r[1], $r[2], time2str($r[3]), time2str($r[4]), toxbyte($r[6]), toxbyte($r[8])],
    ]);
}

function dalo_acct_plans_usage_page(): void {
    dalo_render_list_page([
        'intro' => 'acctplans.php', 'help' => 'acctplans', 'clear_export_on_empty' => true,
        'extra_js' => ['static/js/request.js', 'static/js/readonly_info.js', 'static/js/pages_common.js'],
        'cols' => fn() => ['username' => t('all', 'Username'), 'planname' => t('all', 'PlanName'), 'sessiontime' => t('all', 'UsedTime'), 'plantimebank' => t('all', 'TotalTime'), t('all', 'TotalTraffic')],
        'prepare' => function (): array {
            global $logQuery;
            require_once __DIR__ . '/accounting_advanced_pdo.php';
            _dalo_validate_report_get(['planname'], 'Invalid accounting filters');
            $u = dalo_accounting_scalar($_GET, 'username');
            $pn = dalo_accounting_scalar($_GET, 'planname');
            $def = date_range_default('month_to_date');
            $sd = dalo_accounting_date($_GET, 'startdate', $def['start']);
            $ed = dalo_accounting_date($_GET, 'enddate', $def['end']);
            $logQuery = 'performed query' . ($u !== '' ? " for user $u" : '') . ($pn !== '' ? "for plan $pn" : '') . ($sd ? " from $sd" : '') . ($ed ? " to $ed" : '') . 'on page: ';
            $f = ['username' => $u, 'planname' => $pn, 'startdate' => $sd, 'enddate' => $ed];
            $_SESSION['reportType'] = 'reportsPlansUsage';
            $_SESSION['reportExport'] = ['source' => 'acct-plans-usage', 'type' => 'reportsPlansUsage', 'filters' => $f];
            $p = [];
            foreach ($f as $k => $v) { if ($v !== '') { $p[] = $k . '=' . rawurlencode($v); } }
            return ['f' => $f, 'u' => $u, 'userExists' => false, 'pqs' => $p ? '&' . implode('&', $p) : '', 'globals' => ['username' => $u, 'planname' => $pn, 'startdate' => $sd, 'enddate' => $ed]];
        },
        'count' => function (array &$ctx): int {
            global $configValues;
            $ctx['pdo'] = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
            [$sql, $ctx['bind']] = dalo_export_accounting_query('acct-plans-usage', 'reportsPlansUsage', $ctx['f'], $configValues);
            $ctx['sql'] = substr($sql, 0, -strlen(' ORDER BY username ASC'));
            if ($ctx['u'] !== '') { $ctx['userExists'] = dalo_accounting_exists($ctx['pdo'], $ctx['u'], 'CONFIG_DB_TBL_DALOUSERBILLINFO'); }
            return dalo_accounting_count($ctx['pdo'], $ctx['sql'], $ctx['bind'], $configValues);
        },
        'rows' => fn(array $ctx, string $by, string $dir, int $off, int $lim) => dalo_advanced_rows($ctx['pdo'], $ctx['sql'], $ctx['bind'], $by, $dir, ['username', 'planname', 'sessiontime', 'plantimebank'], $off, $lim),
        'on_error' => fn(Throwable $e) => dalo_accounting_failure($e),
        'prologue_end' => fn() => isset($GLOBALS['failureMsg']) ? [] : [get_csv_export_control()],
        'escape_all' => true,
        'render_row' => fn(array $r) => [$r[0], $r[1], time2str($r[2]), time2str($r[5]), toxbyte((is_numeric($r[3]) ? $r[3] : 0) + (is_numeric($r[4]) ? $r[4] : 0))],
        'after_rows' => function (array $ctx): void {
            if (!$ctx['userExists']) { return; }
            echo '<div class="accordion m-2" id="accordion-parent">';
            require_once dirname(__DIR__, 2) . '/common/includes/user_reports.php';
            userPlanInformation($ctx['u'], 1); userSubscriptionAnalysis($ctx['u'], 1); userConnectionStatus($ctx['u'], 1);
            echo '</div>';
        },
        'inline_js_fn' => fn(array $ctx) => $ctx['userExists'] ? 'window.onload = function() { setupAccordion() };' : '',
    ]);
}

function dalo_acct_custom_query_page(): void {
    dalo_render_list_page([
        'intro' => 'acctcustomquery.php', 'help' => 'acctcustomquery', 'table_top' => ['class' => 'table-sm'],
        'extra_js' => ['static/js/request.js', 'static/js/readonly_info.js'],
        'cols' => fn() => [],
        'prepare' => function (): array {
            global $configValues, $acct_custom_query_options_all, $acct_custom_query_options_default;
            include_once dirname(__DIR__) . '/include/management/functions.php';
            require_once __DIR__ . '/accounting_advanced_pdo.php';
            unset($_SESSION['reportExport'], $_SESSION['reportTable'], $_SESSION['reportQuery'], $_SESSION['reportType']);
            $pdo = null;
            try {
                dalo_accounting_validate_request($_GET);
                foreach (['where_value', 'where_field', 'where_operator'] as $k) { if (isset($_GET[$k])) { dalo_accounting_scalar($_GET, $k); } }
                $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                [$acct_custom_query_options_all, $acct_custom_query_options_default] = get_accounting_custom_query_options($pdo, $configValues['CONFIG_DB_TBL_RADACCT'], $acct_custom_query_options_all, $acct_custom_query_options_default);
                $fields = dalo_advanced_columns($_GET['sqlfields'] ?? null, $acct_custom_query_options_all, $acct_custom_query_options_default);
            } catch (InvalidArgumentException $e) { http_response_code(400); exit('Invalid accounting filters'); }
            catch (Throwable $e) { dalo_accounting_failure($e); $fields = $acct_custom_query_options_default; }
            if (isset($_REQUEST['page']) && !is_string($_REQUEST['page'])) { $_REQUEST['page'] = '1'; }
            $cols = array_combine($fields, $fields);
            $by = (isset($_GET['orderBy']) && in_array($_GET['orderBy'], $acct_custom_query_options_all, true)) ? $_GET['orderBy'] : $acct_custom_query_options_all[0];
            $dir = (isset($_GET['orderType']) && in_array(strtolower($_GET['orderType']), ['asc', 'desc'], true)) ? strtolower($_GET['orderType']) : 'asc';
            $def = date_range_default('current_month');
            $sd = dalo_accounting_date($_GET, 'startdate', $def['start']);
            $ed = dalo_accounting_date($_GET, 'enddate', $def['end']);
            $wOp = (isset($_GET['where_operator']) && in_array($_GET['where_operator'], ['equals', 'contains'], true)) ? $_GET['where_operator'] : '';
            $wFld = (isset($_GET['where_field']) && in_array($_GET['where_field'], $acct_custom_query_options_all, true)) ? $_GET['where_field'] : '';
            $wVal = dalo_accounting_scalar($_GET, 'where_value');
            $pieces = array_map(fn($f) => 'sqlfields[]=' . rawurlencode($f), $fields);
            foreach (['startdate' => $sd, 'enddate' => $ed, 'where_field' => $wFld, 'where_operator' => $wOp, 'where_value' => $wVal] as $k => $v) { if ($v !== '') { $pieces[] = $k . '=' . rawurlencode($v); } }
            return ['pdo' => $pdo, 'fields' => $fields, 'all' => $acct_custom_query_options_all, 'cols' => $cols, 'orderBy' => $by, 'orderType' => $dir,
                    'sd' => $sd, 'ed' => $ed, 'wFld' => $wFld, 'wOp' => $wOp, 'wVal' => $wVal, 'pieces' => $pieces, 'pqs' => $pieces ? '&' . implode('&', $pieces) : '',
                    'globals' => ['startdate' => $sd, 'enddate' => $ed, 'where_field' => $wFld, 'where_operator' => $wOp, 'accounting_custom_value' => dalo_esc($wVal), 'sqlfields' => $fields, 'orderBy' => $by, 'orderType' => $dir]];
        },
        'count' => function (array &$ctx): int {
            global $configValues, $failureMsg;
            if (isset($failureMsg)) { return 0; }
            try {
                [$ctx['sql'], $ctx['bind']] = dalo_advanced_custom_query($configValues, $ctx['fields'], $ctx['all'], $ctx['sd'], $ctx['ed'], $ctx['wFld'], $ctx['wOp'], $ctx['wVal']);
                return dalo_accounting_count($ctx['pdo'], $ctx['sql'], $ctx['bind'], $configValues);
            } catch (InvalidArgumentException $e) { $failureMsg = 'Invalid accounting predicate'; return 0; }
        },
        'rows' => fn(array $ctx, string $by, string $dir, int $off, int $lim) => dalo_advanced_rows($ctx['pdo'], $ctx['sql'], $ctx['bind'], $by, $dir, $ctx['all'], $off, $lim, true),
        'on_error' => fn(Throwable $e) => dalo_accounting_failure($e),
        'custom_tbody' => function (array $rows, array $ctx, int $pageNum, string $by, string $dir): void {
            $filterable = ['realm', 'nasipaddress', 'nasporttype', 'calledstationid', 'callingstationid', 'servicetype', 'framedipaddress', 'framedipv6address'];
            foreach ($rows as $i => $row) {
                printf('<tr id="row-%d">', $i);
                foreach ($ctx['fields'] as $f) {
                    $lf = strtolower($f); $raw = (string)($row[$f] ?? '');
                    if ($lf === 'acctinputoctets' || $lf === 'acctoutputoctets') { $val = toxbyte($row[$f]); }
                    elseif ($lf === 'acctsessiontime') { $val = time2str($row[$f], true); }
                    elseif ($lf === 'acctterminatecause') { $val = ($raw == '0') ? 'Unknown' : dalo_esc($raw); }
                    elseif ($lf === 'username') {
                        if ($raw !== '') {
                            $aid = 'divContainerUserInfo_' . $i;
                            $acts = [['href' => 'acct-username.php?username=' . urlencode($raw), 'label' => t('button', 'UserAccounting')]];
                            if (dalo_accounting_exists($ctx['pdo'], $raw, 'CONFIG_DB_TBL_RADCHECK')) { $acts[] = ['href' => 'mng-edit.php?username=' . urlencode($raw), 'label' => t('Tooltip', 'UserEdit')]; }
                            $val = get_tooltip_list_str(['subject' => dalo_esc($raw), 'onclick' => "daloInfo.user('$aid','username=" . urlencode($raw) . "')", 'ajax_id' => $aid, 'actions' => $acts]);
                        } else { $val = '(n/a)'; }
                    } elseif (in_array($lf, $filterable, true)) {
                        if ($raw !== '') {
                            $base = array_values(array_filter($ctx['pieces'], fn($q) => !str_starts_with($q, 'where_')));
                            $base[] = "where_field=$f"; $base[] = 'where_value=' . urlencode($raw);
                            $acts = array_map(fn($op) => ['href' => get_link_href('&' . implode('&', array_merge($base, ["where_operator=$op"])), $pageNum, $by, $dir), 'label' => $op], ['equals', 'contains']);
                            $val = get_tooltip_list_str(['subject' => dalo_esc($raw), 'actions' => $acts]);
                        } else { $val = '(n/a)'; }
                    } else { $val = dalo_esc($raw); }
                    printf('<td>%s</td>', $val);
                }
                echo '</tr>';
            }
        },
    ]);
}

function dalo_bill_invoice_report_page(): void {
    dalo_render_list_page([
        'intro' => 'billinvoicereport.php', 'help' => 'billinvoicereport',
        'cols' => fn() => ['selected', 'id' => t('all', 'Invoice'), 'contactperson' => t('all', 'ClientName'), 'date' => t('all', 'Date'), 'totalbilled' => t('all', 'TotalBilled'), 'totalpayed' => t('all', 'TotalPayed'), t('all', 'Balance'), 'status_id' => t('all', 'Status')],
        'checkbox_name' => 'invoice_id[]', 'del_action' => 'bill-invoice-del.php',
        'prepare' => function (): array {
            unset($_SESSION['reportExport'], $_SESSION['reportTable'], $_SESSION['reportQuery']);
            require_once __DIR__ . '/invoice_reads_pdo.php';
            $u = is_string($_GET['username'] ?? null) ? trim($_GET['username']) : '';
            $def = date_range_default('previous_month');
            $pickD = fn(string $k, string $fb) => (is_string($_GET[$k] ?? null) && preg_match(DATE_REGEX, $_GET[$k], $m) === 1 && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) ? $_GET[$k] : $fb;
            $sd = $pickD('startdate', $def['start']); $ed = $pickD('enddate', $def['end']);
            $st = is_string($_GET['invoice_status'] ?? null) ? trim($_GET['invoice_status']) : '';
            $st = $st !== '' ? $st : (is_string($_GET['invoice_status_id'] ?? null) ? $_GET['invoice_status_id'] : '');
            $desc = ['source' => 'bill-invoice-report', 'type' => 'reportsInvoiceList', 'filters' => ['startdate' => $sd, 'enddate' => $ed, 'username' => $u, 'invoice_status' => $st]];
            $p = [];
            foreach ($desc['filters'] as $k => $v) { if ($v !== '') { $p[] = urlencode($k) . '=' . urlencode($v); } }
            return ['desc' => $desc, 'pqs' => '&' . implode('&', $p), 'globals' => ['username' => $u, 'startdate' => $sd, 'enddate' => $ed, 'invoice_status_id' => $st]];
        },
        'count' => function (array &$ctx): int {
            global $configValues;
            dalo_invoice_read_inputs($_GET, ['username', 'startdate', 'enddate', 'invoice_status', 'invoice_status_id', 'orderBy', 'orderType']);
            $ctx['pdo'] = dalo_invoice_read_open($configValues);
            [$ctx['sql'], $ctx['bind']] = dalo_export_query($ctx['desc'], $configValues);
            $n = (int)dalo_invoice_read_rows($ctx['pdo'], 'SELECT COUNT(*) FROM (' . $ctx['sql'] . ') AS invoice_count', $ctx['bind'])[0][0];
            if ($n > 0) { $_SESSION['reportType'] = 'reportsInvoiceList'; $_SESSION['reportExport'] = $ctx['desc']; }
            return $n;
        },
        'rows' => fn(array $ctx, string $by, string $dir, int $off, int $lim) => dalo_invoice_read_rows($ctx['pdo'], sprintf('%s ORDER BY %s %s LIMIT %d, %d', $ctx['sql'], $by, $dir, $off, $lim), $ctx['bind']),
        'on_error' => fn(Throwable $e) => dalo_invoice_read_failure($e),
        'prologue_end' => fn() => [get_csv_export_control()],
        'escape_all' => true,
        'render_row' => function (array $r, array $ctx, int $i, array $raw): array {
            [$id, $dt, , , , $u, $st, $payed, $billed] = $r; $id = (int)$id; $bal = $payed - $billed;
            $t1 = get_tooltip_list_str(['subject' => "#$id", 'actions' => [['href' => "bill-invoice-edit.php?invoice_id=$id", 'label' => t('Tooltip', 'InvoiceEdit')]]]);
            $t2 = get_tooltip_list_str(['subject' => $u, 'actions' => [['href' => 'bill-pos-edit.php?username=' . urlencode((string)$raw[5]), 'label' => t('Tooltip', 'UserEdit')]]]);
            return [get_checkbox_str(['name' => 'invoice_id[]', 'value' => $id]), $t1, $t2, $dt, "$billed <i class=\"bi bi-currency-exchange\"></i>", "$payed <i class=\"bi bi-currency-exchange\"></i>", sprintf('<span class="text-%s">%s <i class="bi bi-currency-exchange"></i></span>', $bal < 0 ? 'danger' : 'success', $bal), $st];
        },
    ]);
}

function dalo_bill_rates_date_page(): void {
    dalo_render_list_page([
        'intro' => 'billratesdate.php', 'help' => 'billratesdate', 'emptyMsg' => 'No entries retrieved',
        'cols' => fn() => ['username' => t('all', 'Username'), 'nasipaddress' => t('all', 'NASIPAddress'), 'acctstarttime' => t('all', 'LastLoginTime'), 'acctsessiontime' => t('all', 'TotalTime'), t('all', 'Billed')],
        'prepare' => function (): array {
            global $failureMsg;
            require_once __DIR__ . '/billing_rates_pdo.php';
            $err = false; $rn = $u = $sd = $ed = '';
            try {
                dalo_catalog_read_inputs($_GET, ['ratename', 'username']);
                $rn = trim($_GET['ratename'] ?? ''); $u = trim($_GET['username'] ?? '');
                $def = date_range_default('current_month');
                $sd = dalo_billing_date($_GET, 'startdate', $def['start']); $ed = dalo_billing_date($_GET, 'enddate', $def['end']);
            } catch (Throwable $e) { $err = true; }
            if ($rn === '' || $err) { $failureMsg = $err ? 'Invalid billing report input' : 'Rate name is required'; }
            return ['rn' => $rn, 'u' => $u, 'sd' => $sd, 'ed' => $ed, 'skip' => ($rn === '' || $err),
                    'pqs' => '&' . http_build_query(['startdate' => $sd, 'enddate' => $ed, 'username' => $u, 'ratename' => $rn]),
                    'globals' => ['ratename' => $rn, 'username' => $u, 'startdate' => $sd, 'enddate' => $ed]];
        },
        'count' => function (array &$ctx): int {
            global $configValues, $failureMsg;
            try {
                $ctx['pdo'] = dalo_catalog_read_open($configValues);
                $rate = dalo_rate_read($ctx['pdo'], $configValues, dalo_rate_text($ctx['rn'], true));
                $ctx['div'] = dalo_rate_divisor($rate[2]);
                $acct = dalo_read_table($ctx['pdo'], $configValues, 'CONFIG_DB_TBL_RADACCT');
                $rates = dalo_read_table($ctx['pdo'], $configValues, 'CONFIG_DB_TBL_DALOBILLINGRATES');
                $ctx['sql'] = "SELECT DISTINCT ra.username,ra.NASIPAddress,ra.AcctStartTime,ra.AcctSessionTime,dbr.rateCost FROM $acct AS ra CROSS JOIN $rates AS dbr WHERE dbr.rateName=:r AND ra.AcctStartTime>:s AND ra.AcctStartTime<:e" . ($ctx['u'] !== '' ? ' AND ra.username=:u' : '');
                $ctx['bind'] = [':r' => $ctx['rn'], ':s' => $ctx['sd'], ':e' => $ctx['ed']] + ($ctx['u'] !== '' ? [':u' => $ctx['u']] : []);
                $n = (int)dalo_catalog_read_rows($ctx['pdo'], "SELECT COUNT(*) FROM ({$ctx['sql']}) AS rate_count", $ctx['bind'])[0][0];
                include_once dirname(__DIR__) . '/include/management/userBilling.php';
                userBillingRatesSummary($ctx['u'], $ctx['sd'], $ctx['ed'], $ctx['rn'], 1);
                return $n;
            } catch (DomainException $e) { $failureMsg = 'Rate was not found or has an invalid stored type'; return 0; }
        },
        'rows' => fn(array $ctx, string $by, string $dir, int $off, int $lim) => dalo_catalog_read_rows($ctx['pdo'], "{$ctx['sql']} ORDER BY $by $dir LIMIT :offset,:limit", $ctx['bind'] + [':offset' => $off, ':limit' => $lim]),
        'on_error' => fn(Throwable $e) => dalo_rate_failure($e),
        'escape_all' => true,
        'render_row' => fn(array $r, array $ctx) => [$r[0], $r[1], $r[2], time2str($r[3]), number_format(($r[3] / $ctx['div']) * $r[4], 2)],
    ]);
}

function dalo_bill_dynamic_table_page(string $mode): void {
    $isMerch = ($mode === 'merchant');
    dalo_render_list_page([
        'intro' => $isMerch ? 'billpaypaltransactions.php' : 'billhistoryquery.php',
        'help' => $isMerch ? 'billpaypaltransactions' : 'billhistoryquery',
        'cols' => fn() => [],
        'prepare' => function () use ($isMerch): array {
            global $bill_merchant_transactions_options_all, $bill_merchant_transactions_options_default,
                   $bill_history_query_options_all, $bill_history_query_options_default,
                   $valid_vendorTypes, $valid_paymentStatus, $valid_billactions;
            require_once __DIR__ . '/billing_rates_pdo.php';
            $all = $isMerch ? $bill_merchant_transactions_options_all : $bill_history_query_options_all;
            $defCols = $isMerch ? $bill_merchant_transactions_options_default : $bill_history_query_options_default;
            $err = false; $fields = $defCols;
            if (isset($_GET['sqlfields'])) {
                if (is_array($_GET['sqlfields']) && $_GET['sqlfields'] && count($_GET['sqlfields']) <= count($all) &&
                    count(array_filter($_GET['sqlfields'], 'is_string')) === count($_GET['sqlfields']) && !array_diff($_GET['sqlfields'], array_keys($all))) {
                    $fields = array_values(array_unique($_GET['sqlfields']));
                } else { $err = true; }
            }
            $cols = []; foreach ($fields as $f) { $cols[$f] = $all[$f]; }
            $by = (isset($_GET['orderBy']) && is_string($_GET['orderBy']) && array_key_exists($_GET['orderBy'], $all)) ? $_GET['orderBy'] : 'id';
            $dir = (isset($_GET['orderType']) && is_string($_GET['orderType']) && in_array(strtolower($_GET['orderType']), ['asc', 'desc'], true)) ? strtolower($_GET['orderType']) : 'asc';
            $pieces = array_map(fn($f) => 'sqlfields[]=' . urlencode($f), $fields);
            $w = []; $b = []; $gl = ['sqlfields' => $fields, 'orderBy' => $by, 'orderType' => $dir]; $extra = [];
            try {
                if ($isMerch) {
                    dalo_catalog_read_inputs($_GET, ['payer_email', 'payment_status', 'vendor_type', 'payment_address_status', 'payer_status']);
                    $d = date_range_default('previous_month');
                    $sd = dalo_billing_date($_GET, 'startdate', $d['start']); $ed = dalo_billing_date($_GET, 'enddate', $d['end']);
                    $em = trim($_GET['payer_email'] ?? '');
                    $vt = in_array($_GET['vendor_type'] ?? '', array_slice($valid_vendorTypes, 1), true) ? $_GET['vendor_type'] : '';
                    $ps = in_array($_GET['payment_status'] ?? '', array_slice($valid_paymentStatus, 1), true) ? $_GET['payment_status'] : '';
                    $pas = trim($_GET['payment_address_status'] ?? ''); $pys = trim($_GET['payer_status'] ?? '');
                    if ($sd !== '') { $w[] = 'payment_date >= :sd'; $b[':sd'] = $sd; $pieces[] = 'startdate=' . urlencode($sd); }
                    if ($ed !== '') { $w[] = 'payment_date < (:ed + INTERVAL 1 DAY)'; $b[':ed'] = $ed; $pieces[] = 'enddate=' . urlencode($ed); }
                    if ($em !== '') { $w[] = 'payer_email LIKE :em'; $b[':em'] = dalo_billing_like($em); $pieces[] = 'payer_email=' . urlencode($em); }
                    if ($ps !== '') { $w[] = 'payment_status=:ps'; $b[':ps'] = $ps; $pieces[] = 'payment_status=' . urlencode($ps); }
                    if ($vt !== '') { $w[] = 'vendor_type=:vt'; $b[':vt'] = $vt; $pieces[] = 'vendor_type=' . urlencode($vt); }
                    $gl += ['startdate' => $sd, 'enddate' => $ed, 'billing_paypal_vendor_type' => $vt, 'billing_paypal_payeremail' => $em, 'billing_paypal_paymentstatus' => $ps];
                    $extra = ['sd' => $sd, 'ed' => $ed, 'em' => $em, 'pas' => $pas, 'pys' => $pys, 'ps' => $ps, 'vt' => $vt];
                } else {
                    dalo_catalog_read_inputs($_GET, ['username', 'billaction']);
                    $u = trim($_GET['username'] ?? '');
                    $ba = in_array($_GET['billaction'] ?? '', array_slice($valid_billactions, 1), true) ? $_GET['billaction'] : '';
                    if ($u !== '') { $w[] = 'username LIKE :u'; $b[':u'] = dalo_billing_like($u); $pieces[] = 'username=' . urlencode($u); }
                    if ($ba !== '') { $w[] = 'billaction LIKE :ba'; $b[':ba'] = dalo_billing_like($ba); $pieces[] = 'billaction=' . urlencode($ba); }
                    $gl += ['username' => $u, 'billaction' => $ba];
                }
            } catch (Throwable $e) { $err = true; }
            return ['err' => $err, 'fields' => $fields, 'cols' => $cols, 'orderBy' => $by, 'orderType' => $dir, 'where' => $w ? ' WHERE ' . implode(' AND ', $w) : '', 'bind' => $b,
                    'pqs' => $pieces ? '&' . implode('&', $pieces) : '', 'extra' => $extra, 'globals' => $gl];
        },
        'count' => function (array &$ctx) use ($isMerch): int {
            global $configValues;
            if ($ctx['err']) { throw new InvalidArgumentException('Invalid billing report input'); }
            $ctx['pdo'] = dalo_catalog_read_open($configValues);
            $ctx['tbl'] = dalo_read_table($ctx['pdo'], $configValues, $isMerch ? 'CONFIG_DB_TBL_DALOBILLINGMERCHANT' : 'CONFIG_DB_TBL_DALOBILLINGHISTORY');
            $n = (int)dalo_catalog_read_rows($ctx['pdo'], "SELECT COUNT(*) FROM {$ctx['tbl']}{$ctx['where']}", $ctx['bind'])[0][0];
            if ($isMerch) {
                $x = $ctx['extra'];
                include_once dirname(__DIR__) . '/include/management/userBilling.php';
                userBillingPayPalSummary($x['sd'], $x['ed'], $x['em'], $x['pas'], $x['pys'], $x['ps'], $x['vt'], 1);
            }
            return $n;
        },
        'rows' => fn(array $ctx, string $by, string $dir, int $off, int $lim) => dalo_catalog_read_rows($ctx['pdo'], 'SELECT ' . implode(',', $ctx['fields']) . " FROM {$ctx['tbl']}{$ctx['where']} ORDER BY $by $dir LIMIT :offset,:limit", $ctx['bind'] + [':offset' => $off, ':limit' => $lim]),
        'on_error' => fn(Throwable $e) => dalo_rate_failure($e),
        'escape_all' => true,
        'render_row' => fn(array $r) => $r,
    ]);
}

function dalo_rad_attributes_search_page(): void {
    dalo_render_list_page([
        'intro' => 'mngradattributessearch.php', 'help' => 'mngradattributessearch',
        'extra_js' => ['static/js/request.js', 'static/js/readonly_info.js'],
        'cols' => fn() => ['selected', 'id' => t('all', 'ID'), 'vendor' => t('all', 'VendorName'), 'attribute' => t('all', 'VendorAttribute')],
        'checkbox_name' => 'vendor__attribute[]', 'del_action' => 'mng-rad-attributes-del.php', 'errorMsg' => 'Could not load dictionary list',
        'prepare' => function (): array {
            require_once __DIR__ . '/dictionary_pages_pdo.php';
            $a = str_replace('%', '', dalo_dictionary_text($_GET['attribute'] ?? '', 256));
            return ['a' => $a, 'pqs' => $a !== '' ? '&attribute=' . urlencode($a) : '', 'globals' => ['attribute' => $a]];
        },
        'count' => function (array &$ctx): int {
            global $configValues;
            $ctx['pdo'] = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
            $ctx['tbl'] = dalo_dictionary_table($configValues);
            $ctx['where'] = "(Type <> '' OR Type IS NOT NULL)" . ($ctx['a'] !== '' ? ' AND Attribute LIKE :filter' : '');
            $ctx['bind'] = $ctx['a'] !== '' ? [':filter' => '%' . $ctx['a'] . '%'] : [];
            $st = $ctx['pdo']->prepare("SELECT COUNT(id) FROM {$ctx['tbl']} WHERE {$ctx['where']}");
            $st->execute($ctx['bind']);
            return (int)$st->fetchColumn();
        },
        'rows' => function (array $ctx, string $by, string $dir, int $off, int $lim): array {
            $st = $ctx['pdo']->prepare("SELECT id, Vendor, Attribute FROM {$ctx['tbl']} WHERE {$ctx['where']} ORDER BY $by $dir LIMIT :offset, :limit");
            foreach ($ctx['bind'] as $k => $v) { $st->bindValue($k, $v, PDO::PARAM_STR); }
            $st->bindValue(':offset', $off, PDO::PARAM_INT); $st->bindValue(':limit', $lim, PDO::PARAM_INT);
            $st->execute();
            return $st->fetchAll(PDO::FETCH_NUM);
        },
        'render_row' => function (array $r, array $ctx, int $i): array {
            [$id, $v, $a] = $r;
            $aid = 'divContainerAttributeInfo_' . $i;
            $tt = get_tooltip_list_str(['subject' => dalo_esc($id), 'onclick' => "daloInfo.attribute('$aid','attribute=" . rawurlencode((string)$a) . "')", 'ajax_id' => $aid,
                'actions' => [['href' => 'mng-rad-attributes-edit.php?vendor=' . rawurlencode((string)$v) . '&attribute=' . rawurlencode((string)$a), 'label' => t('Tooltip', 'AttributeEdit')]]]);
            return [get_checkbox_str(['name' => 'vendor__attribute[]', 'value' => dalo_dictionary_selection_token((string)$v, (string)$a)]), $tt, dalo_esc($v), dalo_esc($a)];
        },
    ]);
}
