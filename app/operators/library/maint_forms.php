<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/library/maint_forms.php') !== false) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/page_engine.php';

function dalo_maint_reject_non_scalar(array $controls): bool {
    $invalid = false;
    foreach ($controls as $c) {
        foreach (['_GET', '_POST', '_REQUEST'] as $src) {
            if (isset($GLOBALS[$src][$c]) && !is_string($GLOBALS[$src][$c])) {
                $invalid = true;
                unset($GLOBALS[$src][$c]);
            }
        }
    }
    return $invalid;
}

function dalo_maint_radclient_page(string $mode): void {
    global $configValues, $langCode, $operator, $log, $logAction, $logDebugSQL, $failureMsg, $successMsg;
    include_once dirname(__DIR__, 2) . '/common/includes/config_read.php';
    include __DIR__ . '/checklogin.php';
    $operator = $_SESSION['operator_user'];
    include __DIR__ . '/check_operator_perm.php';
    include_once $configValues['OPERATORS_LANG'] . '/main.php';
    include_once $configValues['COMMON_INCLUDES'] . '/validation.php';
    include_once $configValues['COMMON_INCLUDES'] . '/layout.php';
    include_once $configValues['OPERATORS_LIBRARY_EXTENSIONS'] . '/maintenance_radclient.php';
    require_once $configValues['COMMON_INCLUDES'] . '/pdo_connection.php';

    $isTest = ($mode === 'test');
    if ($isTest) { include_once $configValues['OPERATORS_INCLUDE_MANAGEMENT'] . '/functions.php'; }
    else { require_once $configValues['OPERATORS_INCLUDE_MANAGEMENT'] . '/read_helpers_pdo.php'; }

    $invalidControls = dalo_maint_reject_non_scalar([
        'username', 'nas_id', 'packetType', 'customAttributes', 'port', 'debug', 'timeout', 'retries',
        'count', 'requests', 'simulate', 'dictionary', 'radius_addr', 'radius_port', 'secret',
        'password', 'password1', 'password2', 'csrf_token',
    ]);
    $log = 'visited page: '; $logAction = ''; $logDebugSQL = '';
    $radclient_path = RadClient::is_radclient_present();
    $valid_dictionaries = []; $valid_nas_ids = []; $nasReadFailed = false;
    $valid_packetTypes = ['disconnect' => 'PoD - Packet of Disconnect', 'coa' => 'CoA - Change of Authorization'];
    $username = $password = $nas_id = $customAttributes = $packetType = $selected_dictionary = '';
    $simulate = false; $port = RadClient::DEFAULT_COA_PORT;

    if ($isTest) {
        $configValues['CONFIG_MAINT_TEST_USER_RADIUSSERVER'] ??= '127.0.0.1';
        $configValues['CONFIG_MAINT_TEST_USER_RADIUSPORT'] ??= '1812';
        $configValues['CONFIG_MAINT_TEST_USER_RADIUSSECRET'] ??= 'testing123';
    } else {
        $nasPdo = null;
        try {
            $nasPdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
            $table = dalo_read_table($nasPdo, $configValues, 'CONFIG_DB_TBL_RADNAS');
            $sql = "SELECT DISTINCT(nasname), shortname, CONCAT('nas-', id) FROM $table ORDER BY nasname ASC";
            foreach (dalo_read_statement($nasPdo, $sql)->fetchAll(PDO::FETCH_NUM) as [$nasname, $shortname, $nid]) {
                $shortname = trim((string)$shortname);
                $valid_nas_ids[$nid] = $shortname !== '' ? sprintf('%s (%s)', $shortname, $nasname) : $nasname;
            }
        } catch (Throwable $e) {
            $nasReadFailed = true; $failureMsg = 'Unable to read NAS configuration';
            error_log('Disconnect NAS selector: ' . get_class($e));
        } finally { $nasPdo = null; }
    }

    $posInt = fn(string $k, int $def) => (isset($_POST[$k]) && intval($_POST[$k]) > 0) ? intval($_POST[$k]) : $def;
    $runAction = function (array $params, string $method, string $label, string $u) use (&$failureMsg, &$successMsg, &$logAction) {
        try { $result = (new RadClient($params))->{$method}($params); }
        catch (RuntimeException $e) { $result = ['error' => true, 'output' => $e->getMessage()]; }
        $uEnc = dalo_esc($u);
        if ($result['error']) {
            $failureMsg = ($failureMsg ? $failureMsg . '<br><br>' : '')
                . sprintf('Cannot perform %s action on user [<strong>%s</strong>, reason: <strong>%s</strong>]', $label, $uEnc, $result['output']);
            $logAction .= sprintf('Cannot perform %s action on user [%s, reason: %s] on page: ', $label, $u, $result['output']);
        } else {
            $successMsg = ($successMsg ? $successMsg . '<br><br>' : '')
                . sprintf('Performed %s action on user <strong>%s</strong>.<pre class="font-monospace my-1">%s</pre>', $label, $uEnc, $result['output']);
            $logAction .= sprintf('Performed %s action on user [%s] on page: ', $label, $u);
        }
    };

    if (!$nasReadFailed && $radclient_path !== false) {
        if ($isTest) {
            $dictionaryDir = '/usr/share/freeradius';
            if (is_dir($dictionaryDir) && ($h = opendir($dictionaryDir))) {
                while (false !== ($f = readdir($h))) {
                    if (substr($f, 0, 11) === 'dictionary.') { $valid_dictionaries[] = str_replace('dictionary.', '', $f); }
                }
                closedir($h);
            }
            asort($valid_dictionaries);
            $rAddr = trim((string)($_REQUEST['radius_addr'] ?? ''));
            $radius_addr = ($rAddr !== '' && filter_var($rAddr, FILTER_VALIDATE_IP) !== false) ? $rAddr : $configValues['CONFIG_MAINT_TEST_USER_RADIUSSERVER'];
            $rPort = intval(trim((string)($_REQUEST['radius_port'] ?? '')));
            $radius_port = ($rPort >= 1 && $rPort <= 65535) ? $rPort : intval($configValues['CONFIG_MAINT_TEST_USER_RADIUSPORT']);
            $secret = trim((string)($_REQUEST['secret'] ?? '')) ?: $configValues['CONFIG_MAINT_TEST_USER_RADIUSSECRET'];
            $username = trim((string)($_REQUEST['username'] ?? ''));
            $password = trim((string)($_REQUEST['password'] ?? ''));
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if ($invalidControls || !isset($_POST['csrf_token']) || !dalo_check_csrf_token($_POST['csrf_token'])) {
                $failureMsg = 'CSRF token error'; $logAction .= "$failureMsg on page: ";
            } else {
                $debug = (isset($_POST['debug']) && in_array($_POST['debug'], ['yes', 'no'], true)) ? $_POST['debug'] : 'no';
                $common = [
                    'count' => $posInt('count', 1), 'requests' => $posInt('requests', 1),
                    'retries' => $posInt('retries', 3), 'timeout' => $posInt('timeout', 3),
                    'debug' => ($debug === 'yes'), 'simulate' => ($simulate = (($_POST['simulate'] ?? '') === 'on')),
                ];
                if ($isTest) {
                    $userPdo = null; $userExists = false; $userReadFailed = false;
                    try { $userPdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default'); $userExists = user_exists($userPdo, $username); }
                    catch (Throwable $e) { $userReadFailed = true; error_log('Maintenance user lookup: ' . get_class($e)); }
                    finally { $userPdo = null; }
                    if ($userReadFailed) { $failureMsg = 'Unable to check the user'; }
                    elseif (!$userExists) { $failureMsg = 'This user does not exist'; }
                    else {
                        $d = trim((string)($_POST['dictionary'] ?? ''));
                        $selected_dictionary = ($d !== '' && in_array($d, $valid_dictionaries, true)) ? $d : '';
                        $p1 = trim((string)($_POST['password1'] ?? '')); $p2 = trim((string)($_POST['password2'] ?? ''));
                        if ($p1 === '') { $failureMsg = 'The provided password is empty or invalid'; }
                        elseif ($p2 === '') { $failureMsg = 'The provided password (confirmation) is empty or invalid'; }
                        elseif ($p1 !== $p2) { $failureMsg = 'Password and password (confirmation) should match'; }
                        else {
                            $configValues['CONFIG_MAINT_TEST_USER_RADIUSSERVER'] = $radius_addr;
                            $configValues['CONFIG_MAINT_TEST_USER_RADIUSPORT'] = $radius_port;
                            $configValues['CONFIG_MAINT_TEST_USER_RADIUSSECRET'] = $secret;
                            include $configValues['COMMON_INCLUDES'] . '/config_write.php';
                            $params = $common + [
                                'command' => 'auth', 'server' => $radius_addr, 'port' => $radius_port,
                                'username' => $username, 'secret' => $secret, 'password' => $p1, 'password_type' => 'User-Password',
                                'dictionary' => $selected_dictionary !== '' ? "$dictionaryDir/dictionary.$selected_dictionary" : '',
                            ];
                            $runAction($params, 'check_connectivity', 'informative', $username);
                        }
                    }
                } else {
                    $username = trim((string)($_POST['username'] ?? ''));
                    $nidIn = trim((string)($_POST['nas_id'] ?? ''));
                    $nas_id = array_key_exists($nidIn, $valid_nas_ids) ? $nidIn : '';
                    $req = [];
                    if ($username === '') { $req[] = t('all', 'Username'); }
                    if ($nas_id === '') { $req[] = t('all', 'NasIPHost'); }
                    if ($req) {
                        $failureMsg = sprintf('Empty or invalid required field(s) [%s]', implode(', ', $req));
                        $logAction .= "$failureMsg on page: ";
                    } else {
                        $pt = trim((string)($_POST['packetType'] ?? ''));
                        $packetType = array_key_exists($pt, $valid_packetTypes) ? $pt : array_key_first($valid_packetTypes);
                        $ca = trim((string)($_POST['customAttributes'] ?? ''));
                        $customAttributes = $ca !== '' ? normalize_custom_attributes($ca) : '';
                        $p = intval(trim((string)($_POST['port'] ?? '')));
                        $port = ($p >= 1 && $p <= 65535) ? $p : RadClient::DEFAULT_COA_PORT;
                        $params = $common + [
                            'nas_id' => intval(str_replace('nas-', '', $nas_id)), 'username' => $username,
                            'command' => $packetType, 'customAttributes' => $customAttributes, 'port' => $port,
                        ];
                        $runAction($params, 'disconnect', 'disconnect', $username);
                    }
                }
            }
        } elseif (!$isTest && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $username = trim((string)($_GET['username'] ?? ''));
            $nidIn = trim((string)($_GET['nas_id'] ?? ''));
            $nas_id = array_key_exists($nidIn, $valid_nas_ids) ? $nidIn : '';
            $ca = trim((string)($_GET['customAttributes'] ?? ''));
            $customAttributes = $ca !== '' ? normalize_custom_attributes($ca) : '';
        }
    } elseif (!$nasReadFailed) {
        $failureMsg = sprintf('Cannot perform %s action [radclient binary not found on the system]', $isTest ? 'informative' : 'disconnect');
        $logAction .= "$failureMsg on page: ";
    }

    $introKey = $isTest ? 'configmainttestuser' : 'configmaintdisconnectuser';
    $title = t('Intro', $introKey . '.php');
    print_html_prologue($title, $langCode);
    print_title_and_help($title, t('helpPage', $introKey));
    include_once $configValues['OPERATORS_INCLUDE_MANAGEMENT'] . '/actionMessages.php';

    if ($radclient_path !== false) {
        if ($isTest) {
            $f0 = [
                ['name' => 'username', 'caption' => t('all', 'Username'), 'type' => 'text', 'value' => $username, 'tooltipText' => 'Username to authenticate against the RADIUS server. (Required)'],
                ['name' => 'password1', 'caption' => t('all', 'Password'), 'type' => 'password', 'value' => $password, 'tooltipText' => 'Password for the user being tested. (Required)'],
                ['name' => 'password2', 'caption' => t('all', 'Password') . ' (confirmation)', 'type' => 'password', 'value' => $password, 'tooltipText' => 'Re-enter the password to confirm it matches. (Required)'],
                ['name' => 'radius_addr', 'caption' => t('all', 'RadiusServer'), 'type' => 'text', 'value' => $radius_addr ?? $configValues['CONFIG_MAINT_TEST_USER_RADIUSSERVER'], 'tooltipText' => 'IP address of the RADIUS server to query. Defaults to the saved value. (Optional)'],
                ['name' => 'radius_port', 'caption' => t('all', 'RadiusPort'), 'type' => 'number', 'min' => 1, 'max' => 65535, 'value' => $radius_port ?? $configValues['CONFIG_MAINT_TEST_USER_RADIUSPORT'], 'tooltipText' => 'UDP authentication port of the RADIUS server. Default 1812. (Optional)'],
                ['name' => 'secret', 'caption' => t('all', 'NasSecret'), 'type' => 'text', 'value' => $secret ?? $configValues['CONFIG_MAINT_TEST_USER_RADIUSSECRET'], 'tooltipText' => 'Shared secret between this client and the RADIUS server. (Optional)'],
                ['name' => 'simulate', 'caption' => "Simulate (only show command, don't execute)", 'type' => 'checkbox', 'checked' => $simulate, 'tooltipText' => 'Show the radclient command that would run, without executing it. (Optional)'],
            ];
            $f1 = [
                ['name' => 'debug', 'caption' => t('all', 'Debug'), 'type' => 'select', 'options' => ['yes', 'no'], 'tooltipText' => 'Enable radclient verbose output (-x) for troubleshooting. (Optional)'],
                ['name' => 'timeout', 'caption' => t('all', 'Timeout'), 'type' => 'number', 'value' => '3', 'min' => '1', 'tooltipText' => 'Seconds to wait for a reply before retrying (-t). Default 3. (Optional)'],
                ['name' => 'retries', 'caption' => t('all', 'Retries'), 'type' => 'number', 'value' => '3', 'min' => '0', 'tooltipText' => 'Number of times to resend a packet on timeout (-r). (Optional)'],
                ['name' => 'count', 'caption' => t('all', 'Count'), 'type' => 'number', 'value' => '1', 'min' => '1', 'tooltipText' => 'Number of times to send each packet (-c). Default 1. (Optional)'],
                ['name' => 'requests', 'caption' => t('all', 'Requests'), 'type' => 'number', 'value' => '3', 'min' => '1', 'tooltipText' => 'Number of packets sent in parallel (-n). (Optional)'],
            ];
            if ($valid_dictionaries) {
                $f1[] = ['name' => 'dictionary', 'caption' => t('all', 'RADIUSDictionaryPath'), 'type' => 'select', 'selected_value' => $selected_dictionary, 'options' => array_merge([''], $valid_dictionaries)];
            }
            $fs0Title = t('button', 'TestUserConnectivity');
            $submitVal = t('all', 'TestUser');
        } else {
            include_once $configValues['OPERATORS_INCLUDE_MANAGEMENT'] . '/populate_selectbox.php';
            $uOpts = get_online_users(); array_unshift($uOpts, '');
            $nOpts = $valid_nas_ids; array_unshift($nOpts, '');
            $f0 = [
                ['name' => 'username', 'caption' => t('all', 'Username'), 'type' => 'select', 'options' => $uOpts, 'selected_value' => $username],
                ['name' => 'packetType', 'caption' => t('all', 'PacketType'), 'type' => 'select', 'options' => $valid_packetTypes, 'selected_value' => $packetType],
                ['name' => 'nas_id', 'caption' => t('all', 'NasIPHost'), 'type' => 'select', 'options' => $nOpts, 'selected_value' => $nas_id],
                ['name' => 'customAttributes', 'caption' => t('all', 'customAttributes'), 'type' => 'textarea', 'content' => $customAttributes],
                ['name' => 'simulate', 'caption' => "Simulate (only show command, don't execute)", 'type' => 'checkbox', 'checked' => $simulate],
            ];
            $f1 = [
                ['name' => 'debug', 'caption' => t('all', 'Debug'), 'type' => 'select', 'options' => ['yes', 'no']],
                ['name' => 'port', 'caption' => 'CoA/PoD Port', 'type' => 'number', 'min' => '1', 'max' => '65535', 'value' => $port, 'tooltipText' => 'UDP port the NAS listens on for CoA/PoD packets. Default 3799 (some legacy NAS use 1700). (Optional)'],
                ['name' => 'timeout', 'caption' => t('all', 'Timeout'), 'type' => 'number', 'value' => '3', 'min' => '1'],
                ['name' => 'retries', 'caption' => t('all', 'Retries'), 'type' => 'number', 'value' => '3', 'min' => '0'],
                ['name' => 'count', 'caption' => t('all', 'Count'), 'type' => 'number', 'value' => '1', 'min' => '1'],
                ['name' => 'requests', 'caption' => t('all', 'Requests'), 'type' => 'number', 'value' => '3', 'min' => '1'],
            ];
            $fs0Title = t('button', 'DisconnectUser');
            $submitVal = t('button', 'DisconnectUser');
        }
        $navkeys = [t('title', 'Settings'), t('title', 'Advanced')];
        print_tab_header($navkeys);
        open_form(); open_tab_wrapper();
        foreach ([[0, true, $fs0Title, $f0], [1, false, t('title', 'Advanced'), $f1]] as [$idx, $act, $ft, $fields]) {
            open_tab($navkeys, $idx, $act); open_fieldset(['title' => $ft]);
            foreach ($fields as $d) { print_form_component($d); }
            close_fieldset(); close_tab($navkeys, $idx);
        }
        close_tab_wrapper();
        print_form_component(['name' => 'csrf_token', 'type' => 'hidden', 'value' => dalo_csrf_token()]);
        print_form_component(['type' => 'submit', 'name' => 'submit', 'value' => $submitVal]);
        close_form();
    }
    include $configValues['OPERATORS_INCLUDE_CONFIG'] . '/logging.php';
    print_footer_and_html_epilogue();
}

function dalo_acct_maint_delete_page(): void {
    dalo_render_form_page([
        'title' => t('Intro', 'acctmaintenancedelete.php'),
        'help' => t('helpPage', 'acctmaintenancedelete'),
        'back_link' => true,
        'handler' => function (array $configValues, bool $isPost) {
            require_once __DIR__ . '/accounting_advanced_pdo.php';
            unset($_SESSION['reportExport'], $_SESSION['reportTable'], $_SESSION['reportQuery'], $_SESSION['reportType']);
            $u = $s = $e = $min = $max = ''; $users = []; $pdo = null; $res = [];
            try {
                $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                $t = dalo_export_table($configValues, 'CONFIG_DB_TBL_RADACCT');
                [$min, $max] = dalo_accounting_execute($pdo, "SELECT DATE(MIN(acctstarttime)), DATE(MAX(acctstarttime)) FROM $t")->fetch(PDO::FETCH_NUM);
                $users = dalo_accounting_execute($pdo, "SELECT DISTINCT(username) FROM $t ORDER BY username ASC")->fetchAll(PDO::FETCH_COLUMN);
            } catch (Throwable $ex) {
                dalo_accounting_failure($ex);
                if (isset($GLOBALS['failureMsg'])) { $res['failure'] = $GLOBALS['failureMsg']; }
            }
            if ($isPost && empty($res['failure'])) {
                if (!isset($_POST['csrf_token']) || !is_string($_POST['csrf_token']) || !dalo_check_csrf_token($_POST['csrf_token'])) {
                    $res['failure'] = 'CSRF token error';
                } else {
                    try {
                        $u = dalo_accounting_scalar($_POST, 'username');
                        $s = dalo_accounting_date($_POST, 'startdate');
                        $e = dalo_accounting_date($_POST, 'enddate');
                        $req = [];
                        if ($u === '' || !in_array($u, $users, true)) { $req[] = t('all', 'Username'); }
                        if ($s === '') { $req[] = t('all', 'StartingDate'); }
                        if ($e === '') { $req[] = t('all', 'EndingDate'); }
                        if ($s !== '' && $e !== '' && $s > $e) { $req[] = t('all', 'StartingDate'); $req[] = t('all', 'EndingDate'); }
                        if ($req) { $res['failure'] = sprintf('Empty or invalid required field(s) [%s]', implode(', ', array_unique($req))); }
                        else {
                            dalo_advanced_purge($pdo, $configValues, $u, $s, $e);
                            $res['success'] = sprintf('Deleted accounting records for user %s [period: %s - %s]', dalo_esc($u), $s, $e);
                        }
                    } catch (Throwable $ex) {
                        $res['failure'] = 'Unable to delete accounting records';
                        error_log('Accounting purge failed (' . get_class($ex) . ')');
                    }
                }
                $res['log_action'] = ($res['failure'] ?? $res['success'] ?? '') . ' on page: ';
            }
            return $res + ['u' => $u, 's' => $s, 'e' => $e, 'min' => $min, 'max' => $max, 'users' => $users];
        },
        'form' => function (array $st) {
            return [
                'submit_label' => t('buttons', 'apply'),
                'fieldsets' => [[
                    'title' => t('title', 'DeleteRecords'), 'disabled' => empty($st['users']),
                    'fields' => [
                        ['name' => 'username', 'type' => 'select', 'caption' => t('all', 'Username'), 'options' => array_merge([''], $st['users']), 'selected_value' => $st['u']],
                        ['name' => 'startdate', 'type' => 'date', 'caption' => t('all', 'StartingDate'), 'value' => $st['s'], 'min' => $st['min'], 'max' => $st['max']],
                        ['name' => 'enddate', 'type' => 'date', 'caption' => t('all', 'EndingDate'), 'value' => $st['e'], 'min' => $st['min'], 'max' => $st['max']],
                    ],
                ]],
            ];
        },
    ]);
}
