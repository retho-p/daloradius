<?php
/* Shared declarative handlers for billing plans, POS, invoices, and operators CRUD pairs. */
if (strpos($_SERVER['PHP_SELF'] ?? '', '/library/crud_forms_ext.php') !== false) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/page_engine.php';

function _dalo_read_plan_post(array $post, array $vTime, array $vPer, array $vSched): array {
    $keys = ['planName','planId','planType','planTimeType','planTimeBank','planTimeRefillCost','planBandwidthUp','planBandwidthDown',
             'planTrafficTotal','planTrafficDown','planTrafficUp','planTrafficRefillCost','planRecurring','planRecurringPeriod',
             'planRecurringBillingSchedule','planActive','planCost','planSetupCost','planTax','planCurrency','planGroup'];
    $invalid = false;
    $v = [];
    foreach ($keys as $k) {
        if (array_key_exists($k, $post) && !is_string($post[$k])) { $invalid = true; $v[$k] = ''; }
        else { $v[$k] = isset($post[$k]) ? trim((string)$post[$k]) : ''; }
    }
    $v['planTimeType'] = in_array($v['planTimeType'], $vTime) ? $v['planTimeType'] : $vTime[0];
    $v['planRecurring'] = in_array(strtolower($v['planRecurring']), ['yes', 'no'], true) ? strtolower($v['planRecurring']) : 'yes';
    $v['planRecurringPeriod'] = in_array($v['planRecurringPeriod'], $vPer) ? $v['planRecurringPeriod'] : $vPer[0];
    $v['planRecurringBillingSchedule'] = in_array($v['planRecurringBillingSchedule'], $vSched) ? $v['planRecurringBillingSchedule'] : $vSched[0];
    $v['planActive'] = in_array(strtolower($v['planActive']), ['yes', 'no'], true) ? strtolower($v['planActive']) : 'yes';
    $groups = [];
    if (array_key_exists('groups', $post)) {
        if (!is_array($post['groups'])) { $invalid = true; }
        else {
            foreach ($post['groups'] as $g) { if (!is_string($g)) { $invalid = true; $groups = []; break; } $groups[] = $g; }
        }
    }
    return [$v, $groups, $invalid];
}

function dalo_crud_plan(string $mode): void {
    $edit = ($mode === 'edit');
    dalo_render_form_page([
        'intro' => $edit ? 'billplansedit.php' : 'billplansnew.php',
        'help' => $edit ? 'billplansedit' : 'billplansnew',
        'selectbox' => true,
        'handler' => function () use ($edit): array {
            global $configValues, $operator, $valid_planTimeTypes, $valid_planRecurringPeriods, $valid_planRecurringBillingSchedules,
                   $failureMsg, $successMsg, $logAction, $logDebugSQL;
            require_once dirname(__DIR__, 2) . '/common/includes/pdo_connection.php';
            require_once __DIR__ . ($edit ? '/plan_edit.php' : '/plan_create.php');
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
            [$vals, $groups, $invalid] = _dalo_read_plan_post($isPost ? $_POST : [], $valid_planTimeTypes, $valid_planRecurringPeriods, $valid_planRecurringBillingSchedules);

            if (!$edit) {
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; $logAction .= "$failureMsg on page: "; }
                    elseif ($invalid || empty($vals['planName'])) { $failureMsg = 'The plan name or another submitted field is empty or invalid'; $logAction .= "$failureMsg on page: "; }
                    else {
                        try {
                            $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                            $cnt = dalo_create_billing_plan($pdo, $configValues, $vals, dalo_plan_profiles_from_post($groups), date('Y-m-d H:i:s'), $operator);
                            $fmt = 'A new %s named %s has been successfully added to database. %d %s have been associated to this %s';
                            $successMsg = sprintf($fmt . ' [<a href="bill-plans-edit.php?planName=%s" title="Edit">Edit</a>]', t('all', 'PlanName'), dalo_esc($vals['planName']), $cnt, t('title', 'Profiles'), t('all', 'PlanName'), urlencode($vals['planName']));
                            $logAction .= sprintf("$fmt on page: ", t('all', 'PlanName'), $vals['planName'], $cnt, t('title', 'Profiles'), t('all', 'PlanName'));
                        } catch (DomainException $e) { $failureMsg = sprintf("A plan with the chosen '%s' already exists in the database", t('all', 'PlanName')); $logAction .= "$failureMsg on page: "; }
                        catch (InvalidArgumentException $e) { $failureMsg = 'Invalid plan or profile selection'; $logAction .= "$failureMsg on page: "; }
                        catch (Throwable $e) { $failureMsg = 'Failed to insert a new plan and its profiles'; $logAction .= "$failureMsg on page: "; }
                    }
                }
                return array_merge($vals, ['selected_groups' => isset($failureMsg) ? $groups : '']);
            }

            require_once __DIR__ . '/catalog_reads_pdo.php';
            $src = $isPost ? $_POST : $_GET;
            $planName = isset($src['planName']) && is_string($src['planName']) ? trim($src['planName']) : '';
            $pdo = null;
            try {
                dalo_catalog_read_inputs($src, ['planName']);
                $pdo = dalo_catalog_read_open($configValues);
                $tbl = dalo_read_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOBILLINGPLANS');
                if ((int)dalo_catalog_read_rows($pdo, "SELECT COUNT(DISTINCT(planName)) FROM $tbl WHERE planName=:p", [':p' => $planName])[0][0] !== 1) { $planName = ''; }
            } catch (Throwable $e) { dalo_catalog_read_failure($e); $planName = ''; $invalid = true; }
            finally { $pdo = null; }
            $enc = $planName !== '' ? dalo_esc($planName) : '';

            if ($isPost) {
                if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; $logAction .= "$failureMsg on page: "; }
                elseif ($invalid || $planName === '') { $failureMsg = sprintf("The required field '%s' is empty or invalid", t('all', 'PlanName')); $logAction .= "$failureMsg on page: "; }
                else {
                    try {
                        $epdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                        $editVals = $vals; unset($editVals['planName']);
                        $cnt = dalo_edit_billing_plan($epdo, $configValues, $planName, $editVals, dalo_plan_profiles_from_post($groups), date('Y-m-d H:i:s'), $operator);
                        $fmt = 'The %s named %s has been successfully updated. There are %d %s associated to it';
                        $successMsg = sprintf($fmt, t('all', 'PlanName'), $enc, $cnt, t('title', 'Profiles'));
                        $logAction .= sprintf("$fmt on page: ", t('all', 'PlanName'), $planName, $cnt, t('title', 'Profiles'));
                    } catch (InvalidArgumentException $e) { $failureMsg = 'Invalid plan or profile selection'; $logAction .= "$failureMsg on page: "; }
                    catch (DomainException $e) { $failureMsg = 'The selected plan no longer exists'; $logAction .= "$failureMsg on page: "; }
                    catch (Throwable $e) { $failureMsg = 'Failed to update the plan and its profiles'; $logAction .= "$failureMsg on page: "; }
                }
            }
            $s = array_merge($vals, ['planName' => $planName, 'selected_groups' => []]);
            if ($planName === '') {
                if (!isset($failureMsg)) { $failureMsg = sprintf("The required field '%s' is empty or invalid", t('all', 'PlanName')); }
                $logAction .= "$failureMsg on page: ";
            } else {
                try {
                    $pdo = dalo_catalog_read_open($configValues);
                    $cols = ['planId','planType','planTimeBank','planTimeType','planTimeRefillCost','planBandwidthUp','planBandwidthDown',
                             'planTrafficTotal','planTrafficUp','planTrafficDown','planTrafficRefillCost','planRecurring','planRecurringPeriod',
                             'planRecurringBillingSchedule','planCost','planSetupCost','planTax','planCurrency','planGroup','planActive',
                             'creationdate','creationby','updatedate','updateby'];
                    $sql = 'SELECT ' . implode(', ', $cols) . ' FROM ' . dalo_read_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOBILLINGPLANS') . ' WHERE planName=:p';
                    $rows = dalo_catalog_read_rows($pdo, $sql, [':p' => $planName]);
                    $logDebugSQL .= "$sql;\n";
                    if (!isset($rows[0])) { throw new DomainException('Plan no longer exists'); }
                    foreach ($cols as $i => $c) { $s[$c] = $rows[0][$i]; }
                    $ptbl = dalo_read_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOBILLINGPLANSPROFILES');
                    $s['selected_groups'] = array_map(fn($r) => (string)$r[0], dalo_catalog_read_rows($pdo, "SELECT DISTINCT(profile_name) FROM $ptbl WHERE plan_name=:p", [':p' => $planName]));
                } catch (Throwable $e) { dalo_catalog_read_failure($e); $s['planName'] = ''; $s['selected_groups'] = []; }
                finally { $pdo = null; }
            }
            $s['show_form'] = ($s['planName'] !== '');
            if ($enc !== '') { $s['title_suffix'] = " :: $enc"; }
            $s['globals'] = ['planName' => $s['planName'], 'edit_planname' => $enc];
            return $s;
        },
        'form' => function (array $s) use ($edit): array {
            global $valid_planTypes, $valid_planRecurringPeriods, $valid_planRecurringBillingSchedules, $valid_planCurrencys, $valid_planTimeTypes;
            $tField = fn(string $n, string $cap, string $tip) => ['name' => $n, 'type' => 'text', 'caption' => t('all', $cap), 'value' => $s[$n] ?? '', 'tooltipText' => t('Tooltip', $tip)];
            $tab0 = [[
                'title' => t('title', 'PlanInfo'),
                'fields' => [
                    ['name' => $edit ? 'planName-presentation' : 'planName', 'type' => 'text', 'caption' => t('all', 'PlanName'), 'value' => $s['planName'], 'disabled' => $edit, 'required' => !$edit, 'tooltipText' => t('Tooltip', 'planNameTooltip')],
                    $tField('planId', 'PlanId', 'planIdTooltip'),
                    ['name' => 'planType', 'type' => 'select', 'caption' => t('all', 'PlanType'), 'options' => $valid_planTypes, 'selected_value' => $s['planType'], 'tooltipText' => t('Tooltip', 'planTimeTypeTooltip')],
                    ['name' => 'planRecurring', 'type' => 'select', 'caption' => t('all', 'PlanRecurring'), 'options' => ['yes', 'no'], 'selected_value' => $s['planRecurring'], 'tooltipText' => t('Tooltip', 'planRecurringTooltip')],
                    ['name' => 'planActive', 'type' => 'select', 'caption' => t('all', 'PlanActive'), 'options' => ['yes', 'no'], 'selected_value' => $s['planActive']],
                    ['name' => 'planRecurringPeriod', 'type' => 'select', 'caption' => t('all', 'PlanRecurringPeriod'), 'options' => $valid_planRecurringPeriods, 'selected_value' => $s['planRecurringPeriod'], 'tooltipText' => t('Tooltip', 'planRecurringPeriodTooltip')],
                    ['name' => 'planRecurringBillingSchedule', 'type' => 'select', 'caption' => t('all', 'planRecurringBillingSchedule'), 'options' => $valid_planRecurringBillingSchedules, 'selected_value' => $s['planRecurringBillingSchedule'], 'tooltipText' => t('Tooltip', 'planRecurringBillingScheduleTooltip')],
                    $tField('planCost', 'PlanCost', 'planCostTooltip'),
                    $tField('planSetupCost', 'PlanSetupCost', 'planSetupCostTooltip'),
                    $tField('planTax', 'PlanTax', 'planTaxTooltip'),
                    ['name' => 'planCurrency', 'type' => 'select', 'caption' => t('all', 'PlanCurrency'), 'options' => $valid_planCurrencys, 'selected_value' => $s['planCurrency'], 'tooltipText' => t('Tooltip', 'planCurrencyTooltip')],
                ],
            ]];
            if ($edit) { $tab0[] = dalo_audit_fieldset($s); }
            $groups = get_groups(); array_unshift($groups, '');
            return [
                'tabs' => [
                    ['key' => 'PlanInfo', 'fieldsets' => $tab0],
                    ['key' => 'TimeSettings', 'fieldsets' => [[
                        'title' => t('title', 'TimeSettings'),
                        'fields' => [
                            ['name' => 'planTimeType', 'type' => 'select', 'caption' => t('all', 'PlanTimeType'), 'options' => $valid_planTimeTypes, 'selected_value' => $s['planTimeType'], 'tooltipText' => t('Tooltip', 'planTimeTypeTooltip')],
                            $tField('planTimeBank', 'PlanTimeBank', 'planTimeBankTooltip'),
                            $tField('planTimeRefillCost', 'PlanTimeRefillCost', 'planTimeRefillCostTooltip'),
                        ],
                    ]]],
                    ['key' => 'BandwidthSettings', 'fieldsets' => [[
                        'title' => t('title', 'PlanInfo'),
                        'fields' => [
                            $tField('planBandwidthUp', 'PlanBandwidthUp', 'planBandwidthUpTooltip'),
                            $tField('planBandwidthDown', 'PlanBandwidthDown', 'planBandwidthDownTooltip'),
                            $tField('planTrafficTotal', 'PlanTrafficTotal', 'planTrafficTotalTooltip'),
                            $tField('planTrafficUp', 'PlanTrafficUp', 'planTrafficUpTooltip'),
                            $tField('planTrafficDown', 'PlanTrafficDown', 'planTrafficDownTooltip'),
                            $tField('planTrafficRefillCost', 'PlanTrafficRefillCost', 'planTrafficRefillCostTooltip'),
                        ],
                    ]]],
                    ['key' => 'Profiles', 'fieldsets' => [[
                        'title' => t('title', 'Profiles'),
                        'fields' => [['type' => 'select', 'name' => 'groups[]', 'id' => 'groups', 'caption' => t('all', 'Profile'), 'options' => $groups, 'multiple' => true, 'size' => 5, 'selected_value' => $s['selected_groups'], 'tooltipText' => t('Tooltip', 'groupTooltip')]],
                    ]]],
                ],
                'hidden' => $edit ? ['planName' => $s['planName']] : [],
            ];
        },
    ]);
}

function dalo_extract_ui_bi_post(array $post, bool $hasExistingPortalPwd = false): array {
    $uiKeys = ['firstname','lastname','email','department','company','workphone','homephone','mobilephone','address','city','state','country','zip','notes'];
    $biKeys = ['contactperson','company','email','phone','address','city','state','country','zip','postalinvoice','faxinvoice','emailinvoice',
               'paymentmethod','cash','creditcardname','creditcardnumber','creditcardverification','creditcardtype','creditcardexp',
               'lead','coupon','ordertaker','notes','billstatus','lastbill','nextbill','nextinvoicedue','billdue'];
    $ui = []; $bi = [];
    foreach ($uiKeys as $k) { $ui[$k] = (isset($post[$k]) && is_string($post[$k])) ? $post[$k] : ''; }
    foreach ($biKeys as $k) { $bi[$k] = (isset($post['bi_' . $k]) && is_string($post['bi_' . $k])) ? $post['bi_' . $k] : ''; }
    $pwd = (isset($post['portalLoginPassword']) && dalo_portal_password_is_acceptable($post['portalLoginPassword'])) ? trim($post['portalLoginPassword']) : '';
    $avail = $hasExistingPortalPwd || dalo_portal_password_is_present($pwd);
    $ui['portalloginpassword'] = $pwd;
    $ui['changeuserinfo'] = ($avail && ($post['changeUserInfo'] ?? '') === '1') ? '1' : '0';
    $ui['enableportallogin'] = ($avail && ($post['enableUserPortalLogin'] ?? '') === '1') ? '1' : '0';
    $bi['changeuserbillinfo'] = ($avail && ($post['bi_changeuserbillinfo'] ?? '') === '1') ? '1' : '0';
    return [$ui, $bi, dalo_portal_access_is_valid($post, $hasExistingPortalPwd)];
}

function dalo_crud_pos(string $mode): void {
    $edit = ($mode === 'edit');
    dalo_render_form_page([
        'intro' => $edit ? 'billposedit.php' : 'billposnew.php',
        'help' => $edit ? 'billposedit' : 'billposnew',
        'selectbox' => true,
        'extra_js' => $edit ? ['static/js/productive_funcs.js', 'static/js/pages_common.js'] : ['static/js/productive_funcs.js'],
        'handler' => function () use ($edit): array {
            global $configValues, $operator, $valid_passwordTypes, $valid_ops, $failureMsg, $successMsg, $logAction, $logDebugSQL;
            include_once dirname(__DIR__) . '/include/management/functions.php';
            require_once dirname(__DIR__, 2) . '/common/includes/pdo_connection.php';
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';

            if (!$edit) {
                require_once __DIR__ . '/attributes.php';
                require_once __DIR__ . '/pos_provision.php';
                $valid_passwordTypes = dalo_filter_password_types($valid_passwordTypes);
                $invalid = false;
                if ($isPost) {
                    foreach (['address','bi_address','bi_billdue','bi_billstatus','bi_cash','bi_changeuserbillinfo','bi_city','bi_company','bi_contactperson','bi_country','bi_coupon','bi_creditcardexp','bi_creditcardname','bi_creditcardnumber','bi_creditcardtype','bi_creditcardverification','bi_email','bi_emailinvoice','bi_faxinvoice','bi_lastbill','bi_lead','bi_nextbill','bi_nextinvoicedue','bi_notes','bi_ordertaker','bi_paymentmethod','bi_phone','bi_postalinvoice','bi_state','bi_zip','changeUserInfo','city','company','country','department','email','enableUserPortalLogin','firstname','homephone','lastname','mobilephone','notes','password','passwordType','planName','portalLoginPassword','state','username','workphone','zip'] as $f) {
                        if (isset($_POST[$f]) && !is_string($_POST[$f])) { $invalid = true; $_POST[$f] = ''; }
                    }
                    if (isset($_POST['profiles']) && !is_array($_POST['profiles'])) { $invalid = true; $_POST['profiles'] = []; }
                }
                $u = isset($_POST['username']) ? trim(str_replace('%', '', $_POST['username'])) : '';
                $pwd = isset($_POST['password']) ? trim($_POST['password']) : '';
                $pType = (isset($_POST['passwordType']) && in_array($_POST['passwordType'], $valid_passwordTypes)) ? $_POST['passwordType'] : '';
                $profs = $_POST['profiles'] ?? [];
                $plan = isset($_POST['planName']) ? trim($_POST['planName']) : '';
                [$ui, $bi, $portalOk] = dalo_extract_ui_bi_post($_POST, false);
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; $logAction .= "$failureMsg on page: "; }
                    elseif ($invalid || !$portalOk || $u === '' || $pwd === '' || $pType === '') {
                        $failureMsg = 'Username, password, password type or submitted field is invalid';
                        $logAction .= 'Failed adding POS user with invalid input on page: ';
                    } else {
                        $now = date('Y-m-d H:i:s');
                        $_POST['injected_attribute'] = [$pType, $pwd, ':=', 'check'];
                        $skip = ['username','password','passwordType','profiles','planName','macaddress','pincode','submit','firstname','lastname','email','department','company','workphone','homephone','mobilephone','address','city','state','country','zip','notes','bi_contactperson','bi_company','bi_email','bi_phone','bi_address','bi_city','bi_state','bi_country','bi_zip','bi_paymentmethod','bi_cash','bi_creditcardname','bi_creditcardnumber','bi_creditcardverification','bi_creditcardtype','bi_creditcardexp','bi_notes','bi_lead','bi_coupon','bi_ordertaker','bi_billstatus','bi_lastbill','bi_nextbill','bi_nextinvoicedue','bi_billdue','bi_postalinvoice','bi_faxinvoice','bi_emailinvoice','bi_changeuserbillinfo','changeUserInfo','copycontact','portalLoginPassword','enableUserPortalLogin','csrf_token'];
                        $ui['creationdate'] = $now; $ui['creationby'] = $operator;
                        try {
                            $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                            [$ac, $gc] = dalo_pos_provision($pdo, $configValues, $u, $plan, dalo_plan_profiles_from_post($profs), dalo_pos_attributes_from_post($_POST, $skip, $valid_ops), $ui, $bi, $now, $operator);
                            $uEnc = dalo_esc($u);
                            $successMsg = sprintf('Inserted new user <strong>%s</strong>: <a href="bill-pos-edit.php?username=%s" title="Edit">%s</a><ul style="color: black"><li><strong>attributes count</strong>: %d</li><li><strong>groups count</strong>: %d</li><li><strong>user info</strong>: stored</li></ul><strong>Welcome notification</strong>: <a target="_blank" href="include/common/notifications.php?action=preview">Preview</a>', $uEnc, $uEnc, urlencode($uEnc), $ac, $gc)
                                . (strtolower($configValues['CONFIG_MAIL_ENABLED']) == 'yes' ? ' or <a href="include/common/notifications.php?action=email">Send</a>' : '');
                            $_SESSION['notification'] = ['username' => $u, 'type' => 'user-welcome'];
                            $logAction .= "Successfully inserted new user [$u] on page: ";
                        } catch (DomainException $e) { $failureMsg = 'User already exists in database'; $logAction .= 'Failed adding existing POS user on page: '; }
                        catch (InvalidArgumentException $e) { $failureMsg = 'Invalid user, plan, profile or attribute'; $logAction .= 'Failed adding POS user with invalid selection on page: '; }
                        catch (Throwable $e) { $failureMsg = 'Failed to provision user and billing records'; $logAction .= 'Failed adding POS user on page: '; }
                    }
                }
                return ['username' => $u, 'passwordType' => $pType, 'planName' => $plan, 'profiles' => $profs];
            }

            require_once __DIR__ . '/catalog_reads_pdo.php';
            require_once __DIR__ . '/pos_update.php';
            $src = $isPost ? $_POST : $_GET;
            $u = is_string($src['username'] ?? null) ? trim($src['username']) : '';
            $hasPortal = false; $pdo = null;
            try {
                dalo_catalog_read_inputs($src, ['username']);
                $pdo = dalo_catalog_read_open($configValues);
                $tRc = dalo_read_table($pdo, $configValues, 'CONFIG_DB_TBL_RADCHECK');
                if ((int)dalo_catalog_read_rows($pdo, "SELECT COUNT(DISTINCT(username)) FROM $tRc WHERE username=:u", [':u' => $u])[0][0] <= 0) { $u = ''; }
                $tUi = dalo_read_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOUSERINFO');
                $hasPortal = (int)dalo_catalog_read_rows($pdo, "SELECT COUNT(id) FROM $tUi WHERE username=:u AND portalloginpassword IS NOT NULL AND portalloginpassword<>''", [':u' => $u])[0][0] === 1;
            } catch (Throwable $e) { dalo_catalog_read_failure($e); $u = ''; }
            finally { $pdo = null; }

            $reassign = '';
            if ($isPost) {
                if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; $logAction .= "$failureMsg on page: "; }
                else {
                    $plan = is_string($_POST['planName'] ?? null) ? trim($_POST['planName']) : ($_POST['planName'] ?? '');
                    $oldPlan = is_string($_POST['oldplanName'] ?? null) ? trim($_POST['oldplanName']) : ($_POST['oldplanName'] ?? '');
                    $reassignIn = $_POST['reassignplanprofiles'] ?? '';
                    $reassign = is_string($reassignIn) ? $reassignIn : '';
                    $groups = (isset($_POST['groups']) && is_array($_POST['groups'])) ? $_POST['groups'] : [];
                    [$ui, $bi, $portalOk] = dalo_extract_ui_bi_post($_POST, $hasPortal);
                    if (!$portalOk) { $failureMsg = 'A portal password is required before portal access can be enabled.'; $logAction .= 'Failed updating user because portal access requires a password on page: '; }
                    elseif ($u !== '') {
                        unset($bi['lastbill'], $bi['nextbill']);
                        try {
                            if (!is_string($plan) || !is_string($oldPlan) || !is_string($reassignIn)) { throw new InvalidArgumentException('Invalid POS edit request'); }
                            $epdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                            dalo_pos_update($epdo, $configValues, $u, $plan, $reassign === '1', $groups, $ui, $bi, date('Y-m-d H:i:s'), $operator);
                            $successMsg = 'Updated user information';
                            $logAction .= 'Updated POS user on page: ';
                            $logDebugSQL .= "POS user, billing and profile update (PDO transaction);\n";
                        } catch (Throwable $e) {
                            $failureMsg = 'Failed to update user information'; $logAction .= 'Failed POS user update on page: ';
                            error_log('POS edit failed (' . get_class($e) . ')');
                        }
                    }
                }
            }

            $s = ['username' => $u, 'reassign' => $reassign, 'user_password' => '', 'user_id' => '', 'ui' => [], 'bi' => [], 'head_js' => '', 'inline_js' => ''];
            if ($u === '') { if (!isset($failureMsg)) { $failureMsg = 'You have specified an empty or invalid username'; } }
            else {
                try {
                    $pdo = dalo_catalog_read_open($configValues);
                    $s['user_password'] = dalo_catalog_read_rows($pdo, "SELECT value FROM " . dalo_read_table($pdo, $configValues, 'CONFIG_DB_TBL_RADCHECK') . " WHERE username=:u AND attribute LIKE '%-Password' ORDER BY id DESC LIMIT 1", [':u' => $u])[0][0] ?? '';
                    $uiCols = ['firstname','lastname','email','department','company','workphone','homephone','mobilephone','address','city','state','country','zip','notes','changeuserinfo','hasPortalLoginPassword','enableUserPortalLogin','creationdate','creationby','updatedate','updateby'];
                    $uiRow = dalo_catalog_read_rows($pdo, "SELECT firstname,lastname,email,department,company,workphone,homephone,mobilephone,address,city,state,country,zip,notes,changeuserinfo,(portalloginpassword IS NOT NULL AND portalloginpassword<>''),enableportallogin,creationdate,creationby,updatedate,updateby FROM " . dalo_read_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOUSERINFO') . ' WHERE username=:u', [':u' => $u])[0] ?? array_fill(0, 21, '');
                    foreach ($uiCols as $i => $c) { $s['ui']['ui_' . $c] = $uiRow[$i]; }
                    $biCols = ['id','planname','contactperson','company','email','phone','address','city','state','country','zip','paymentmethod','cash','creditcardname','creditcardnumber','creditcardverification','creditcardtype','creditcardexp','notes','changeuserbillinfo','lead','coupon','ordertaker','billstatus','lastbill','nextbill','nextinvoicedue','billdue','postalinvoice','faxinvoice','emailinvoice','creationdate','creationby','updatedate','updateby'];
                    $biRow = dalo_catalog_read_rows($pdo, "SELECT id,planName,contactperson,company,email,phone,address,city,state,country,zip,paymentmethod,cash,creditcardname,creditcardnumber,creditcardverification,creditcardtype,creditcardexp,notes,changeuserbillinfo,`lead`,coupon,ordertaker,billstatus,lastbill,nextbill,nextinvoicedue,billdue,postalinvoice,faxinvoice,emailinvoice,creationdate,creationby,updatedate,updateby FROM " . dalo_read_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOUSERBILLINFO') . ' WHERE username=:u', [':u' => $u])[0] ?? array_fill(0, 35, '');
                    $s['user_id'] = $biRow[0];
                    for ($i = 1; $i < count($biCols); $i++) { $s['bi']['bi_' . $biCols[$i]] = $biRow[$i]; }
                    $uJs = json_encode($u, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
                    $s['head_js'] = "var actionUsername={$uJs};function _uAct(a,m){if(userActionPending)return false;if(confirm(m)){userAction(a,[actionUsername]);return true;}}"
                        . "function disableUser(){return _uAct('userDisable','You are about to disable this user account\\nDo you want to continue?');}"
                        . "function enableUser(){return _uAct('userEnable','You are about to enable this user account\\nDo you want to continue?');}"
                        . "function refillSessionTime(){return _uAct('refillSessionTime','You are about to refill session time for this user account\\nDo you want to continue?\\n\\nSuch action will also bill the user if set so in the plant the user is associated with!');}"
                        . "function refillSessionTraffic(){return _uAct('refillSessionTraffic','You are about to refill session traffic for this user account\\nDo you want to continue?\\n\\nSuch action will also bill the user if set so in the plant the user is associated with!');}";
                    $s['inline_js'] = 'window.onload=function(){setupAccordion();userAction("checkDisabled",[actionUsername]);};';
                } catch (Throwable $e) { dalo_catalog_read_failure($e); $s['username'] = ''; $s['head_js'] = ''; }
                finally { $pdo = null; }
            }
            $uEnc = $s['username'] !== '' ? dalo_esc($s['username']) : '';
            $s['show_form'] = ($s['username'] !== '');
            if ($uEnc !== '') { $s['title_suffix'] = " :: $uEnc"; }
            $s['globals'] = ['username' => $s['username'], 'edit_username' => $uEnc];
            return $s;
        },
        'form' => function (array $s) use ($edit): array {
            global $configValues, $valid_passwordTypes, $failureMsg;
            $pwdType = strtolower($configValues['CONFIG_IFACE_PASSWORD_HIDDEN']) == 'yes' ? 'password' : 'text';
            $plans = get_active_plans(); array_unshift($plans, '');
            if (!$edit) {
                $groups = get_groups(); array_unshift($groups, '');
                return [
                    'tabs' => [
                        ['key' => 'AccountInfo', 'fieldsets' => [[
                            'title' => t('title', 'AccountInfo'),
                            'fields' => [
                                ['name' => 'username', 'caption' => t('all', 'Username'), 'type' => 'text', 'value' => isset($failureMsg) ? $s['username'] : '', 'random' => true, 'tooltipText' => t('Tooltip', 'usernameTooltip')],
                                ['name' => 'password', 'caption' => t('all', 'Password'), 'type' => $pwdType, 'value' => '', 'random' => true, 'tooltipText' => t('Tooltip', 'passwordTooltip')],
                                ['name' => 'passwordType', 'caption' => t('all', 'PasswordType'), 'type' => 'select', 'options' => $valid_passwordTypes, 'selected_value' => isset($failureMsg) ? $s['passwordType'] : ''],
                                ['name' => 'planName', 'caption' => t('all', 'PlanName'), 'type' => 'select', 'options' => $plans, 'selected_value' => isset($failureMsg) ? $s['planName'] : '', 'tooltipText' => t('Tooltip', 'planNameTooltip')],
                                ['name' => 'profiles[]', 'id' => 'profiles', 'caption' => t('all', 'Profile'), 'type' => 'select', 'options' => $groups, 'multiple' => true, 'size' => 5, 'selected_value' => isset($failureMsg) ? $s['profiles'] : '', 'tooltipText' => t('Tooltip', 'groupTooltip')],
                            ],
                        ]]],
                        ['key' => 'UserInfo', 'render' => function (): void { include dirname(__DIR__) . '/include/management/userinfo.php'; }],
                        ['key' => 'BillingInfo', 'render' => function (): void { include dirname(__DIR__) . '/include/management/userbillinfo.php'; }],
                    ],
                ];
            }
            $biPlan = $s['bi']['bi_planname'] ?? '';
            return [
                'before_tabs' => function (): void { echo '<div id="returnMessages"></div>'; },
                'tabs' => [
                    ['key' => 'AccountInfo', 'fieldsets' => [[
                        'title' => t('title', 'AccountInfo'),
                        'fields' => [
                            ['name' => 'username_presentation', 'caption' => t('all', 'Username'), 'type' => 'text', 'value' => $s['username'], 'disabled' => true, 'tooltipText' => t('Tooltip', 'usernameTooltip')],
                            ['id' => 'password', 'name' => 'password', 'caption' => t('all', 'Password'), 'type' => $pwdType, 'value' => $s['user_password'], 'disabled' => true, 'tooltipText' => t('Tooltip', 'passwordTooltip')],
                            ['name' => 'planName', 'caption' => t('all', 'PlanName'), 'type' => 'select', 'options' => $plans, 'selected_value' => $biPlan, 'tooltipText' => t('Tooltip', 'planNameTooltip')],
                            ['name' => 'reassignplanprofiles', 'caption' => t('button', 'ReAssignPlanProfiles'), 'type' => 'checkbox', 'value' => $s['reassign'], 'tooltipText' => t('Tooltip', 'reassignplanprofiles')],
                        ],
                        'after_fields' => function (): void {
                            echo '<div class="dropdown dropup"><button class="btn btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Actions</button><ul class="dropdown-menu">';
                            foreach ([['refillSessionTime', 'Refill Session Time'], ['refillSessionTraffic', 'Refill Session Traffic'], ['enableUser', 'Enable User'], ['disableUser', 'Disable User']] as [$fn, $lbl]) {
                                printf('<li><a href="#" class="dropdown-item" name="%s-button" onclick="javascript:%s()">%s</a></li>', $fn, $fn, $lbl);
                            }
                            echo '</ul></div>';
                        },
                    ]]],
                    ['key' => 'UserInfo', 'render' => function (array $st): void { extract($st['ui'], EXTR_SKIP); include dirname(__DIR__) . '/include/management/userinfo.php'; }],
                    ['key' => 'BillingInfo', 'render' => function (array $st): void { extract($st['bi'], EXTR_SKIP); include dirname(__DIR__) . '/include/management/userbillinfo.php'; }],
                    ['key' => 'Profiles', 'render' => function (array $st): void {
                        global $configValues;
                        $username = $st['username']; $groupTerminology = 'Profile'; $groupTerminologyPriority = 'ProfilePriority'; $dbSocket = null;
                        ob_start();
                        try { $dbSocket = dalo_catalog_read_open($configValues); include dirname(__DIR__) . '/include/management/groups.php'; ob_end_flush(); }
                        catch (Throwable $e) { ob_end_clean(); dalo_catalog_read_failure($e); include dirname(__DIR__, 2) . '/common/includes/action_messages.php'; }
                        finally { $dbSocket = null; }
                    }],
                    ['key' => 'Invoices', 'render' => function (array $st): void {
                        if ($st['user_id']) { include_once dirname(__DIR__) . '/include/management/userBilling.php'; userInvoicesStatus($st['user_id'], 1); }
                    }],
                    ['key' => 'OtherInfo', 'label' => 'Other Info', 'render' => function (array $st): void {
                        echo '<div class="accordion m-2" id="accordion-parent">';
                        require_once dirname(__DIR__, 2) . '/common/includes/user_reports.php';
                        userPlanInformation($st['username'], 1); userSubscriptionAnalysis($st['username'], 1); userConnectionStatus($st['username'], 1);
                        echo '</div>';
                    }],
                ],
                'hidden' => ['username' => dalo_esc($s['username']), 'oldplanName' => $biPlan],
            ];
        },
    ]);
}

function dalo_crud_invoice(string $mode): void {
    $edit = ($mode === 'edit');
    dalo_render_form_page([
        'intro' => $edit ? 'billinvoiceedit.php' : 'billinvoicenew.php',
        'help' => $edit ? 'billinvoiceedit' : 'billinvoicenew',
        'selectbox' => !$edit,
        'back_link' => !$edit,
        'handler' => function () use ($edit): array {
            global $configValues, $operator, $failureMsg, $successMsg, $logAction, $logDebugSQL;
            require_once __DIR__ . ($edit ? '/invoice_edit.php' : '/invoice_create.php');
            require_once __DIR__ . '/invoice_reads_pdo.php';
            $s = ['statuses' => [], 'types' => [], 'users' => [], 'invoice_id' => '', 'user_id' => '', 'username' => '', 'invoice_status_id' => '', 'invoice_type_id' => '', 'invoice_date' => '', 'invoice_notes' => '', 'contactperson' => '', 'city' => '', 'state' => '', 'totalpayed' => 0, 'totalbilled' => 0, 'items' => [], 'planSelect' => '', 'head_js' => ''];
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
            $pdo = null;
            try {
                $pdo = dalo_invoice_read_open($configValues);
                $t = fn(string $k) => dalo_invoice_read_table($configValues, $k);
                foreach (dalo_invoice_read_rows($pdo, 'SELECT id, value FROM ' . $t('CONFIG_DB_TBL_DALOBILLINGINVOICESTATUS') . ($edit ? '' : ' ORDER BY value ASC')) as [$id, $v]) { $s['statuses'][$edit ? "status-$id" : (int)$id] = $v; }
                foreach (dalo_invoice_read_rows($pdo, 'SELECT id, value FROM ' . $t('CONFIG_DB_TBL_DALOBILLINGINVOICETYPE')) as [$id, $v]) { $s['types'][$edit ? "type-$id" : $id] = $v; }
                foreach (dalo_invoice_read_rows($pdo, 'SELECT id, username FROM ' . $t('CONFIG_DB_TBL_DALOUSERINFO') . ($edit ? '' : ' ORDER BY username ASC')) as [$id, $v]) { $s['users'][$edit ? "user-$id" : (int)$id] = $v; }

                if (!$edit) {
                    if ($isPost) {
                        if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; $logAction .= "$failureMsg on page: "; }
                        else {
                            $inv = false;
                            foreach (['user_id', 'invoice_type_id', 'invoice_status_id', 'invoice_date', 'invoice_notes'] as $f) { if (array_key_exists($f, $_POST) && !is_string($_POST[$f])) { $inv = true; } }
                            $uid = (is_string($_POST['user_id'] ?? null) && in_array(trim($_POST['user_id']), array_keys($s['users']))) ? (int)trim($_POST['user_id']) : 0;
                            $tid = (is_string($_POST['invoice_type_id'] ?? null) && in_array(trim($_POST['invoice_type_id']), array_keys($s['types']))) ? (int)trim($_POST['invoice_type_id']) : 0;
                            $rawSt = is_string($_POST['invoice_status_id'] ?? null) ? trim($_POST['invoice_status_id']) : '';
                            $sid = in_array($rawSt, array_keys($s['statuses'])) ? (int)$rawSt : 1;
                            if ($rawSt !== '' && !in_array($rawSt, array_keys($s['statuses']))) { $inv = true; }
                            $rawDt = is_string($_POST['invoice_date'] ?? null) ? trim($_POST['invoice_date']) : '';
                            $okDt = ($rawDt !== '' && preg_match(DATE_REGEX, $rawDt, $m) === 1 && checkdate((int)$m[2], (int)$m[3], (int)$m[1]));
                            if ($rawDt !== '' && !$okDt) { $inv = true; }
                            $s['user_id'] = $uid; $s['invoice_type_id'] = $tid; $s['invoice_status_id'] = $sid;
                            $s['invoice_date'] = $okDt ? $rawDt : date('Y-m-d');
                            $s['invoice_notes'] = is_string($_POST['invoice_notes'] ?? null) ? trim($_POST['invoice_notes']) : '';
                            if ($inv || $uid === 0 || $tid === 0) { $failureMsg = 'Required invoice fields are empty or invalid'; $logAction .= "$failureMsg on page: "; }
                            else {
                                try {
                                    $wpdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                                    [$newId, $ic] = dalo_create_invoice($wpdo, $configValues, ['user_id' => $uid, 'date' => $s['invoice_date'], 'status_id' => $sid, 'type_id' => $tid, 'notes' => $s['invoice_notes'], 'created' => date('Y-m-d H:i:s'), 'creator' => $operator], dalo_invoice_items_from_post($_POST));
                                    $s['invoice_id'] = $newId;
                                    $successMsg = sprintf('Successfully added new invoice (id: #<strong>%d</strong>) with %d item(s)', $newId, $ic);
                                    $logAction .= sprintf('Successfully added new invoice [id: #%d, items: %d] on page: ', $newId, $ic);
                                } catch (Throwable $e) { $failureMsg = 'Failed to add new invoice or its items'; $logAction .= "$failureMsg on page: "; }
                            }
                        }
                    } else {
                        $rawU = $_GET['user_id'] ?? null;
                        $s['user_id'] = (is_string($rawU) && trim($rawU) !== '' && in_array(trim($rawU), array_keys($s['users']))) ? (int)trim($rawU) : '';
                    }
                    $s['username'] = !empty($s['user_id']) ? $s['users'][$s['user_id']] : '';
                    if ($s['username'] === '') { $failureMsg = sprintf("The required field '%s' is empty or invalid", t('all', 'UserId')); $logAction .= "$failureMsg on page: "; }
                    else {
                        $r = dalo_invoice_read_rows($pdo, 'SELECT contactperson, city, state FROM ' . $t('CONFIG_DB_TBL_DALOUSERBILLINFO') . ' WHERE id=:id', [':id' => $s['user_id']])[0] ?? null;
                        if ($r === null) { throw new RuntimeException('Missing invoice billing contact'); }
                        [$s['contactperson'], $s['city'], $s['state']] = $r;
                    }
                } else {
                    $rawId = ($isPost ? $_POST : $_GET)['invoice_id'] ?? null;
                    $iid = (is_string($rawId) && ctype_digit($rawId) && (int)$rawId > 0 && (string)(int)$rawId === $rawId) ? (int)$rawId : 0;
                    $exists = (int)dalo_invoice_read_rows($pdo, 'SELECT COUNT(id) FROM ' . $t('CONFIG_DB_TBL_DALOBILLINGINVOICE') . ' WHERE id=:id', [':id' => $iid])[0][0] === 1;
                    $s['invoice_id'] = $exists ? $iid : '';
                    if ($isPost) {
                        if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; $logAction .= "$failureMsg on page: "; }
                        elseif (empty($s['invoice_id'])) { $failureMsg = 'invalid or empty invoice id, please specify a valid invoice id to edit.'; $logAction .= 'invalid or empty invoice id on page: '; }
                        else {
                            $ch = []; $inv = false;
                            foreach (['user_id' => [$s['users'], 'user-', 'user_id'], 'invoice_type_id' => [$s['types'], 'type-', 'type_id'], 'invoice_status_id' => [$s['statuses'], 'status-', 'status_id']] as $f => [$map, $pfx, $col]) {
                                if (!array_key_exists($f, $_POST)) { continue; }
                                if (!is_string($_POST[$f])) { $inv = true; }
                                elseif (($tv = trim($_POST[$f])) !== '') {
                                    if (!array_key_exists($tv, $map)) { $inv = true; } else { $ch[$col] = (int)substr($tv, strlen($pfx)); }
                                }
                            }
                            if (array_key_exists('invoice_date', $_POST)) {
                                if (!is_string($_POST['invoice_date'])) { $inv = true; }
                                elseif (($dt = trim($_POST['invoice_date'])) !== '') {
                                    if (preg_match(DATE_REGEX, $dt, $m) !== 1 || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) { $inv = true; } else { $ch['date'] = $dt; }
                                }
                            }
                            if (array_key_exists('invoice_notes', $_POST)) {
                                if (!is_string($_POST['invoice_notes'])) { $inv = true; }
                                elseif (($nt = trim($_POST['invoice_notes'])) !== '') { $ch['notes'] = $nt; }
                            }
                            if ($inv) { $failureMsg = 'Invalid invoice fields'; $logAction .= "$failureMsg on page: "; }
                            else {
                                try {
                                    $wpdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                                    $ic = dalo_replace_invoice_items($wpdo, $configValues, $s['invoice_id'], $ch, dalo_invoice_items_from_post($_POST), date('Y-m-d H:i:s'), $operator);
                                    $successMsg = sprintf('Successfully updated invoice (id: #<strong>%d</strong>) with %d item(s)', $s['invoice_id'], $ic);
                                    $logAction .= sprintf('Successfully updated invoice [id: #%d, items: %d] on page: ', $s['invoice_id'], $ic);
                                } catch (Throwable $e) { $failureMsg = 'Failed to update invoice or its items'; $logAction .= "$failureMsg on page: "; }
                            }
                        }
                    }
                    if (empty($s['invoice_id'])) { $failureMsg = 'invalid or empty invoice id, please specify a valid invoice id to edit.'; $logAction .= 'invalid or empty invoice id on page: '; }
                    else {
                        $sql = 'SELECT a.id, a.date, a.status_id, a.type_id, a.user_id, a.notes, b.contactperson, b.username, b.city, b.state, f.value, c.value, COALESCE(e2.totalpayed, 0), COALESCE(d2.totalbilled, 0) FROM '
                             . $t('CONFIG_DB_TBL_DALOBILLINGINVOICE') . ' AS a INNER JOIN ' . $t('CONFIG_DB_TBL_DALOUSERBILLINFO') . ' AS b ON a.user_id=b.id INNER JOIN ' . $t('CONFIG_DB_TBL_DALOBILLINGINVOICESTATUS') . ' AS c ON a.status_id=c.id INNER JOIN ' . $t('CONFIG_DB_TBL_DALOBILLINGINVOICETYPE') . ' AS f ON a.type_id=f.id LEFT JOIN (SELECT SUM(d.amount+d.tax_amount) AS totalbilled, invoice_id, amount, tax_amount, notes, plan_id FROM ' . $t('CONFIG_DB_TBL_DALOBILLINGINVOICEITEMS') . ' AS d GROUP BY d.invoice_id) AS d2 ON d2.invoice_id=a.id LEFT JOIN ' . $t('CONFIG_DB_TBL_DALOBILLINGPLANS') . ' AS bp2 ON bp2.id=d2.plan_id LEFT JOIN (SELECT SUM(e.amount) AS totalpayed, invoice_id FROM ' . $t('CONFIG_DB_TBL_DALOPAYMENTS') . ' AS e GROUP BY e.invoice_id) AS e2 ON e2.invoice_id=a.id WHERE a.id=:id GROUP BY a.id';
                        $r = dalo_invoice_read_rows($pdo, $sql, [':id' => $s['invoice_id']])[0] ?? null;
                        if ($r === null) { throw new RuntimeException('Missing invoice details'); }
                        [$s['invoice_id'], $s['invoice_date'], $s['invoice_status_id'], $s['invoice_type_id'], $s['user_id'], $s['invoice_notes'], $s['contactperson'], $s['username'], $s['city'], $s['state'], , , $s['totalpayed'], $s['totalbilled']] = $r;
                        $s['user_id'] = (string)$s['user_id']; $s['invoice_status_id'] = (string)$s['invoice_status_id']; $s['invoice_type_id'] = (string)$s['invoice_type_id'];
                        $s['items'] = dalo_invoice_read_rows($pdo, 'SELECT a.id, a.plan_id, a.amount, a.tax_amount, a.notes, b.planName FROM ' . $t('CONFIG_DB_TBL_DALOBILLINGINVOICEITEMS') . ' a LEFT JOIN ' . $t('CONFIG_DB_TBL_DALOBILLINGPLANS') . ' b ON a.plan_id=b.id WHERE a.invoice_id=:id ORDER BY a.id ASC', [':id' => $s['invoice_id']]);
                    }
                }

                if (($edit && !empty($s['invoice_id'])) || (!$edit && $s['username'] !== '')) {
                    $ps = '<select class="form-select" name="itemXXXXXXX[plan]">';
                    foreach (dalo_invoice_read_rows($pdo, "SELECT DISTINCT(planName), id FROM " . $t('CONFIG_DB_TBL_DALOBILLINGPLANS') . " WHERE planActive='yes' ORDER BY planName ASC") as [$pn, $pid]) {
                        $ps .= sprintf('<option value="%d">%s</option>', (int)$pid, dalo_esc($pn));
                    }
                    $s['planSelect'] = $ps . '</select>';
                    $psJs = json_encode($s['planSelect'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
                    $s['head_js'] = "function addTableRow(){var c=document.getElementById('container'),k=document.getElementById('counter'),n=parseInt(k.value)+1,tr=document.createElement('tr'),id='itemsRow'+n,ps={$psJs};tr.id=id;"
                        . "var cells=[ps.replace('itemXXXXXXX[plan]',`item\${n}[plan]`),`<input type=\"number\" class=\"form-control\" min=\"0\" step=\".01\" id=\"item\${n}_amount\" name=\"item\${n}[amount]\">`,`<input type=\"number\" class=\"form-control\" min=\"0\" step=\".01\" id=\"item\${n}_tax\" name=\"item\${n}[tax]\">`,`<input type=\"text\" class=\"form-control\" id=\"item\${n}_notes\" name=\"item\${n}[notes]\">`,`<button type=\"button\" name=\"remove\${n}_button\" onclick=\"removeTableRow('\${id}')\" class=\"btn btn-danger\"><i class=\"bi bi-trash me-1\"></i>Remove Item</button>`];"
                        . "cells.forEach(function(h){var td=document.createElement('td');td.innerHTML=h;tr.appendChild(td);});c.appendChild(tr);k.value=n;}"
                        . "function removeTableRow(id){document.getElementById('container').removeChild(document.getElementById(id));}";
                }
            } catch (Throwable $e) { dalo_invoice_read_failure($e); $s['invoice_id'] = ''; $s['username'] = ''; $s['head_js'] = ''; }
            finally { $pdo = null; }

            $s['show_form'] = $edit ? !empty($s['invoice_id']) : !empty($s['username']);
            if (!$edit && $s['username'] !== '') { $s['title_suffix'] = ' :: ' . dalo_esc($s['username']); }
            $s['globals'] = ['user_id' => $s['user_id'], 'invoice_id' => $s['invoice_id'], 'invoice_status_id' => $s['invoice_status_id'], 'username' => $s['username']];
            return $s;
        },
        'form' => function (array $s) use ($edit): array {
            $stOpts = $s['statuses']; $tpOpts = $s['types']; $usOpts = $s['users'];
            if ($edit) { array_unshift($stOpts, ''); array_unshift($tpOpts, ''); array_unshift($usOpts, ''); }
            $f0 = $edit ? [
                ['name' => 'totalbilled', 'caption' => t('all', 'TotalBilled'), 'type' => 'number', 'value' => $s['totalbilled'], 'min' => 0, 'step' => '.01', 'disabled' => true],
                ['name' => 'totalpayed', 'caption' => t('all', 'TotalPayed'), 'type' => 'number', 'value' => $s['totalpayed'], 'min' => 0, 'step' => '.01', 'disabled' => true],
                ['name' => 'balance', 'caption' => t('all', 'Balance'), 'type' => 'number', 'value' => (float)($s['totalpayed'] - $s['totalbilled']), 'min' => '0', 'step' => '.01', 'disabled' => true],
            ] : [];
            $f0 = array_merge($f0, [
                ['name' => 'invoice_status_id', 'caption' => t('all', 'InvoiceStatus'), 'type' => 'select', 'options' => $stOpts, 'selected_value' => $edit ? 'status-' . $s['invoice_status_id'] : $s['invoice_status_id'], 'tooltipText' => t('Tooltip', 'invoiceStatusTooltip'), 'integer_value' => !$edit],
                ['name' => 'invoice_type_id', 'caption' => t('all', 'InvoiceType'), 'type' => 'select', 'options' => $tpOpts, 'selected_value' => $edit ? 'type-' . $s['invoice_type_id'] : $s['invoice_type_id'], 'tooltipText' => t('Tooltip', 'invoiceTypeTooltip'), 'integer_value' => !$edit],
                ['name' => 'user_id', 'caption' => t('all', 'UserId'), 'type' => 'select', 'options' => $usOpts, 'selected_value' => $edit ? 'user-' . $s['user_id'] : $s['user_id'], 'tooltipText' => t('Tooltip', 'user_idTooltip'), 'integer_value' => !$edit],
                ['name' => 'invoice_date', 'caption' => t('all', 'PaymentDate'), 'type' => 'date', 'value' => $s['invoice_date'], 'min' => date('1970-m-01')],
                ['name' => 'invoice_notes', 'caption' => t('ContactInfo', 'Notes'), 'type' => 'textarea', 'content' => $s['invoice_notes']],
            ]);
            return [
                'before_tabs' => function (array $st) use ($edit): void {
                    printf('<div><strong>Customer</strong>: <a href="bill-pos-edit.php?username=%s">%s</a><br>', urlencode($st['username']), dalo_esc($st['contactperson']));
                    $loc = array_filter([dalo_esc($st['city']), dalo_esc($st['state'])]);
                    if ($loc) { echo implode(', ', $loc); }
                    if ($edit) {
                        printf('<div class="btn-group my-3" role="group"><a class="btn btn-primary" href="bill-payments-new.php?payment_invoice_id=%d">New Payment</a> <a class="btn btn-secondary" href="bill-payments-list.php?payment_invoice_id=%d">Show Payments</a></div>', $st['invoice_id'], $st['invoice_id']);
                    }
                    echo '</div>';
                },
                'tabs' => [
                    ['key' => 'Invoice', 'fieldsets' => [[
                        'title' => t('title', 'Invoice'),
                        'fields' => $f0,
                        'after_fields' => !$edit ? null : function (array $st): void {
                            echo '<div class="dropdown dropup"><button class="btn btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Actions</button><ul class="dropdown-menu">';
                            foreach ([['PreviewInvoice', 'preview', 'Preview Invoice'], ['DownloadInvoice', 'download', 'Download Invoice'], ['EmailInvoice', 'email', 'Email Invoice to Customer']] as [$nm, $act, $lbl]) {
                                printf('<li><button type="button" class="dropdown-item" name="%s" onclick="window.location.href=\'include/common/notifications.php?type=user-invoice&action=%s&invoice_id=%d\'">%s</button></li>', $nm, $act, $st['invoice_id'], $lbl);
                            }
                            echo '</ul></div>';
                        },
                    ]]],
                    ['key' => 'Items', 'fieldsets' => [[
                        'title' => t('title', 'Items'),
                        'render' => function (array $st) use ($edit): void {
                            print_form_component(['type' => 'button', 'name' => 'addItem', 'value' => 'Add Item', 'onclick' => 'addTableRow()', 'icon' => 'plus-circle-fill']);
                            print_form_component(['name' => 'counter', 'type' => 'hidden', 'value' => '0']);
                            echo '<table class="table table-striped table-hover my-2"><tbody id="container"><tr>';
                            $hdrs = $edit ? [t('title', 'Plan'), t('all', 'Tax'), t('all', 'Amount'), t('ContactInfo', 'Notes'), 'Action(s)'] : [t('title', 'Plan'), t('all', 'Amount'), t('all', 'Tax'), t('ContactInfo', 'Notes'), 'Action(s)'];
                            foreach ($hdrs as $h) { printf('<th>%s</th>', $h); }
                            echo "</tr>\n";
                            $rows = $edit ? $st['items'] : [[rand(), null, '', '', '', '']];
                            foreach ($rows as $r) {
                                [$id, $pid, $amt, $tax, $nt] = $r;
                                $rid = ($edit ? 'itemsRow_' : 'itemsRow') . $id;
                                $sel = str_replace('itemXXXXXXX[plan]', "item{$id}[plan]", $st['planSelect']);
                                if ($edit && $pid !== null) { $sel = str_replace(sprintf('value="%d"', (int)$pid), sprintf('value="%d" selected', (int)$pid), $sel); }
                                printf('<tr id="%s"><td>%s</td><td><input type="number" class="form-control" min="0" step=".01" id="item%d_amount" name="item%d[amount]" value="%s"></td><td><input type="number" class="form-control" min="0" step=".01" id="item%d_tax" name="item%d[tax]" value="%s"></td><td><input type="text" class="form-control" id="item%d_notes" name="item%d[notes]" value="%s"></td><td><button type="button" name="remove" onclick="removeTableRow(\'%s\')" class="btn btn-danger"><i class="bi bi-trash me-1"></i>Remove Item</button></td></tr>' . "\n",
                                    $rid, $sel, $id, $id, dalo_esc($amt), $id, $id, dalo_esc($tax), $id, $id, dalo_esc($nt), $rid);
                            }
                            echo '</tbody></table>';
                        },
                    ]]],
                ],
                'hidden' => $edit ? ['invoice_id' => $s['invoice_id']] : [],
            ];
        },
    ]);
}

function dalo_crud_operator(string $mode): void {
    $edit = ($mode === 'edit');
    dalo_render_form_page([
        'intro' => $edit ? 'configoperatorsedit.php' : 'configoperatorsnew.php',
        'help' => $edit ? 'configoperatorsedit' : 'configoperatorsnew',
        'show_title' => $edit,
        'extra_js' => ['static/js/productive_funcs.js'],
        'back_link' => !$edit,
        'inline_js' => $edit
            ? "function operatorAuthSourceChanged(s){var p=document.getElementById('operator_password');if(!p)return;var l=s&&s.value==='ldap';p.disabled=l;if(l)p.value='';}document.addEventListener('DOMContentLoaded',function(){operatorAuthSourceChanged(document.getElementById('auth_source'));});"
            : "function operatorAuthSourceChanged(s){var p=document.getElementById('operator_password');if(!p)return;var l=s&&s.value==='ldap';p.disabled=l;p.required=!l;if(l)p.value='';}document.addEventListener('DOMContentLoaded',function(){operatorAuthSourceChanged(document.getElementById('auth_source'));});",
        'handler' => function () use ($edit): array {
            global $configValues, $operator, $failureMsg, $successMsg, $logAction, $logDebugSQL;
            include_once dirname(__DIR__) . '/include/management/operator_identity.php';
            require_once dirname(__DIR__, 2) . '/common/includes/pdo_connection.php';
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';

            if (!$edit) {
                require_once __DIR__ . '/operator_create.php';
                $s = ['username' => '', 'auth_source' => 'local', 'external_id' => null];
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; $logAction .= 'Failed adding operator (invalid CSRF) on page: '; }
                    else {
                        try {
                            $prof = dalo_operator_create_fields($_POST);
                            $s['username'] = $prof['username']; $s['auth_source'] = $prof['auth_source']; $s['external_id'] = $prof['external_id'];
                            $ident = operator_prepare_create_identity($prof['auth_source'], $prof['password'], $prof['external_id']);
                            unset($prof['password']);
                            if (!$ident['ok']) { throw new InvalidArgumentException($ident['error']); }
                            dalo_operator_create(dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default'), $configValues, $prof, $ident, $operator);
                            $enc = dalo_esc($s['username']);
                            $successMsg = sprintf('Successfully added new operator (<strong>%s</strong>) <a href="config-operators-edit.php?operator_username=%s" title="Edit">%s</a>', $enc, dalo_esc(rawurlencode($s['username'])), $enc);
                            $logAction .= 'Successfully added new operator on page: ';
                            $logDebugSQL .= "INSERT operator identity and ACLs (bound values omitted);\n";
                        } catch (DomainException $e) { $failureMsg = sprintf('operator already exists in database: <b>%s</b>', dalo_esc($s['username'])); $logAction .= 'Failed adding operator (duplicate) on page: '; }
                        catch (InvalidArgumentException $e) { $failureMsg = $e->getMessage(); $logAction .= 'Failed adding operator (validation) on page: '; }
                        catch (Throwable $e) { $failureMsg = 'Failed to add this operator identity to the database'; $logAction .= 'Failed adding operator (database) on page: '; }
                    }
                }
                return $s;
            }

            require_once __DIR__ . '/operator_edit.php';
            $req = $isPost ? $_POST : $_GET;
            $u = (isset($req['operator_username']) && is_string($req['operator_username'])) ? trim($req['operator_username']) : '';
            if ($u === '' || preg_match_all('/./us', $u) > 32) { $u = ''; }
            $row = null; $pdo = null;
            if ($u !== '') {
                try { $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default'); $row = dalo_operator_edit_row($pdo, $configValues, $u); }
                catch (Throwable $e) { $failureMsg = 'Unable to load this operator'; $logAction .= 'Failed loading operator on page: '; }
            }
            if (!$row) { $u = ''; }
            if ($isPost && $row) {
                if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; $logAction .= 'CSRF token error on page: '; $u = ''; }
                else {
                    try {
                        $row = dalo_operator_edit_apply($pdo, $configValues, $u, dalo_operator_edit_input($_POST), $operator);
                        $successMsg = 'Updated settings for: <b> ' . dalo_esc($u) . ' </b>';
                        $logAction .= 'Successfully updated operator settings on page: ';
                        $logDebugSQL .= 'Updated operator profile and ACLs using PDO;';
                    } catch (InvalidArgumentException $e) { $failureMsg = $e->getMessage(); $logAction .= 'Rejected operator edit on page: '; }
                    catch (DomainException $e) { $failureMsg = $e->getMessage(); $logAction .= 'Stale operator edit on page: '; }
                    catch (Throwable $e) { $failureMsg = 'Failed to update this operator; no changes saved'; $logAction .= 'Failed updating operator on page: '; }
                }
            }
            $s = ['username' => $u, 'row' => [], 'auth_source' => 'local', 'external_id' => null, 'curr_id' => 0];
            if ($u === '') {
                if (!isset($failureMsg)) { $failureMsg = "the operator's username you have specified is empty or invalid"; $logAction .= 'Invalid operator username on page: '; }
            } else {
                $s['curr_id'] = (int)$row['id'];
                $s['auth_source'] = operator_normalize_auth_source($row['auth_source']) ?? 'local';
                $s['external_id'] = operator_normalize_external_id($row['external_id']);
                foreach (['firstname','lastname','title','department','company','phone1','phone2','email1','email2','messenger1','messenger2','notes','lastlogin','creationdate','creationby','updatedate','updateby','totp_enabled','totp_confirmed_at'] as $f) {
                    $s['row']['operator_' . $f] = $row[$f];
                }
            }
            $enc = dalo_esc($u);
            $s['show_form'] = ($u !== '');
            if ($enc !== '') { $s['title_suffix'] = " :: $enc"; }
            $s['globals'] = ['operator_username' => $u, 'edit_operator_username' => $enc];
            return $s;
        },
        'form' => function (array $s) use ($edit): array {
            global $configValues;
            $pwdType = strtolower($configValues['CONFIG_IFACE_PASSWORD_HIDDEN']) == 'yes' ? 'password' : 'text';
            $f0 = [
                ['id' => $edit ? 'operator_username_presentation' : 'operator_username', 'name' => $edit ? 'operator_username_presentation' : 'operator_username', 'caption' => t('all', 'Username'), 'type' => 'text', 'value' => $s['username'], 'disabled' => $edit, 'random' => !$edit],
                ['id' => 'operator_password', 'name' => 'operator_password', 'caption' => t('all', 'Password'), 'type' => $pwdType, 'value' => '', 'random' => true, 'disabled' => $s['auth_source'] === 'ldap', 'required' => !$edit && $s['auth_source'] === 'local'],
            ];
            if ($edit) {
                $totpOn = (int)($s['row']['operator_totp_enabled'] ?? 0) === 1;
                $f0[] = ['id' => 'operator_totp_status', 'name' => 'operator_totp_status', 'caption' => t('sidebar', 'TwoFactorAuthentication'), 'type' => 'text', 'disabled' => true,
                         'value' => $totpOn ? ('Enabled' . (!empty($s['row']['operator_totp_confirmed_at']) ? ' since ' . $s['row']['operator_totp_confirmed_at'] : '')) : 'Disabled'];
                if ($totpOn) {
                    $f0[] = ['id' => 'reset_totp', 'name' => 'reset_totp', 'caption' => 'Reset two-factor authentication for this operator', 'type' => 'checkbox', 'value' => '1'];
                }
            }
            return [
                'tabs' => [
                    ['key' => 'OperatorInfo', 'label' => 'Operator Info', 'fieldsets' => [['title' => $edit ? 'Account Settings' : 'Operator Info', 'fields' => $f0]]],
                    ['key' => 'ContactInfo', 'render' => function (array $st) use ($edit): void {
                        $operator_auth_source = $st['auth_source']; $operator_external_id = $st['external_id'];
                        if ($edit) { $current_auth_source = $st['auth_source']; extract($st['row'], EXTR_SKIP); }
                        include dirname(__DIR__) . '/include/management/operatorinfo.php';
                    }],
                    ['key' => 'ACLSettings', 'label' => 'ACL Settings', 'render' => function (array $st) use ($edit): void {
                        include_once dirname(__DIR__) . '/include/management/operator_acls.php';
                        drawOperatorACLs($edit ? $st['curr_id'] : $_SESSION['operator_id']);
                    }],
                ],
                'hidden' => $edit ? ['operator_username' => $s['username'], 'identity_operator_id' => (string)$s['curr_id'], 'identity_auth_source' => $s['auth_source'], 'identity_external_id' => $s['external_id'] ?? ''] : [],
            ];
        },
    ]);
}
