<?php
/* Shared declarative handlers for mng-new.php, mng-new-quick.php, and mng-edit.php. */
if (strpos($_SERVER['PHP_SELF'] ?? '', '/library/user_forms.php') !== false) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/crud_forms_ext.php';

function _dalo_user_create_tx(callable $body): void {
    global $configValues, $failureMsg, $successMsg, $logAction;
    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; $logAction .= "$failureMsg on page: "; return; }
    require_once __DIR__ . '/user_create.php';
    $db = null; $prevNotif = $_SESSION['notification'] ?? null;
    try {
        dalo_create_request($_POST);
        $db = dalo_create_begin($configValues);
        $body($db);
        if ($db instanceof PDO && $db->inTransaction()) {
            if (!empty($successMsg)) { if (!$db->commit()) { throw new RuntimeException('Could not commit creation'); } }
            else { $db->rollBack(); }
        }
    } catch (Throwable $e) {
        if ($db instanceof PDO && $db->inTransaction()) { $db->rollBack(); }
        unset($successMsg);
        if ($prevNotif !== null) { $_SESSION['notification'] = $prevNotif; } else { unset($_SESSION['notification']); }
        $failureMsg = 'Unable to create or import users: invalid input or database operation failed';
        $logAction = 'User creation/import failed on page: ';
    } finally { $db = null; }
}

function dalo_user_new_page(): void {
    dalo_render_form_page([
        'intro' => 'mngnew.php', 'help' => 'mngnew', 'selectbox' => true,
        'extra_js' => ['static/js/request.js', 'static/js/dynamic_attributes.js', 'static/js/productive_funcs.js'],
        'inline_js' => 'function switchAuthType(){var s=document.getElementById("authType");for(var i=0;i<s.length;i++){var d=s.value!=s[i].value,f=document.getElementById(s[i].value+"-fieldset");f.disabled=d;f.style.display=d?"none":"block";}}window.addEventListener("load",function(){switchAuthType();});',
        'handler' => function (): array {
            global $configValues, $operator, $valid_authTypes, $valid_passwordTypes, $failureMsg, $successMsg, $logAction;
            include_once dirname(__DIR__) . '/include/management/functions.php';
            $valid_passwordTypes = dalo_filter_password_types($valid_passwordTypes);
            $s = ['authType' => array_keys($valid_authTypes)[0], 'passwordType' => $valid_passwordTypes[0], 'groups' => [], 'username' => '', 'macaddress' => '', 'pincode' => ''];
            if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
                _dalo_user_create_tx(function (PDO $db) use (&$s, $configValues, $operator, $valid_authTypes, $valid_passwordTypes, &$failureMsg, &$successMsg, &$logAction): void {
                    $now = date('Y-m-d H:i:s');
                    $s['username'] = trim((string)($_POST['username'] ?? ''));
                    $s['authType'] = in_array($_POST['authType'] ?? '', array_keys($valid_authTypes)) ? $_POST['authType'] : array_keys($valid_authTypes)[0];
                    $pwd = (string)($_POST['password'] ?? '');
                    $s['passwordType'] = in_array(trim((string)($_POST['passwordType'] ?? '')), $valid_passwordTypes) ? trim((string)$_POST['passwordType']) : $valid_passwordTypes[0];
                    $rawMac = trim((string)($_POST['macaddress'] ?? ''));
                    $s['macaddress'] = ($rawMac !== '' && preg_match(MACADDR_REGEX, $rawMac)) ? $rawMac : '';
                    $s['pincode'] = trim((string)($_POST['pincode'] ?? ''));
                    $s['groups'] = $_POST['groups'] ?? [];
                    [$ui, $bi, $portalOk] = dalo_extract_ui_bi_post($_POST, false);
                    $ui['notes'] = trim($ui['notes']);
                    dalo_create_name($s['authType'] === 'userAuth' ? $s['username'] : ($s['authType'] === 'macAuth' ? $s['macaddress'] : $s['pincode']));
                    $chk = '';
                    if ($s['authType'] === 'userAuth') { if ($s['username'] !== '' && $pwd !== '') { $chk = $s['username']; } else { $failureMsg = 'Username and/or password are invalid'; } }
                    elseif ($s['authType'] === 'macAuth') { if ($s['macaddress'] !== '') { $chk = $s['macaddress']; } else { $failureMsg = 'MAC address is invalid'; } }
                    elseif ($s['authType'] === 'pincodeAuth') { if ($s['pincode'] !== '') { $chk = $s['pincode']; } else { $failureMsg = 'PIN code is invalid'; } }
                    else { $failureMsg = 'Unknown authentication method'; }
                    if (!$portalOk) { $failureMsg = 'A portal password is required before portal access can be enabled'; $chk = ''; }
                    if ($chk === '') { $logAction .= "Failed adding a new user ($failureMsg) on page: "; return; }
                    if (dalo_create_collision($db, $configValues, $chk)) {
                        $failureMsg = sprintf('record already found in database: <strong>%s</strong>', dalo_esc($chk));
                        $logAction .= "Failed adding new user already existing in database [$chk] on page: ";
                        return;
                    }
                    [$attr, $val, $u, $what] = $s['authType'] === 'userAuth'
                        ? [$s['passwordType'], $pwd, $s['username'], 'user']
                        : ['Auth-Type', 'Accept', $s['authType'] === 'macAuth' ? $s['macaddress'] : $s['pincode'], $s['authType'] === 'macAuth' ? 'MAC address' : 'PIN code'];
                    $_POST['injected_attribute'] = [$attr, $val, ':=', 'check'];
                    include_once __DIR__ . '/attributes.php';
                    $skip = ['authType','username','password','passwordType','groups','macaddress','pincode','submit','firstname','lastname','email','department','company','workphone','homephone','mobilephone','address','city','state','country','zip','notes','bi_contactperson','bi_company','bi_email','bi_phone','bi_address','bi_city','bi_state','bi_country','bi_zip','bi_paymentmethod','bi_cash','bi_creditcardname','bi_creditcardnumber','bi_creditcardverification','bi_creditcardtype','bi_creditcardexp','bi_notes','bi_lead','bi_coupon','bi_ordertaker','bi_billstatus','bi_lastbill','bi_nextbill','bi_nextinvoicedue','bi_billdue','bi_postalinvoice','bi_faxinvoice','bi_emailinvoice','bi_changeuserbillinfo','changeUserInfo','copycontact','portalLoginPassword','enableUserPortalLogin','csrf_token'];
                    $ac = handleAttributes($db, $u, $skip);
                    $gc = insert_multiple_user_group_mappings($db, $u, $s['groups']);
                    $ui['creationdate'] = $now; $ui['creationby'] = $operator;
                    $addedUi = add_user_info($db, $u, $ui) ? 'stored' : 'nothing to store';
                    unset($bi['billstatus'], $bi['lastbill'], $bi['nextbill']);
                    $bi['creationdate'] = $now; $bi['creationby'] = $operator;
                    $addedBi = add_user_billing_info($db, $u, $bi) ? 'stored' : 'nothing to store';
                    $uEnc = dalo_esc($u);
                    $successMsg = sprintf('Inserted new <strong>%s</strong>: <a href="mng-edit.php?username=%s" title="Edit">%s</a><ul style="color: black"><li><strong>attributes count</strong>: %d</li><li><strong>groups count</strong>: %d</li><li><strong>user info</strong>: %s</li><li><strong>billing info</strong>: %s</li></ul><strong>Welcome notification</strong>: <a target="_blank" href="include/common/notifications.php?action=preview">Preview</a>', $what, $uEnc, $uEnc, $ac, $gc, $addedUi, $addedBi)
                        . (strtolower($configValues['CONFIG_MAIL_ENABLED']) == 'yes' ? ' or <a href="include/common/notifications.php?action=email">Send</a>' : '');
                    $_SESSION['notification'] = ['username' => $s['username'], 'type' => 'user-welcome'];
                    $logAction .= "Successfully inserted new $what [$u] on page: ";
                });
            }
            return $s;
        },
        'form' => function (array $s): array {
            global $configValues, $valid_authTypes, $valid_passwordTypes, $failureMsg;
            $pwdType = strtolower($configValues['CONFIG_IFACE_PASSWORD_HIDDEN']) == 'yes' ? 'password' : 'text';
            $groups = get_groups(); array_unshift($groups, '');
            $f = isset($failureMsg);
            return [
                'tabs' => [
                    ['key' => 'AccountInfo', 'fieldsets' => [
                        ['title' => 'Common parameters', 'fields' => [
                            ['type' => 'select', 'name' => 'authType', 'caption' => 'Authentication Type', 'options' => $valid_authTypes, 'onchange' => 'switchAuthType()', 'selected_value' => $f ? $s['authType'] : ''],
                            ['type' => 'select', 'name' => 'groups[]', 'id' => 'groups', 'caption' => t('all', 'Group'), 'options' => $groups, 'multiple' => true, 'size' => 5, 'selected_value' => $f ? $s['groups'] : '', 'tooltipText' => t('Tooltip', 'groupTooltip')],
                        ]],
                        ['title' => 'Username/password info', 'id' => 'userAuth-fieldset', 'fields' => [
                            ['id' => 'username', 'name' => 'username', 'caption' => t('all', 'Username'), 'type' => 'text', 'random' => true, 'value' => $f ? $s['username'] : '', 'tooltipText' => t('Tooltip', 'usernameTooltip')],
                            ['id' => 'password', 'name' => 'password', 'caption' => t('all', 'Password'), 'type' => $pwdType, 'random' => true, 'tooltipText' => t('Tooltip', 'passwordTooltip')],
                            ['name' => 'passwordType', 'caption' => t('all', 'PasswordType'), 'options' => $valid_passwordTypes, 'type' => 'select', 'selected_value' => $f ? $s['passwordType'] : ''],
                        ]],
                        ['title' => 'MAC Address info', 'id' => 'macAuth-fieldset', 'fields' => [
                            ['name' => 'macaddress', 'caption' => t('all', 'MACAddress'), 'type' => 'text', 'value' => $f ? $s['macaddress'] : '', 'tooltipText' => t('Tooltip', 'macaddressTooltip'), 'pattern' => trim(MACADDR_REGEX, '/'), 'title' => 'you should provide a valid MAC address'],
                        ]],
                        ['title' => 'PIN code info', 'id' => 'pincodeAuth-fieldset', 'fields' => [
                            ['name' => 'pincode', 'caption' => t('all', 'PINCode'), 'type' => 'text', 'value' => $f ? $s['pincode'] : '', 'tooltipText' => t('Tooltip', 'pincodeTooltip'), 'random' => true],
                        ]],
                    ]],
                    ['key' => 'UserInfo', 'render' => function (): void { include dirname(__DIR__) . '/include/management/userinfo.php'; }],
                    ['key' => 'BillingInfo', 'render' => function (): void { include dirname(__DIR__) . '/include/management/userbillinfo.php'; }],
                    ['key' => 'Attributes', 'render' => function (): void { global $configValues, $valid_ops; include dirname(__DIR__) . '/include/management/attributes.php'; }],
                ],
            ];
        },
    ]);
}

function dalo_user_new_quick_page(): void {
    dalo_render_form_page([
        'intro' => 'mngnewquick.php', 'help' => 'mngnewquick', 'selectbox' => true,
        'extra_js' => ['static/js/productive_funcs.js'],
        'handler' => function (): array {
            global $configValues, $operator, $valid_passwordTypes, $failureMsg, $successMsg, $logAction;
            include_once dirname(__DIR__) . '/include/management/functions.php';
            $valid_passwordTypes = dalo_filter_password_types($valid_passwordTypes);
            $s = ['groups' => [], 'show_form' => true];
            if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
                _dalo_user_create_tx(function (PDO $db) use (&$s, $configValues, $operator, $valid_passwordTypes, &$failureMsg, &$successMsg, &$logAction): void {
                    $now = date('Y-m-d H:i:s');
                    $u = trim((string)($_POST['username'] ?? ''));
                    $pwd = trim((string)($_POST['password'] ?? ''));
                    $pType = in_array($_POST['passwordType'] ?? '', $valid_passwordTypes) ? $_POST['passwordType'] : '';
                    $s['groups'] = $_POST['groups'] ?? [];
                    $exp = $_POST['expiration'] ?? '';
                    if (!empty($exp)) { $exp = (new DateTime($exp))->format('d M Y'); }
                    [$ui, $bi, $portalOk] = dalo_extract_ui_bi_post($_POST, false);
                    dalo_create_name($u);
                    if (dalo_create_collision($db, $configValues, $u)) {
                        $failureMsg = 'user already exist in database: <b> ' . dalo_esc($u) . ' </b>';
                        $logAction .= "Failed adding new user already existing in database [$u] on page: ";
                        return;
                    }
                    if (!$portalOk) { $failureMsg = 'A portal password is required before portal access can be enabled'; $logAction .= 'Failed adding user because portal access requires a password on page: '; return; }
                    if ($u === '' || $pwd === '' || $pType === '') { $failureMsg = 'username, password and/or password type are empty or invalid'; $logAction .= "Failed adding (possible empty user/pass or invalid password type) new user [$u] on page: "; return; }
                    $inj = [$pType => [$pwd, 'check']];
                    foreach ([['maxallsession', 'Max-All-Session', 'check'], ['sessiontimeout', 'Session-Timeout', 'reply'], ['idletimeout', 'Idle-Timeout', 'reply'], ['simultaneoususe', 'Simultaneous-Use', 'check'], ['framedipaddress', 'Framed-IP-Address', 'reply']] as [$pk, $an, $tbl]) {
                        if (!empty($_POST[$pk])) { $inj[$an] = [$_POST[$pk], $tbl]; }
                    }
                    if ($exp) { $inj['Expiration'] = [$exp, 'check']; }
                    $i = 0;
                    foreach ($inj as $an => [$av, $tbl]) { $_POST['injected_attribute' . $i++] = [$an, $av, ':=', $tbl]; }
                    include_once __DIR__ . '/attributes.php';
                    $skip = ['username','password','passwordType','groups','maxallsession','expiration','sessiontimeout','idletimeout','simultaneoususe','framedipaddress','firstname','lastname','email','department','company','workphone','homephone','mobilephone','address','city','state','country','zip','notes','changeuserinfo','enableUserPortalLogin','portalLoginPassword','bi_contactperson','bi_company','bi_email','bi_phone','bi_address','bi_city','bi_state','bi_country','bi_zip','bi_paymentmethod','bi_cash','bi_creditcardname','bi_creditcardnumber','bi_creditcardverification','bi_creditcardtype','bi_creditcardexp','bi_notes','bi_changeuserbillinfo','csrf_token','submit'];
                    $ac = handleAttributes($db, $u, $skip);
                    $gc = insert_multiple_user_group_mappings($db, $u, $s['groups']);
                    $ui['creationdate'] = $now; $ui['creationby'] = $operator;
                    $addedUi = add_user_info($db, $u, $ui) ? 'stored' : 'nothing to store';
                    foreach (['postalinvoice','faxinvoice','emailinvoice','lead','coupon','ordertaker','billdue','nextinvoicedue'] as $k) { $bi[$k] = ''; }
                    unset($bi['billstatus'], $bi['lastbill'], $bi['nextbill']);
                    $bi['creationdate'] = $now; $bi['creationby'] = $operator;
                    $addedBi = add_user_billing_info($db, $u, $bi) ? 'stored' : 'nothing to store';
                    $uEnc = dalo_esc($u);
                    $successMsg = sprintf('Inserted new <strong>user</strong>: <a href="mng-edit.php?username=%s" title="Edit">%s</a><ul style="color: black"><li><strong>attributes count</strong>: %d</li><li><strong>groups count</strong>: %d</li><li><strong>user info</strong>: %s</li><li><strong>billing info</strong>: %s</li></ul>', $uEnc, $uEnc, $ac, $gc, $addedUi, $addedBi);
                    $logAction .= "Successfully inserted new user [$u] on page: ";
                });
            }
            return $s;
        },
        'form' => function (array $s): array {
            global $configValues, $valid_passwordTypes, $failureMsg;
            $pwdType = strtolower($configValues['CONFIG_IFACE_PASSWORD_HIDDEN']) == 'yes' ? 'password' : 'text';
            $groups = get_groups(); array_unshift($groups, '');
            $times = ['0' => 'calculate time', '1' => 'seconds', '60' => 'minutes', '3600' => 'hours', '86400' => 'days', '604800' => 'weeks', '2592000' => 'months (30 days)'];
            return [
                'no_submit' => true,
                'tabs' => [
                    ['key' => 'AccountInfo', 'fieldsets' => [
                        ['title' => t('title', 'AccountInfo'), 'fields' => [
                            ['id' => 'username', 'name' => 'username', 'caption' => t('all', 'Username'), 'type' => 'text', 'value' => '', 'random' => true, 'tooltipText' => t('Tooltip', 'usernameTooltip')],
                            ['id' => 'password', 'name' => 'password', 'caption' => t('all', 'Password'), 'type' => $pwdType, 'value' => '', 'random' => true, 'tooltipText' => t('Tooltip', 'passwordTooltip')],
                            ['name' => 'passwordType', 'caption' => t('all', 'PasswordType'), 'options' => $valid_passwordTypes, 'type' => 'select'],
                            ['type' => 'select', 'name' => 'groups[]', 'id' => 'groups', 'caption' => t('all', 'Group'), 'options' => $groups, 'multiple' => true, 'size' => 5, 'selected_value' => isset($failureMsg) ? $s['groups'] : '', 'tooltipText' => t('Tooltip', 'groupTooltip')],
                        ]],
                        ['title' => t('title', 'Attributes'), 'fields' => [
                            ['name' => 'csrf_token', 'type' => 'hidden', 'value' => dalo_csrf_token()],
                            ['name' => 'simultaneoususe', 'caption' => t('all', 'SimultaneousUse'), 'type' => 'number'],
                            ['name' => 'framedipaddress', 'caption' => t('all', 'FramedIPAddress'), 'type' => 'text', 'pattern' => trim(IP_REGEX, '/'), 'title' => 'you should provide a valid IP address'],
                            ['id' => 'expiration', 'name' => 'expiration', 'caption' => t('all', 'Expiration'), 'type' => 'date', 'min' => date('Y-m-d', strtotime('+1 day'))],
                        ], 'after_fields' => function () use ($times): void {
                            foreach ([['sessiontimeout', 'SessionTimeout'], ['idletimeout', 'IdleTimeout'], ['maxallsession', 'MaxAllSession']] as [$n, $c]) {
                                print_calculated_select(['id' => $n, 'name' => $n, 'caption' => t('all', $c), 'type' => 'number', 'options' => $times]);
                            }
                        }],
                    ]],
                    ['key' => 'UserInfo', 'render' => function (): void { include dirname(__DIR__) . '/include/management/userinfo.php'; }],
                    ['key' => 'BillingInfo', 'render' => function (): void { include dirname(__DIR__) . '/include/management/userbillinfo.php'; }],
                ],
                'after_fieldsets' => function (): void {
                    print_form_component(['type' => 'submit', 'name' => 'submit', 'value' => t('buttons', 'apply'),
                        'onclick' => 'javascript:small_window(document.newuser.username.value, document.newuser.password.value, document.newuser.maxallsession.value)']);
                },
            ];
        },
    ]);
}

function dalo_user_edit_page(): void {
    dalo_render_form_page([
        'intro' => 'mngedit.php', 'help' => 'mngedit', 'selectbox' => true,
        'extra_js' => ['static/js/productive_funcs.js', 'static/js/pages_common.js', 'static/js/request.js', 'static/js/dynamic_attributes.js'],
        'handler' => function (): array {
            global $configValues, $operator, $valid_ops, $failureMsg, $successMsg, $logAction;
            include_once dirname(__DIR__) . '/include/management/functions.php';
            require_once dirname(__DIR__, 2) . '/common/includes/pdo_connection.php';
            require_once __DIR__ . '/user_edit.php';
            $db = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
            $rawU = $isPost ? ($_POST['username'] ?? null) : ($_REQUEST['username'] ?? null);
            $u = is_string($rawU) ? trim($rawU) : '';
            if (!user_exists($db, $u)) { $u = ''; }
            $uEnc = $u !== '' ? dalo_esc($u) : '';

            if ($isPost) {
                if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; $logAction .= "$failureMsg on page: "; }
                else {
                    $groups = (isset($_POST['groups']) && is_array($_POST['groups'])) ? $_POST['groups'] : [];
                    $invalid = (isset($_POST['groups']) && !is_array($_POST['groups']) && $_POST['groups'] !== '');
                    foreach (['portalLoginPassword', 'planName', 'oldplanName', 'changeUserInfo', 'enableUserPortalLogin', 'bi_changeuserbillinfo'] as $n) {
                        if (isset($_POST[$n]) && !is_string($_POST[$n])) { $invalid = true; $_POST[$n] = ''; }
                    }
                    $hasPortal = user_portal_password_is_set($db, $u);
                    [$ui, $bi, $portalOk] = dalo_extract_ui_bi_post($_POST, $hasPortal);
                    if (!$portalOk) { $failureMsg = 'A portal password is required before portal access can be enabled.'; $logAction .= 'Failed updating user because portal access requires a password on page: '; }
                    $plan = trim((string)($_POST['planName'] ?? ''));
                    $oldPlan = trim((string)($_POST['oldplanName'] ?? ''));
                    if ($u !== '' && $portalOk && !$invalid) {
                        include_once __DIR__ . '/attributes.php';
                        $skip = ['username','submit','groups','planName','oldplanName','copycontact','firstname','lastname','email','department','company','workphone','homephone','mobilephone','address','city','state','country','zip','notes','changeUserInfo','bi_contactperson','bi_company','bi_email','bi_phone','bi_address','bi_city','bi_state','bi_country','bi_zip','bi_paymentmethod','bi_cash','bi_creditcardname','bi_creditcardnumber','bi_creditcardverification','bi_creditcardtype','bi_creditcardexp','bi_notes','bi_changeuserbillinfo','bi_lead','bi_coupon','bi_ordertaker','bi_billstatus','bi_lastbill','bi_nextbill','bi_nextinvoicedue','bi_billdue','bi_postalinvoice','bi_faxinvoice','bi_emailinvoice','bi_planname','portalLoginPassword','enableUserPortalLogin','csrf_token'];
                        $now = date('Y-m-d H:i:s');
                        unset($bi['billstatus'], $bi['lastbill'], $bi['nextbill']);
                        $bi['creationdate'] = $now; $bi['creationby'] = $operator;
                        try {
                            dalo_user_edit($db, $configValues, $u, $plan, $oldPlan, $groups, $_POST, $skip, $valid_ops, $ui, $bi, $now, $operator);
                            $successMsg = "Successfully updated user <strong>$uEnc</strong>";
                            $logAction .= "Successfully updated user $u on page: ";
                        } catch (Throwable $e) { $failureMsg = 'Unable to update user; no changes were saved'; $logAction .= "$failureMsg on page: "; }
                    } elseif ($u === '') { $failureMsg = 'You have specified an empty or invalid username'; $logAction .= 'empty or invalid username on page: '; }
                    elseif ($invalid) { $failureMsg = 'Invalid user edit input'; $logAction .= "$failureMsg on page: "; }
                }
            }

            $s = ['username' => $u, 'user_password' => '', 'ui' => [], 'bi' => [], 'head_js' => '', 'inline_js' => '', 'pdo' => null, 'del_attrs' => ['radcheck' => [], 'radreply' => []], 'csrf' => dalo_csrf_token()];
            if ($u === '') { $failureMsg = 'You have specified an empty or invalid username'; $db = null; }
            else {
                $s['pdo'] = $db;
                $pr = dalo_user_edit_read($db, $configValues, 'CONFIG_DB_TBL_RADCHECK', $u, 'value', "AND attribute LIKE '%-Password' ORDER BY id DESC LIMIT 1");
                $s['user_password'] = $pr ? $pr[0] : '';
                $uiCols = ['firstname','lastname','email','department','company','workphone','homephone','mobilephone','address','city','state','country','zip','notes','changeuserinfo','hasPortalLoginPassword','enableUserPortalLogin','creationdate','creationby','updatedate','updateby'];
                $uiRow = dalo_user_edit_read($db, $configValues, 'CONFIG_DB_TBL_DALOUSERINFO', $u, "firstname,lastname,email,department,company,workphone,homephone,mobilephone,address,city,state,country,zip,notes,changeuserinfo,(portalloginpassword IS NOT NULL AND portalloginpassword<>''),enableportallogin,creationdate,creationby,updatedate,updateby") ?: array_fill(0, 21, null);
                foreach ($uiCols as $i => $c) { $s['ui']['ui_' . $c] = $uiRow[$i]; }
                $biCols = ['planname','contactperson','company','email','phone','address','city','state','country','zip','paymentmethod','cash','creditcardname','creditcardnumber','creditcardverification','creditcardtype','creditcardexp','notes','changeuserbillinfo','lead','coupon','ordertaker','billstatus','lastbill','nextbill','nextinvoicedue','billdue','postalinvoice','faxinvoice','emailinvoice','creationdate','creationby','updatedate','updateby'];
                $biRow = dalo_user_edit_read($db, $configValues, 'CONFIG_DB_TBL_DALOUSERBILLINFO', $u, "planName,contactperson,company,email,phone,address,city,state,country,zip,paymentmethod,cash,creditcardname,creditcardnumber,creditcardverification,creditcardtype,creditcardexp,notes,changeuserbillinfo,`lead`,coupon,ordertaker,billstatus,lastbill,nextbill,nextinvoicedue,billdue,postalinvoice,faxinvoice,emailinvoice,creationdate,creationby,updatedate,updateby") ?: array_fill(0, 34, null);
                foreach ($biCols as $i => $c) { $s['bi']['bi_' . $c] = $biRow[$i]; }
                $uJs = json_encode($u, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
                $s['head_js'] = "var actionUsername={$uJs};function disableUser(){if(userActionPending)return false;if(confirm('You are about to disable this user account\\nDo you want to continue?')){userAction('userDisable',[actionUsername]);return true;}}function enableUser(){if(userActionPending)return false;if(confirm('You are about to enable this user account\\nDo you want to continue?')){userAction('userEnable',[actionUsername]);return true;}}";
                $s['inline_js'] = 'window.onload=function(){setupAccordion();userAction("checkDisabled",[actionUsername]);};';
            }
            $s['show_form'] = ($u !== '');
            if ($uEnc !== '') { $s['title_suffix'] = " :: $uEnc"; }
            $s['globals'] = ['username' => $u, 'edit_username' => $uEnc];
            return $s;
        },
        'form' => function (array $s): array {
            global $configValues;
            $pwdType = strtolower($configValues['CONFIG_IFACE_PASSWORD_HIDDEN']) == 'yes' ? 'password' : 'text';
            $plans = get_active_plans(); array_unshift($plans, '');
            $biPlan = $s['bi']['bi_planname'] ?? '';
            $delAttrs = ['radcheck' => [], 'radreply' => []];
            $renderRad = function (string $cfgKey, string $tblName, string $emptyMsg) use ($s, $pwdType, &$delAttrs): void {
                global $configValues;
                $rad = dalo_user_edit_table($configValues, $cfgKey);
                $dict = dalo_user_edit_table($configValues, 'CONFIG_DB_TBL_DALODICTIONARY');
                $st = $s['pdo']->prepare("SELECT rad.attribute,rad.op,rad.value,dd.type,dd.recommendedTooltip,rad.id FROM $rad AS rad LEFT JOIN $dict AS dd ON rad.attribute=dd.attribute AND dd.value IS NULL WHERE rad.username=:u ORDER BY rad.id ASC");
                $st->execute([':u' => $s['username']]);
                $rows = $st->fetchAll(PDO::FETCH_NUM);
                echo '<div class="container">';
                if (!$rows) { printf('<div class="alert alert-info" role="alert">%s</div>', $emptyMsg); }
                else {
                    foreach ($rows as $row) {
                        $rawId = (int)$row[5];
                        if (!isset($delAttrs[$tblName][$rawId])) { $delAttrs[$tblName][$rawId] = (string)($row[0] ?? ''); }
                        $r = array_map('dalo_esc', $row);
                        $name = sprintf('editValues_%s_%s[]', $tblName, $r[5]);
                        print_edit_attribute([
                            'onclick' => sprintf("document.getElementById('form-%d-%s').submit()", $r[5], $tblName),
                            'attribute' => $r[0], 'select_name' => $name, 'selected_option' => $r[1],
                            'id__attribute' => $r[5] . '__' . $r[0], 'type' => preg_match('/-Password$/', $r[0]) ? $pwdType : 'text',
                            'value' => $r[2], 'name' => $name, 'attr_type' => $r[3], 'attr_desc' => $r[4], 'table' => $tblName,
                        ]);
                    }
                    echo '<small class="mt-4 d-block">Notice that for supported password-like attributes, you can just specify a plaintext value. The system will take care of correctly hashing it.</small>';
                }
                echo '</div>';
            };
            return [
                'no_submit' => true,
                'before_tabs' => function (): void { echo '<div id="returnMessages"></div>'; },
                'tabs' => [
                    ['key' => 'AccountInfo', 'fieldsets' => [
                        ['title' => t('title', 'AccountInfo'), 'fields' => [
                            ['type' => 'hidden', 'name' => 'csrf_token', 'value' => $s['csrf']],
                            ['type' => 'hidden', 'name' => 'username', 'value' => dalo_esc($s['username'])],
                            ['name' => 'username_presentation', 'caption' => t('all', 'Username'), 'type' => 'text', 'value' => $s['username'], 'disabled' => true, 'tooltipText' => t('Tooltip', 'usernameTooltip')],
                            ['id' => 'password', 'name' => 'password', 'caption' => t('all', 'Password'), 'type' => $pwdType, 'value' => $s['user_password'], 'disabled' => true, 'tooltipText' => t('Tooltip', 'passwordTooltip')],
                            ['name' => 'oldplanName', 'type' => 'hidden', 'value' => $biPlan],
                            ['type' => 'select', 'name' => 'planName', 'caption' => t('all', 'PlanName'), 'tooltipText' => t('Tooltip', 'planNameTooltip'), 'options' => $plans, 'selected_value' => $biPlan],
                        ]],
                        ['title' => 'Actions', 'render' => function () use ($s): void {
                            $username = $s['username']; $user_password = $s['user_password'];
                            include dirname(__DIR__) . '/include/management/buttons.php';
                            echo '<div class="dropdown dropup"><button class="btn btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Actions</button><ul class="dropdown-menu">'
                               . '<li><a href="#" class="dropdown-item" name="enableUser-button" onclick="javascript:enableUser()">Enable User</a></li>'
                               . '<li><a href="#" class="dropdown-item" name="disableUser-button" onclick="javascript:disableUser()">Disable User</a></li></ul></div>';
                        }],
                    ]],
                    ['key' => 'RADIUSCheck', 'fieldsets' => [['title' => t('title', 'RADIUSCheck'), 'render' => fn() => $renderRad('CONFIG_DB_TBL_RADCHECK', 'radcheck', t('messages', 'noCheckAttributesForUser'))]]],
                    ['key' => 'RADIUSReply', 'fieldsets' => [['title' => t('title', 'RADIUSReply'), 'render' => fn() => $renderRad('CONFIG_DB_TBL_RADREPLY', 'radreply', t('messages', 'noReplyAttributesForUser'))]]],
                    ['key' => 'UserInfo', 'render' => function (array $st): void { extract($st['ui'], EXTR_SKIP); include dirname(__DIR__) . '/include/management/userinfo.php'; }],
                    ['key' => 'BillingInfo', 'render' => function (array $st): void { extract($st['bi'], EXTR_SKIP); include dirname(__DIR__) . '/include/management/userbillinfo.php'; }],
                    ['key' => 'Groups', 'render' => function (array $st): void { global $configValues; $username = $st['username']; $dbSocket = $st['pdo']; include dirname(__DIR__) . '/include/management/groups.php'; }],
                    ['key' => 'Attributes', 'render' => function (): void { global $configValues, $valid_ops; include dirname(__DIR__) . '/include/management/attributes.php'; }],
                    ['key' => 'OtherInfo', 'label' => 'Other Info', 'render' => function (array $st): void {
                        echo '<div class="accordion m-2" id="accordion-parent">';
                        require_once dirname(__DIR__, 2) . '/common/includes/user_reports.php';
                        userPlanInformation($st['username'], 1, $st['pdo']); userSubscriptionAnalysis($st['username'], 1, $st['pdo']); userConnectionStatus($st['username'], 1, $st['pdo']);
                        echo '</div>';
                    }],
                ],
                'after_fieldsets' => function (): void { print_form_component(['type' => 'submit', 'name' => 'submit', 'value' => t('buttons', 'apply')]); },
                'after_form' => function (array $st) use (&$delAttrs): void {
                    $uEnc = dalo_esc($st['username']);
                    foreach ($delAttrs as $tbl => $attrs) {
                        foreach ($attrs as $id => $attr) {
                            printf('<form id="form-%d-%s" style="display: none" method="POST" action="mng-del.php"><input type="hidden" name="username" value="%s"><input type="hidden" name="attribute" value="%d__%s"><input type="hidden" name="csrf_token" value="%s"><input type="hidden" name="tablename" value="%s"></form>',
                                $id, $tbl, $uEnc, $id, dalo_esc($attr), $st['csrf'], $tbl);
                        }
                    }
                },
            ];
        },
    ]);
}
