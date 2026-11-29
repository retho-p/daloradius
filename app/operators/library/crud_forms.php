<?php
/* Shared declarative handlers for 12 operator CRUD new/edit resource pairs. */
if (strpos($_SERVER['PHP_SELF'] ?? '', '/library/crud_forms.php') !== false) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/page_engine.php';

function dalo_crud_hunt(string $mode): void {
    $edit = ($mode === 'edit');
    dalo_render_form_page([
        'intro' => $edit ? 'mngradhuntedit.php' : 'mngradhuntnew.php',
        'help' => $edit ? 'mngradhuntedit' : 'mngradhuntnew',
        'selectbox' => true,
        'handler' => function () use ($edit): array {
            global $configValues, $failureMsg, $successMsg, $logAction;
            require_once __DIR__ . '/huntgroup_pages_pdo.php';
            $s = ['groupname' => '', 'nasipaddress' => '', 'nasportid' => '', 'internal_id' => 0, 'exists' => false];
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
            if (!$edit) {
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                    else {
                        try {
                            $f = dalo_hunt_fields($_POST);
                            $s = array_merge($s, $f);
                            $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                            $id = dalo_hunt_save($pdo, $configValues, $f);
                            if ($id === false) { $failureMsg = sprintf('The chosen %s/%s pair is already contained in a group', t('all', 'HgIPHost'), t('all', 'HgPortId')); }
                            else {
                                $successMsg = sprintf('Successfully added a new huntgroup item (item id: %s) [<a href="mng-rad-hunt-edit.php?item=%s" title="Edit">Edit</a>]', dalo_esc($id), rawurlencode($id));
                                $logAction .= 'Successfully added a new huntgroup item on page: ';
                            }
                        } catch (Throwable $e) { $failureMsg = 'Unable to create Huntgroup item'; }
                    }
                }
                return $s;
            }
            $item = '';
            try {
                $item = ($isPost ? $_POST : $_GET)['item'] ?? '';
                $s['internal_id'] = dalo_hunt_id($item);
                $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                    else {
                        $saved = dalo_hunt_save($pdo, $configValues, dalo_hunt_fields($_POST), $s['internal_id']);
                        if ($saved === false) { $failureMsg = sprintf('The chosen %s/%s pair is already contained in a group', t('all', 'HgIPHost'), t('all', 'HgPortId')); }
                        else { $successMsg = 'Successfully updated huntgroup item'; $logAction .= 'Successfully updated huntgroup item on page: '; }
                    }
                }
                $row = dalo_hunt_read($pdo, dalo_hunt_table($configValues), $s['internal_id']);
                if ($row) { $s = array_merge($s, $row, ['nasportid' => $row['nasportid'] ?? '', 'exists' => true]); }
                elseif (!isset($failureMsg)) { $failureMsg = 'Selected an empty/invalid huntgroup element'; }
            } catch (Throwable $e) {
                $item = '';
                $failureMsg = isset($successMsg) ? 'Huntgroup item saved; unable to reload the form' : 'Unable to load or update Huntgroup item';
            }
            $s['show_form'] = $s['exists'];
            $s['globals'] = ['item' => $item, 'selected_huntgroup' => $item];
            return $s;
        },
        'form' => fn(array $s): array => [
            'fieldsets' => [[
                'title' => t('title', 'HGInfo'),
                'fields' => [
                    ['name' => 'nasipaddress', 'caption' => t('all', 'HgIPHost'), 'type' => 'text', 'value' => $s['nasipaddress'], 'pattern' => trim(IP_REGEX, '/'), 'required' => true],
                    ['name' => 'groupname', 'caption' => t('all', 'HgGroupName'), 'type' => 'text', 'value' => $s['groupname'], 'required' => true],
                    ['name' => 'nasportid', 'caption' => t('all', 'HgPortId'), 'type' => 'text', 'value' => $s['nasportid']],
                ],
            ]],
            'hidden' => $edit ? ['item' => 'huntgroup-' . $s['internal_id']] : [],
        ],
    ]);
}

function dalo_crud_ippool(string $mode): void {
    $edit = ($mode === 'edit');
    dalo_render_form_page([
        'intro' => 'mngradippoolnew.php',
        'help' => 'mngradippoolnew',
        'selectbox' => true,
        'handler' => function () use ($edit): array {
            global $configValues, $failureMsg, $successMsg, $logAction;
            require_once __DIR__ . '/ip_pool_pages_pdo.php';
            $s = ['pool_name' => '', 'framedipaddress' => '', 'internal_id' => 0, 'exists' => false];
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
            if (!$edit) {
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                    else {
                        try {
                            $f = dalo_ippool_fields($_POST);
                            $s = array_merge($s, $f);
                            $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                            $id = dalo_ippool_save($pdo, $configValues, $f);
                            if ($id === false) { $failureMsg = sprintf('The chosen %s is already contained in a pool', t('all', 'IPAddress')); }
                            else {
                                $successMsg = sprintf('Successfully added a new ippool item (item id: %s) [<a href="mng-rad-ippool-edit.php?item=%s" title="Edit">Edit</a>]', dalo_esc($id), rawurlencode($id));
                                $logAction .= 'Successfully added a new ippool item on page: ';
                            }
                        } catch (Throwable $e) { $failureMsg = 'Unable to create IP pool item'; }
                    }
                }
                return $s;
            }
            $item = '';
            try {
                $item = ($isPost ? $_POST : $_GET)['item'] ?? '';
                $s['internal_id'] = dalo_ippool_id($item);
                $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                    else {
                        $saved = dalo_ippool_save($pdo, $configValues, dalo_ippool_fields($_POST), $s['internal_id']);
                        if ($saved === false) { $failureMsg = sprintf('The chosen %s is already contained in a pool', t('all', 'IPAddress')); }
                        else { $successMsg = 'Successfully updated ippool item'; $logAction .= 'Successfully updated ippool item on page: '; }
                    }
                }
                $row = dalo_ippool_read($pdo, dalo_ippool_table($configValues), $s['internal_id']);
                if ($row) { $s = array_merge($s, $row, ['exists' => true]); }
                elseif (!isset($failureMsg)) { $failureMsg = 'Selected an empty/invalid ippool element'; }
            } catch (Throwable $e) {
                $item = '';
                $failureMsg = isset($successMsg) ? 'IP pool item saved; unable to reload the form' : 'Unable to load or update IP pool item';
            }
            $s['show_form'] = $s['exists'];
            $s['globals'] = ['item' => $item, 'selected_ippool' => $item];
            return $s;
        },
        'form' => fn(array $s): array => [
            'fieldsets' => [[
                'title' => t('title', 'IPPoolInfo'),
                'fields' => [
                    ['name' => 'pool_name', 'caption' => t('all', 'PoolName'), 'type' => 'text', 'value' => $s['pool_name'], 'required' => true],
                    ['name' => 'framedipaddress', 'caption' => t('all', 'IPAddress'), 'type' => 'text', 'value' => $s['framedipaddress'], 'pattern' => trim(IP_REGEX, '/'), 'required' => true],
                ],
            ]],
            'hidden' => $edit ? ['item' => 'ippool-' . $s['internal_id']] : [],
        ],
    ]);
}

function dalo_crud_hs(string $mode): void {
    $edit = ($mode === 'edit');
    dalo_render_form_page([
        'intro' => $edit ? 'mnghsedit.php' : 'mnghsnew.php',
        'help' => $edit ? 'mnghsedit' : 'mnghsnew',
        'back_link' => !$edit,
        'handler' => function () use ($edit): array {
            global $configValues, $operator, $failureMsg, $successMsg, $logAction;
            require_once __DIR__ . '/hotspot_pages_pdo.php';
            $s = ['name' => '', 'macaddress' => '', 'geocode' => '', 'exists' => false];
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
            if (!$edit) {
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                    else {
                        try {
                            $f = dalo_hotspot_fields($_POST);
                            foreach (dalo_hotspot_map() as $col => $ctrl) { $s[$ctrl] = $f[$col]; }
                            $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                            if (!dalo_hotspot_save($pdo, $configValues, $f, $operator)) { $failureMsg = 'Name or IP/MAC address already exist in database'; }
                            else {
                                $successMsg = sprintf('Successfully added a new hotspot (<strong>%s</strong>) <a href="mng-hs-edit.php?name=%s" title="Edit">Edit</a>', dalo_esc($s['name']), rawurlencode($s['name']));
                                $logAction .= 'Successfully added a new hotspot on page: ';
                            }
                        } catch (Throwable $e) { $failureMsg = 'Unable to create hotspot'; }
                    }
                }
                return $s;
            }
            $nameEnc = '';
            try {
                $name = dalo_hotspot_name(($isPost ? $_POST : $_GET)['name'] ?? null);
                $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                    else {
                        $f = dalo_hotspot_fields($_POST);
                        if (!dalo_hotspot_save($pdo, $configValues, $f, $operator, true)) { $failureMsg = 'The MAC/IP address you have inserted is already used by another hotspot'; }
                        else { $successMsg = 'Updated hotspot: <strong>' . dalo_esc($name) . '</strong>'; $logAction .= 'Successfully updated hotspot on page: '; }
                    }
                }
                $row = dalo_hotspot_read($pdo, dalo_hotspot_table($configValues), $name);
                if (!$row) { throw new RuntimeException('Unknown hotspot'); }
                $s['exists'] = true;
                foreach (dalo_hotspot_map() as $col => $ctrl) { $s[$ctrl] = $row[$col] ?? ''; }
                foreach (['id', 'creationdate', 'creationby', 'updatedate', 'updateby'] as $k) { $s[$k] = $row[$k] ?? ''; }
                $nameEnc = dalo_esc($name);
                $s['title_suffix'] = $nameEnc !== '' ? " :: $nameEnc" : '';
            } catch (Throwable $e) {
                $s['name'] = '';
                $failureMsg = isset($successMsg) ? 'Hotspot saved; unable to reload form' : 'Unable to load or update hotspot';
            }
            $s['show_form'] = $s['exists'];
            $s['globals'] = ['name' => $s['name'], 'edit_hotspotname' => $nameEnc];
            return $s;
        },
        'form' => fn(array $s): array => [
            'tabs' => [
                ['key' => 'HotspotInfo', 'fieldsets' => [[
                    'title' => t('title', 'HotspotInfo'),
                    'fields' => [
                        ['name' => $edit ? 'name_presentation' : 'name', 'caption' => t('all', 'HotSpotName'), 'type' => 'text', 'value' => $s['name'], 'disabled' => $edit, 'tooltipText' => t('Tooltip', 'hotspotNameTooltip')],
                        ['name' => 'macaddress', 'caption' => t('all', 'MACAddress'), 'type' => 'text', 'value' => $s['macaddress'], 'tooltipText' => t('Tooltip', 'hotspotMacaddressTooltip')],
                        ['name' => 'geocode', 'caption' => t('all', 'Geocode'), 'type' => 'text', 'value' => $s['geocode'], 'tooltipText' => t('Tooltip', 'geocodeTooltip')],
                    ],
                ]]],
                ['key' => 'ContactInfo', 'render' => function (array $st): void {
                    global $configValues;
                    extract($st, EXTR_SKIP);
                    include dirname(__DIR__) . '/include/management/contactinfo.php';
                }],
            ],
            'hidden' => $edit ? ['name' => $s['name']] : [],
        ],
    ]);
}

function dalo_crud_payment_type(string $mode): void {
    $edit = ($mode === 'edit');
    dalo_render_form_page([
        'intro' => $edit ? 'paymenttypesedit.php' : 'paymenttypesnew.php',
        'help' => $edit ? 'paymenttypesedit' : 'paymenttypesnew',
        'handler' => function () use ($edit): array {
            global $configValues, $operator, $failureMsg, $successMsg, $logAction, $logDebugSQL;
            require_once __DIR__ . '/payment_types_pdo.php';
            $s = ['paymentname' => '', 'paymentnotes' => ''];
            $pdo = null;
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
            try {
                if ($edit) {
                    $s['paymentname'] = dalo_payment_type_text(dalo_payment_scalar($isPost ? $_POST : $_GET, 'paymentname'), 32, true);
                }
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                    else {
                        if (!$edit) { $s['paymentname'] = dalo_payment_type_text(dalo_payment_scalar($_POST, 'paymentname'), 32, true); }
                        $s['paymentnotes'] = dalo_payment_type_text(dalo_payment_scalar($_POST, 'paymentnotes'), 128);
                        $pdo = dalo_payment_open($configValues);
                        dalo_payment_type_mutate($pdo, $configValues, $mode, $s['paymentname'], $s['paymentnotes'], $operator);
                        $enc = dalo_esc($s['paymentname']);
                        $successMsg = $edit
                            ? "Successfully updated payment type (<strong>$enc</strong>)"
                            : sprintf('Successfully inserted new payment type (<strong>%s</strong>) [<a href="bill-payment-types-edit.php?paymentname=%s" title="Edit">Edit</a>]', $enc, dalo_esc(urlencode($s['paymentname'])));
                        $logAction .= 'Successful payment type mutation on page: ';
                        $logDebugSQL .= "Payment type mutation (PDO transaction, bound values);\n";
                    }
                }
            } catch (Throwable $e) {
                $failureMsg = ($edit ? 'Failed to update' : 'Failed to insert') . ' payment type; verify its state before retrying';
                $logAction .= 'Payment type mutation failed [' . get_class($e) . '] on page: ';
            } finally { $pdo = null; }
            if ($edit && $s['paymentname'] !== '') {
                try {
                    $pdo = dalo_payment_open($configValues);
                    [$s['id'], $s['paymentname'], $s['paymentnotes'], $s['creationdate'], $s['creationby'], $s['updatedate'], $s['updateby']]
                        = dalo_payment_type_read($pdo, $configValues, $s['paymentname']);
                } catch (DomainException $e) {
                    if (!isset($failureMsg)) { $failureMsg = 'invalid or empty payment type entered, please specify a valid payment type to edit.'; }
                    $s['paymentname'] = '';
                } catch (Throwable $e) { dalo_payment_type_read_failure($e); $s['paymentname'] = ''; }
                finally { $pdo = null; }
            }
            if ($edit) {
                $s['show_form'] = ($s['paymentname'] !== '');
                if ($s['paymentname'] !== '') { $s['title_suffix'] = ':: ' . dalo_esc($s['paymentname']); }
            }
            $s['globals'] = ['paymentname' => $s['paymentname'], 'edit_paymentname' => $s['paymentname']];
            return $s;
        },
        'form' => function (array $s) use ($edit): array {
            $fs = [[
                'title' => t('title', 'PayTypeInfo'),
                'fields' => [
                    ['name' => $edit ? 'paymentname-presentation' : 'paymentname', 'caption' => t('all', 'PayTypeName'), 'type' => 'text', 'disabled' => $edit, 'value' => $s['paymentname'], 'tooltipText' => t('Tooltip', 'paymentTypeTooltip')],
                    ['name' => 'paymentnotes', 'caption' => t('all', 'PayTypeNotes'), 'type' => 'textarea', 'content' => $s['paymentnotes'], 'tooltipText' => t('Tooltip', 'paymentTypeNotesTooltip')],
                ],
            ]];
            if ($edit) { $fs[] = dalo_audit_fieldset($s); }
            return ['fieldsets' => $fs, 'hidden' => $edit ? ['paymentname' => $s['paymentname']] : []];
        },
    ]);
}

function dalo_crud_rate(string $mode): void {
    $edit = ($mode === 'edit');
    dalo_render_form_page([
        'intro' => $edit ? 'billratesedit.php' : 'billratesnew.php',
        'help' => $edit ? 'billratesedit' : 'billratesnew',
        'handler' => function () use ($edit): array {
            global $configValues, $operator, $failureMsg, $successMsg, $logAction;
            require_once __DIR__ . '/billing_rates_pdo.php';
            $s = ['ratename' => '', 'ratecost' => '', 'ratetypenum' => '', 'ratetypetime' => '', 'exists' => false];
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
            $pdo = null;
            if (!$edit) {
                foreach (['ratename', 'ratecost', 'ratetypenum', 'ratetypetime'] as $k) {
                    if (isset($_POST[$k]) && is_string($_POST[$k])) { $s[$k] = trim($_POST[$k]); }
                }
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                    else {
                        try {
                            $pdo = dalo_catalog_read_open($configValues);
                            dalo_rate_mutate($pdo, $configValues, 'new', $_POST['ratename'] ?? '', $_POST, $operator);
                            $enc = dalo_esc($s['ratename']);
                            $successMsg = sprintf('Successfully inserted new rate (<strong>%s</strong>) <a href="bill-rates-edit.php?ratename=%s" title="Edit">%s</a>', $enc, dalo_esc(urlencode($s['ratename'])), $enc);
                            $logAction .= 'Successfully inserted new rate on page: ';
                        } catch (Throwable $e) {
                            $failureMsg = 'Failed to insert rate; check the fields and current state before retrying';
                            $logAction .= 'Rate create failed [' . get_class($e) . '] on page: ';
                        } finally { $pdo = null; }
                    }
                }
                return $s;
            }
            $src = $isPost ? $_POST : $_GET;
            $s['ratename'] = isset($src['ratename']) && is_string($src['ratename']) ? trim($src['ratename']) : '';
            $enc = dalo_esc($s['ratename']);
            try {
                $pdo = dalo_catalog_read_open($configValues);
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                    else {
                        try {
                            dalo_rate_mutate($pdo, $configValues, 'edit', $_POST['ratename'] ?? '', $_POST, $operator);
                            $successMsg = "Successfully updated rate (<strong>$enc</strong>)";
                            $logAction .= 'Successfully updated rate on page: ';
                        } catch (Throwable $e) {
                            $failureMsg = 'Failed to update rate; check the fields and current state before retrying';
                            $logAction .= 'Rate edit failed [' . get_class($e) . '] on page: ';
                        }
                    }
                }
                if ($s['ratename'] !== '') {
                    [$id, $stored, $rtype, $s['ratecost'], $s['creationdate'], $s['creationby'], $s['updatedate'], $s['updateby']]
                        = dalo_rate_read($pdo, $configValues, $s['ratename']);
                    [$s['ratetypenum'], $s['ratetypetime']] = array_pad(explode('/', (string)$rtype, 2), 2, '');
                    $s['exists'] = true;
                } elseif (!isset($failureMsg)) { $failureMsg = 'invalid or empty rate name entered, please specify a valid rate name to edit.'; }
            } catch (DomainException $e) {
                if (!isset($failureMsg)) { $failureMsg = 'invalid or empty rate name entered, please specify a valid rate name to edit.'; }
            } catch (Throwable $e) { dalo_rate_failure($e); }
            finally { $pdo = null; }
            $s['show_form'] = $s['exists'];
            if ($enc !== '') { $s['title_suffix'] = " :: $enc"; }
            $s['globals'] = ['ratename' => $s['ratename'], 'edit_ratename' => $s['ratename']];
            return $s;
        },
        'form' => function (array $s) use ($edit): array {
            global $valid_timeUnits;
            $opts = $valid_timeUnits;
            array_unshift($opts, '');
            $fs = [[
                'title' => t('title', 'RateInfo'),
                'fields' => [
                    ['name' => 'ratename', 'caption' => t('all', 'RateName'), 'type' => 'text', 'disabled' => $edit, 'value' => $s['ratename']],
                    ['name' => 'ratetypenum', 'caption' => t('all', 'RateType') . ' (number)', 'type' => 'number', 'value' => $s['ratetypenum'], 'min' => 1],
                    ['type' => 'select', 'name' => 'ratetypetime', 'caption' => t('all', 'RateType') . ' (time unit)', 'options' => $opts, 'selected_value' => $s['ratetypetime'], 'tooltipText' => t('Tooltip', 'rateTypeTooltip')],
                    ['name' => 'ratecost', 'caption' => t('all', 'RateCost'), 'type' => 'number', 'value' => $s['ratecost'], 'min' => 1, 'tooltipText' => t('Tooltip', 'rateCostTooltip')],
                ],
            ]];
            if ($edit) { $fs[] = dalo_audit_fieldset($s, 'text'); }
            return ['fieldsets' => $fs, 'hidden' => $edit ? ['ratename' => $s['ratename']] : []];
        },
    ]);
}

function dalo_crud_payment(string $mode): void {
    $edit = ($mode === 'edit');
    dalo_render_form_page([
        'intro' => $edit ? 'paymentsedit.php' : 'paymentsnew.php',
        'help' => $edit ? 'paymentsedit' : 'paymentsnew',
        'handler' => function () use ($edit): array {
            global $configValues, $operator, $failureMsg, $successMsg, $logAction, $logDebugSQL;
            require_once __DIR__ . '/payments_pdo.php';
            $s = ['payment_id' => '', 'invoice_id' => '', 'date' => '', 'amount' => '', 'type_id' => '', 'notes' => '', 'types' => []];
            $readFailed = false;
            $pdo = null;
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
            try {
                $pdo = dalo_payment_open($configValues);
                $s['types'] = dalo_payment_types($pdo, $configValues);
                if (!$edit && !$isPost) {
                    $rawId = dalo_payment_scalar($_GET, 'payment_invoice_id');
                    if ($rawId !== '') { $s['invoice_id'] = dalo_payment_id($rawId); }
                    $rawDate = dalo_payment_scalar($_GET, 'payment_date');
                    if ($rawDate !== '') { $s['date'] = dalo_payment_date($rawDate); }
                } elseif ($edit) {
                    $rawId = dalo_payment_scalar($isPost ? $_POST : $_GET, 'payment_id');
                    if ($rawId !== '') { $s['payment_id'] = dalo_payment_id($rawId); }
                    $tbl = dalo_payment_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOPAYMENTS');
                    if ($s['payment_id'] !== '' && !dalo_catalog_read_rows($pdo, "SELECT id FROM $tbl WHERE id=:id", [':id' => $s['payment_id']])) { $s['payment_id'] = ''; }
                }
            } catch (Throwable $e) { dalo_payment_read_failure($e); $readFailed = true; $s['payment_id'] = ''; }
            finally { $pdo = null; }

            if ($isPost && !$readFailed) {
                if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; $logAction .= 'CSRF token error on page: '; }
                else {
                    try {
                        if ($edit && $s['payment_id'] === '') { throw new DomainException('Payment no longer exists'); }
                        $vals = dalo_payment_fields($_POST, !$edit);
                        foreach (['invoice_id', 'amount', 'date', 'type_id', 'notes'] as $f) { if (isset($vals[$f])) { $s[$f] = $vals[$f]; } }
                        $pdo = dalo_payment_open($configValues);
                        dalo_payment_mutate($pdo, $configValues, $mode, $edit ? [$s['payment_id']] : [], $vals, $operator);
                        $successMsg = $edit
                            ? "Successfully updated payment (id: #<strong>{$s['payment_id']}</strong>)"
                            : sprintf("Inserted new payment for invoice: #<strong>%d</strong><br><a href=\"bill-invoice-edit.php?invoice_id=%d\" title=\"Edit\">edit invoice #%d</a>", $s['invoice_id'], $s['invoice_id'], $s['invoice_id']);
                        $logAction .= 'Successful payment mutation on page: ';
                        $logDebugSQL .= "Payment mutation (PDO transaction, bound values);\n";
                    } catch (Throwable $e) {
                        $failureMsg = ($edit ? 'Failed to update' : 'Failed to insert') . ' payment; verify its state before retrying';
                        $logAction .= 'Payment mutation failed [' . get_class($e) . '] on page: ';
                    } finally { $pdo = null; }
                }
            }
            if ($edit) {
                if ($s['payment_id'] === '') {
                    if (!isset($failureMsg)) { $failureMsg = 'invalid or empty payment id entered, please specify a valid payment id to edit.'; }
                } else {
                    try {
                        $pdo = dalo_payment_open($configValues);
                        $tPay = dalo_payment_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOPAYMENTS');
                        $tTyp = dalo_payment_table($pdo, $configValues, 'CONFIG_DB_TBL_DALOPAYMENTTYPES');
                        $rows = dalo_catalog_read_rows($pdo, "SELECT dp.id, dp.invoice_id, dp.amount, dp.date, dp.type_id, dp.notes, dp.creationdate, dp.creationby, dp.updatedate, dp.updateby, dpt.value FROM $tPay AS dp LEFT JOIN $tTyp AS dpt ON dp.type_id=dpt.id WHERE dp.id=:id", [':id' => $s['payment_id']]);
                        if (!$rows) { throw new DomainException('Payment no longer exists'); }
                        [$s['payment_id'], $s['invoice_id'], $s['amount'], $s['date'], $s['type_id'], $s['notes'], $s['creationdate'], $s['creationby'], $s['updatedate'], $s['updateby']] = $rows[0];
                    } catch (Throwable $e) { dalo_payment_read_failure($e); $s['payment_id'] = ''; }
                    finally { $pdo = null; }
                }
                $s['show_form'] = !empty($s['payment_id']);
                if (!empty($s['payment_id'])) { $s['title_suffix'] = sprintf(' (id: #%d)', $s['payment_id']); }
            }
            $s['globals'] = ['payment_id' => $s['payment_id'], 'edit_payment_id' => $s['payment_id']];
            return $s;
        },
        'form' => function (array $s) use ($edit): array {
            $opts = $s['types'];
            array_unshift($opts, '');
            $fs = [[
                'title' => t('title', 'PaymentInfo'),
                'fields' => [
                    ['name' => 'payment_invoice_id', 'caption' => t('all', 'PaymentInvoiceID'), 'type' => 'number', 'value' => $s['invoice_id'], 'min' => 1, 'required' => !$edit, 'tooltipText' => t('Tooltip', 'paymentInvoiceTooltip')],
                    ['name' => 'payment_amount', 'caption' => t('all', 'PaymentAmount'), 'type' => 'number', 'value' => $s['amount'], 'min' => 0, 'step' => '.01', 'required' => !$edit, 'tooltipText' => t('Tooltip', 'amountTooltip')],
                    ['name' => 'payment_date', 'caption' => t('all', 'PaymentDate'), 'type' => 'date', 'value' => !empty($s['date']) ? $s['date'] : date('Y-m-d'), 'required' => !$edit, 'min' => date('1970-m-01')],
                    ['name' => 'payment_notes', 'caption' => t('all', 'PaymentNotes'), 'type' => 'textarea', 'content' => $s['notes'], 'tooltipText' => t('Tooltip', 'paymentNotesTooltip')],
                    ['type' => 'select', 'name' => 'payment_type_id', 'caption' => t('all', 'PaymentType'), 'options' => $opts, 'selected_value' => ((int)$s['type_id'] > 0 ? 'paymentType-' . $s['type_id'] : ''), 'tooltipText' => t('Tooltip', 'paymentTypeIdTooltip')],
                ],
            ]];
            if ($edit) { $fs[] = dalo_audit_fieldset($s); }
            return ['fieldsets' => $fs, 'hidden' => $edit ? ['payment_id' => $s['payment_id']] : []];
        },
    ]);
}

function dalo_crud_nas(string $mode): void {
    $edit = ($mode === 'edit');
    dalo_render_form_page([
        'intro' => $edit ? 'mngradnasedit.php' : 'mngradnasnew.php',
        'help' => $edit ? 'mngradnasedit' : 'mngradnasnew',
        'back_link' => !$edit,
        'handler' => function () use ($edit): array {
            global $configValues, $valid_nastypes, $failureMsg, $successMsg, $logAction;
            include_once dirname(__DIR__) . '/include/management/nasImportExport.php';
            include_once dirname(__DIR__) . '/include/management/nasManagementPdo.php';
            $s = ['nasname' => '', 'shortname' => '', 'type' => 'other', 'ports' => $edit ? '' : 0, 'secret' => '', 'server' => '', 'community' => '', 'description' => ''];
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
            $pdo = $lock = null;
            if (!$edit) {
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                    else {
                        try {
                            $f = nas_management_fields($_POST, $valid_nastypes);
                            $s = array_merge($s, $f);
                            [$pdo, $tbl] = nas_management_connect($configValues, $_SESSION['location_name'] ?? 'default', true);
                            $lock = nas_management_lock($pdo, $configValues);
                            if (!$pdo->beginTransaction()) { throw new RuntimeException('NAS transaction unavailable'); }
                            $chk = $pdo->prepare("SELECT id FROM $tbl WHERE LOWER(nasname)=LOWER(?) OR HEX(nasname)=? LIMIT 1 FOR UPDATE");
                            $chk->execute([$f['nasname'], strtoupper(bin2hex($f['nasname']))]);
                            if ($chk->fetchColumn() !== false) { throw new DomainException('NAS name already exists'); }
                            $pdo->prepare("INSERT INTO $tbl (nasname,shortname,type,ports,secret,server,community,description) VALUES (?,?,?,?,?,?,?,?)")
                                ->execute([$f['nasname'], $f['shortname'], $f['type'], $f['ports'], $f['secret'], $f['server'], $f['community'], $f['description']]);
                            $id = $pdo->lastInsertId();
                            $stored = nas_management_find($pdo, $tbl, $f['nasname'], true);
                            if (!nas_management_row_matches($stored, $f) || (string)$stored['id'] !== (string)$id) { throw new RuntimeException('NAS insert verification failed'); }
                            if (!$pdo->commit()) { throw new RuntimeException('NAS commit failed'); }
                            $successMsg = sprintf('Successfully added a new NAS (<strong>%s</strong>) <a href="mng-rad-nas-edit.php?nasname=%s" title="Edit">Edit</a><br><strong>Restart FreeRADIUS for NAS changes to take effect.</strong>', dalo_esc($f['nasname']), urlencode($f['nasname']));
                            $logAction .= "Successfully added a new NAS [{$f['nasname']}] on page: ";
                        } catch (Throwable $e) {
                            error_log('NAS create: ' . get_class($e));
                            $failureMsg = $e instanceof DomainException
                                ? sprintf('This %s already exists: <b>%s</b>', t('all', 'NasIPHost'), dalo_esc($s['nasname']))
                                : ($e instanceof InvalidArgumentException ? 'NAS fields are empty or invalid' : 'Unable to add NAS; please retry');
                            $logAction .= 'Failed adding a new NAS on page: ';
                        } finally { nas_management_finish($pdo, $lock); $pdo = null; }
                    }
                    if (!isset($successMsg)) { $s['secret'] = ''; }
                }
                return $s;
            }
            $srcName = ($isPost ? $_POST : $_GET)['nasname'] ?? null;
            $s['nasname'] = is_string($srcName) ? trim($srcName) : '';
            $csrfOk = $isPost && dalo_check_post_csrf();
            if ($isPost && !$csrfOk) { $failureMsg = 'CSRF token error'; }
            $tbl = '';
            try {
                [$pdo, $tbl] = nas_management_connect($configValues, $_SESSION['location_name'] ?? 'default', $csrfOk);
                if ($csrfOk) {
                    $lock = nas_management_lock($pdo, $configValues);
                    if (!$pdo->beginTransaction()) { throw new RuntimeException('NAS transaction unavailable'); }
                    $cur = $s['nasname'] !== '' ? nas_management_find($pdo, $tbl, $s['nasname'], true) : null;
                    if ($cur === null) { throw new InvalidArgumentException('NAS missing'); }
                    $f = nas_management_fields($_POST, $valid_nastypes, $cur['type']);
                    if ($f['nasname'] !== $cur['nasname']) { throw new InvalidArgumentException('NAS name changed'); }
                    $pdo->prepare("UPDATE $tbl SET shortname=?,type=?,ports=?,secret=?,server=?,community=?,description=? WHERE id=? AND HEX(nasname)=?")
                        ->execute([$f['shortname'], $f['type'], $f['ports'], $f['secret'], $f['server'], $f['community'], $f['description'], $cur['id'], strtoupper(bin2hex($cur['nasname']))]);
                    $stored = nas_management_find($pdo, $tbl, $s['nasname'], true);
                    if (!nas_management_row_matches($stored, $f) || (string)$stored['id'] !== (string)$cur['id']) { throw new RuntimeException('NAS update verification failed'); }
                    if (!$pdo->commit()) { throw new RuntimeException('NAS commit failed'); }
                    $successMsg = sprintf('Edited NAS: <strong>%s</strong><br><strong>Restart FreeRADIUS for NAS changes to take effect.</strong>', dalo_esc($s['nasname']));
                    $logAction .= "Successfully edited NAS [{$s['nasname']}] on page: ";
                }
                $row = $s['nasname'] !== '' ? nas_management_find($pdo, $tbl, $s['nasname']) : null;
                if ($row !== null) { $s = array_merge($s, $row); }
                else { $s['nasname'] = ''; if (!isset($failureMsg)) { $failureMsg = sprintf('%s is invalid', t('all', 'NasIPHost')); } }
            } catch (Throwable $e) {
                error_log('NAS edit: ' . get_class($e));
                $failureMsg = $e instanceof InvalidArgumentException ? 'NAS fields or hostname are invalid' : 'Unable to edit NAS; please retry';
                try {
                    if ($pdo instanceof PDO && $pdo->inTransaction()) { $pdo->rollBack(); }
                    $row = ($s['nasname'] !== '' && $pdo instanceof PDO) ? nas_management_find($pdo, $tbl, $s['nasname']) : null;
                    if ($row !== null) { $s = array_merge($s, $row); } else { $s['nasname'] = ''; }
                } catch (Throwable $ignored) { $s['nasname'] = ''; }
            } finally { nas_management_finish($pdo, $lock); $pdo = null; }
            $s['show_form'] = !empty($s['nasname']);
            if ($s['nasname'] !== '') { $s['title_suffix'] = ' :: ' . dalo_esc($s['nasname']); }
            $s['globals'] = ['nasname' => $s['nasname']];
            return $s;
        },
        'form' => function (array $s) use ($edit): array {
            global $valid_nastypes;
            $tOpts = $valid_nastypes;
            $tSel = ($s['type'] !== '') ? $s['type'] : 'other';
            $tTip = $edit ? 'Select the NAS vendor type from the predefined list.' : 'NAS vendor type; used by checkrad for simultaneous-use checks. (Optional)';
            if ($edit && $tSel !== 'other' && !in_array($tSel, $valid_nastypes)) {
                $tOpts = [$tSel => $tSel . ' (legacy)'];
                foreach ($valid_nastypes as $nt) { $tOpts[$nt] = $nt; }
                $tTip = 'The current type is not in the standard list. It will be preserved unless you select a different value.';
            }
            return [
                'tabs' => [
                    ['key' => 'NASInfo', 'fieldsets' => [[
                        'title' => t('title', 'NASInfo'),
                        'fields' => [
                            ['name' => $edit ? 'nasname_presentation' : 'nasname', 'caption' => t('all', 'NasIPHost'), 'type' => 'text', 'value' => $s['nasname'], 'disabled' => $edit, 'tooltipText' => 'IP address or hostname of the NAS device. (Required)'],
                            ['name' => 'secret', 'caption' => t('all', 'NasSecret'), 'type' => 'text', 'value' => $s['secret'], 'tooltipText' => 'Shared secret used to authenticate RADIUS traffic with the NAS. (Required)'],
                            ['name' => $edit ? 'type' : 'nastype', 'caption' => t('all', 'NasType'), 'type' => 'select', 'options' => $tOpts, 'selected_value' => $tSel, 'tooltipText' => $tTip],
                            ['name' => 'shortname', 'caption' => t('all', 'NasShortname'), 'type' => 'text', 'value' => $s['shortname'], 'tooltipText' => 'Friendly short name to identify this NAS. (Optional)'],
                        ],
                    ]]],
                    ['key' => 'NASAdvanced', 'fieldsets' => [[
                        'title' => t('title', 'NASAdvanced'),
                        'fields' => [
                            ['name' => 'ports', 'caption' => t('all', 'NasPorts'), 'type' => 'number', 'min' => '0', 'max' => '99999', 'value' => $s['ports'], 'tooltipText' => 'Number of ports on the NAS; informational only, not used by the server. (Optional)'],
                            ['name' => 'community', 'caption' => t('all', 'NasCommunity'), 'type' => 'text', 'value' => $s['community'], 'tooltipText' => 'SNMP community string for querying the NAS. (Optional)'],
                            ['name' => 'server', 'caption' => t('all', 'NasVirtualServer'), 'type' => 'text', 'value' => $s['server'], 'tooltipText' => 'FreeRADIUS virtual server that processes requests from this NAS. (Optional)'],
                            ['name' => 'description', 'caption' => t('all', 'NasDescription'), 'type' => 'textarea', 'content' => $s['description'], 'tooltipText' => 'Notes or additional details about this NAS. (Optional)'],
                        ],
                    ]]],
                ],
                'hidden' => $edit ? ['nasname' => $s['nasname']] : [],
            ];
        },
    ]);
}

function dalo_crud_realm(string $mode): void {
    $edit = ($mode === 'edit');
    dalo_render_form_page([
        'intro' => $edit ? 'mngradrealmsedit.php' : 'mngradrealmsnew.php',
        'help' => $edit ? 'mngradrealmsedit' : 'mngradrealmsnew',
        'selectbox' => true,
        'extra_js' => ['static/js/pages_common.js'],
        'handler' => function () use ($edit): array {
            global $configValues, $operator, $failureMsg, $successMsg, $logAction;
            include_once dirname(__DIR__) . '/include/management/realmProxyPdo.php';
            $s = ['realmname' => '', 'type' => '', 'authhost' => '', 'accthost' => '', 'secret' => '', 'ldflag' => '', 'hints' => '', 'notrealm' => '', 'nostrip' => 0];
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
            if ($edit) {
                $raw = ($isPost ? $_POST : $_GET)['realmname'] ?? null;
                $s['realmname'] = is_string($raw) ? trim($raw) : '';
            }
            if ($isPost) {
                if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                else {
                    try {
                        if ($edit && $s['realmname'] === '') { throw new InvalidArgumentException('Invalid realm name'); }
                        if (!$edit) { $s = array_merge($s, realm_proxy_fields('realm', $_POST)); }
                        $res = realm_proxy_mutate($configValues, $_SESSION['location_name'] ?? 'default', $operator, 'realm', $edit ? 'edit' : 'create', $_POST);
                        $successMsg = $edit
                            ? 'Successfully updated realm'
                            : sprintf('Successfully inserted new realm in db [<a href="mng-rad-realms-edit.php?realmname=%s">Edit</a>]', urlencode($res['name']));
                        $logAction .= ($edit ? 'Successfully updated realm on page: ' : 'Successfully inserted new realm on page: ');
                    } catch (Throwable $e) {
                        error_log("Realm $mode page: " . get_class($e));
                        $failureMsg = $e instanceof RealmProxyUncertainException
                            ? 'Realm/proxy state uncertain; verify file and database before retrying'
                            : 'Unable to save realm and configuration; no change applied';
                    }
                }
                if (!$edit && !isset($successMsg)) { $s['secret'] = ''; }
            }
            if ($edit) {
                $pdo = null;
                try {
                    [$pdo, $tables] = realm_proxy_connect($configValues, $_SESSION['location_name'] ?? 'default');
                    $st = $pdo->prepare("SELECT id,realmname,type,authhost,accthost,secret,ldflag,nostrip,hints,notrealm,creationdate,creationby,updatedate,updateby FROM {$tables['realm']} WHERE BINARY realmname=BINARY ? LIMIT 2");
                    $st->execute([$s['realmname']]);
                    $row = $st->fetch(PDO::FETCH_ASSOC);
                    if (!$row || $st->fetch(PDO::FETCH_ASSOC)) { $s['realmname'] = ''; }
                    else { $s = array_merge($s, $row); }
                } catch (Throwable $e) {
                    error_log('Realm edit lookup: ' . get_class($e));
                    $s['realmname'] = '';
                    $failureMsg = 'Unable to read realm';
                } finally { $pdo = null; }
                if ($s['realmname'] === '' && !isset($failureMsg)) { $failureMsg = 'Selected an empty/invalid realm item'; }
                $s['show_form'] = ($s['realmname'] !== '');
                $s['globals'] = ['realmname' => $s['realmname'], 'selected_realmname' => $s['realmname']];
            }
            return $s;
        },
        'form' => function (array $s) use ($edit): array {
            $types = ['', 'fail-over', 'load-balance', 'client-balance', 'client-port-balance', 'keyed-balance'];
            $tab0 = [[
                'title' => t('title', 'RealmInfo'),
                'fields' => [
                    ['name' => $edit ? 'realmname-presentation' : 'realmname', 'caption' => t('all', 'RealmName'), 'type' => 'text', 'value' => $s['realmname'], 'disabled' => $edit, 'required' => !$edit, 'tooltipText' => t('Tooltip', 'realmNameTooltip')],
                    ['type' => 'select', 'name' => 'type', 'caption' => t('all', 'Type'), 'options' => $types, 'selected_value' => $s['type'] ?? '', 'tooltipText' => t('Tooltip', 'realmTypeTooltip')],
                    ['name' => 'authhost', 'caption' => t('all', 'AuthHost'), 'type' => 'text', 'value' => $s['authhost'] ?? '', 'tooltipText' => t('Tooltip', 'realmAuthhostTooltip')],
                    ['name' => 'accthost', 'caption' => t('all', 'AcctHost'), 'type' => 'text', 'value' => $s['accthost'] ?? '', 'tooltipText' => t('Tooltip', 'realmAccthostTooltip')],
                    ['name' => 'secret', 'caption' => t('all', 'AcctHost'), 'type' => 'text', 'value' => $s['secret'] ?? '', 'tooltipText' => t('Tooltip', 'realmSecretTooltip')],
                ],
            ]];
            if ($edit) { $tab0[] = dalo_audit_fieldset($s); }
            return [
                'tabs' => [
                    ['key' => 'RealmInfo', 'fieldsets' => $tab0],
                    ['key' => 'Advanced', 'fieldsets' => [[
                        'title' => t('title', 'Advanced'),
                        'fields' => [
                            ['type' => 'select', 'name' => 'nostrip', 'caption' => t('all', 'Nostrip'), 'options' => ['yes', 'no'], 'selected_value' => (!empty($s['nostrip']) ? 'yes' : 'no'), 'tooltipText' => t('Tooltip', 'realmNostripTooltip')],
                            ['name' => 'ldflag', 'caption' => t('all', 'Ldflag'), 'type' => 'text', 'value' => $s['ldflag'] ?? '', 'tooltipText' => t('Tooltip', 'realmLdflagTooltip')],
                            ['name' => 'hints', 'caption' => t('all', 'Hints'), 'type' => 'text', 'value' => $s['hints'] ?? '', 'tooltipText' => t('Tooltip', 'realmHintsTooltip')],
                            ['name' => 'notrealm', 'caption' => t('all', 'Notrealm'), 'type' => 'text', 'value' => $s['notrealm'] ?? '', 'tooltipText' => t('Tooltip', 'realmNotrealmTooltip')],
                        ],
                    ]]],
                ],
                'hidden' => $edit ? ['realmname' => $s['realmname']] : [],
            ];
        },
    ]);
}

function dalo_crud_proxy(string $mode): void {
    $edit = ($mode === 'edit');
    dalo_render_form_page([
        'intro' => $edit ? 'mngradproxysedit.php' : 'mngradproxysnew.php',
        'help' => $edit ? 'mngradproxysedit' : 'mngradproxysnew',
        'selectbox' => true,
        'handler' => function () use ($edit): array {
            global $configValues, $operator, $failureMsg, $successMsg, $logAction;
            include_once dirname(__DIR__) . '/include/management/realmProxyPdo.php';
            $s = ['proxyname' => '', 'retry_delay' => '', 'retry_count' => '', 'dead_time' => '', 'default_fallback' => '', 'internal_id' => 0];
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
            $item = '';
            if ($edit) {
                $raw = ($isPost ? $_POST : $_GET)['item'] ?? null;
                if (is_string($raw) && preg_match('/^proxy-([1-9][0-9]*)$/D', $raw, $m)) { $item = $raw; $s['internal_id'] = (int)$m[1]; }
            }
            if ($isPost) {
                if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                else {
                    try {
                        if ($edit && $item === '') { throw new InvalidArgumentException('Invalid proxy item'); }
                        if (!$edit) { $s = array_merge($s, realm_proxy_fields('proxy', $_POST)); }
                        $res = realm_proxy_mutate($configValues, $_SESSION['location_name'] ?? 'default', $operator, 'proxy', $edit ? 'edit' : 'create', $_POST);
                        $successMsg = $edit
                            ? 'Successfully updated proxy'
                            : sprintf('Successfully inserted new proxy in db [<a href="mng-rad-proxys-edit.php?item=%s">Edit</a>]', urlencode('proxy-' . $res['id']));
                        $logAction .= ($edit ? 'Successfully updated proxy on page: ' : 'Successfully inserted new proxy on page: ');
                    } catch (Throwable $e) {
                        error_log("Proxy $mode page: " . get_class($e));
                        $failureMsg = $e instanceof RealmProxyUncertainException
                            ? 'Realm/proxy state uncertain; verify file and database before retrying'
                            : 'Unable to save proxy and configuration; no change applied';
                    }
                }
            }
            if ($edit) {
                $pdo = null;
                try {
                    [$pdo, $tables] = realm_proxy_connect($configValues, $_SESSION['location_name'] ?? 'default');
                    $st = $pdo->prepare("SELECT proxyname,retry_delay,retry_count,dead_time,default_fallback,creationdate,creationby,updatedate,updateby FROM {$tables['proxy']} WHERE id=?");
                    $st->execute([$s['internal_id']]);
                    $row = $st->fetch(PDO::FETCH_ASSOC);
                    if (!$row) { $s['internal_id'] = 0; $item = ''; }
                    else { $s = array_merge($s, $row); }
                } catch (Throwable $e) {
                    error_log('Proxy edit lookup: ' . get_class($e));
                    $s['internal_id'] = 0; $item = ''; $failureMsg = 'Unable to read proxy';
                } finally { $pdo = null; }
                if (!$s['internal_id'] && !isset($failureMsg)) { $failureMsg = 'Selected an empty/invalid proxy item'; }
                $s['show_form'] = !empty($s['internal_id']);
                $s['globals'] = ['item' => $item, 'selected_proxy' => $item];
            }
            return $s;
        },
        'form' => function (array $s) use ($edit): array {
            $fs = [[
                'title' => t('title', 'ProxyInfo'),
                'fields' => [
                    ['name' => 'proxyname', 'caption' => t('all', 'ProxyName'), 'type' => 'text', 'value' => $s['proxyname'], 'required' => true, 'tooltipText' => t('Tooltip', 'proxyNameTooltip')],
                    ['name' => 'retry_delay', 'caption' => t('all', 'RetryDelay'), 'type' => 'number', 'value' => $s['retry_delay'], 'tooltipText' => t('Tooltip', 'proxyRetryDelayTooltip')],
                    ['name' => 'retry_count', 'caption' => t('all', 'RetryCount'), 'type' => 'number', 'value' => $s['retry_count'], 'tooltipText' => t('Tooltip', 'proxyRetryCountTooltip')],
                    ['name' => 'dead_time', 'caption' => t('all', 'DeadTime'), 'type' => 'number', 'value' => $s['dead_time'], 'tooltipText' => t('Tooltip', 'proxyDeadTimeTooltip')],
                    ['name' => 'default_fallback', 'caption' => t('all', 'DefaultFallback'), 'type' => 'number', 'value' => $s['default_fallback'], 'tooltipText' => t('Tooltip', 'proxyDefaultFallbackTooltip')],
                ],
            ]];
            if ($edit) { $fs[] = dalo_audit_fieldset($s); }
            return ['fieldsets' => $fs, 'hidden' => $edit ? ['item' => sprintf('proxy-%d', $s['internal_id'])] : []];
        },
    ]);
}

function dalo_crud_attribute(string $mode): void {
    $edit = ($mode === 'edit');
    dalo_render_form_page([
        'intro' => $edit ? 'mngradattributesedit.php' : 'mngradattributesnew.php',
        'help' => $edit ? 'mngradattributesedit' : 'mngradattributesnew',
        'back_link' => !$edit,
        'handler' => function () use ($edit): array {
            global $configValues, $valid_attributeTypes, $valid_ops, $valid_recommendedHelpers, $failureMsg, $successMsg, $logAction, $logDebugSQL;
            require_once __DIR__ . '/dictionary_pages_pdo.php';
            $s = ['vendor' => '', 'attribute' => '', 'type' => '', 'op' => '', 'table' => '', 'helper' => '', 'tooltip' => '', 'exists' => false];
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
            if (!$edit) {
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                    else {
                        try {
                            $f = dalo_dictionary_fields($_POST, $valid_attributeTypes, $valid_ops, $valid_recommendedHelpers);
                            $s = array_merge($s, ['vendor' => $f['vendor'], 'attribute' => $f['attribute'], 'type' => $f['type'], 'op' => $f['recommendedOP'], 'table' => $f['recommendedTable'], 'helper' => $f['recommendedHelper'], 'tooltip' => $f['recommendedTooltip']]);
                            $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                            if (dalo_dictionary_create($pdo, $configValues, $f)) {
                                $url = 'mng-rad-attributes-edit.php?' . http_build_query(['vendor' => $f['vendor'], 'attribute' => $f['attribute']], '', '&', PHP_QUERY_RFC3986);
                                $aEnc = dalo_esc($f['attribute']);
                                $successMsg = sprintf('The new attribute has been inserted in the dictionary (attribute: %s, vendor: %s) [<a href="%s" title="Edit">%s</a>]', $aEnc, dalo_esc($f['vendor']), dalo_esc($url), $aEnc);
                                $logAction .= 'Added dictionary attribute on page: ';
                            } else { $failureMsg = 'An attribute with the same name is already present in the dictionary'; }
                            $logDebugSQL = 'dictionary existence check; INSERT INTO configured dictionary (bound values);';
                        } catch (Throwable $e) { $failureMsg = 'Could not add dictionary attribute'; }
                    }
                }
                return $s;
            }
            try {
                $src = $isPost ? $_POST : $_GET;
                $s['vendor'] = dalo_dictionary_text(dalo_dictionary_request_field($src, 'vendor'), 32, true);
                $s['attribute'] = dalo_dictionary_text(dalo_dictionary_request_field($src, 'attribute'), 64, true);
                $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                $tbl = dalo_dictionary_table($configValues);
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                    else {
                        $f = dalo_dictionary_fields($_POST, $valid_attributeTypes, $valid_ops, $valid_recommendedHelpers);
                        if (dalo_dictionary_edit($pdo, $configValues, $f)) {
                            $successMsg = sprintf('Attribute information has been updated in the dictionary (attribute: %s, vendor: %s)', dalo_esc($s['attribute']), dalo_esc($s['vendor']));
                            $logAction .= 'Updated dictionary metadata on page: ';
                            $logDebugSQL = 'UPDATE configured dictionary SET metadata (bound values);';
                        } else { $failureMsg = 'Dictionary attribute no longer exists'; }
                    }
                }
                $rows = dalo_dictionary_read($pdo, $tbl, $s['vendor'], $s['attribute']);
                if (count($rows) > 0) {
                    $r = $rows[0];
                    $s = array_merge($s, ['exists' => true, 'type' => $r['Type'], 'op' => $r['RecommendedOP'], 'table' => $r['RecommendedTable'], 'helper' => $r['RecommendedHelper'], 'tooltip' => $r['RecommendedTooltip']]);
                } elseif (!isset($failureMsg)) { $failureMsg = 'Dictionary attribute not found'; }
            } catch (Throwable $e) { $failureMsg = 'Could not load or update dictionary attribute'; }
            $s['show_form'] = (!isset($successMsg) && $s['exists'] && $s['vendor'] !== '' && $s['attribute'] !== '');
            return $s;
        },
        'form' => function (array $s) use ($edit): array {
            global $datalist_attributeTypes, $valid_ops, $valid_recommendedHelpers;
            $pfx = $edit ? 'recommended' : 'Recommended';
            return [
                'fieldsets' => [[
                    'title' => t('title', 'VendorAttribute'),
                    'fields' => [
                        ['name' => $edit ? 'vendor_presentation' : 'vendor', 'caption' => t('all', 'VendorName'), 'type' => 'text', 'disabled' => $edit, 'value' => $s['vendor'], 'tooltipText' => t('Tooltip', 'vendorNameTooltip')],
                        ['name' => $edit ? 'attribute_presentation' : 'attribute', 'caption' => t('all', 'Attribute'), 'type' => 'text', 'disabled' => $edit, 'value' => $s['attribute'], 'tooltipText' => t('Tooltip', 'attributeTooltip')],
                        ['name' => 'type', 'caption' => t('all', 'Type'), 'type' => 'text', 'datalist' => $datalist_attributeTypes, 'value' => $s['type'], 'tooltipText' => t('Tooltip', 'typeTooltip')],
                        ['name' => $pfx . 'OP', 'caption' => t('all', 'RecommendedOP'), 'type' => 'text', 'datalist' => $valid_ops, 'value' => $s['op'], 'tooltipText' => t('Tooltip', 'RecommendedOPTooltip')],
                        ['name' => $pfx . 'Table', 'caption' => t('all', 'RecommendedTable'), 'type' => 'text', 'datalist' => ['check', 'reply'], 'value' => $s['table'], 'tooltipText' => t('Tooltip', 'RecommendedTableTooltip')],
                        ['name' => $pfx . 'Helper', 'caption' => t('all', 'RecommendedHelper'), 'type' => 'text', 'datalist' => $valid_recommendedHelpers, 'value' => $s['helper'], 'tooltipText' => t('Tooltip', 'RecommendedHelperTooltip')],
                        ['name' => $pfx . 'Tooltip', 'caption' => t('all', 'RecommendedTooltip'), 'type' => 'textarea', 'content' => $s['tooltip'], 'tooltipText' => t('Tooltip', 'RecommendedTooltipTooltip')],
                    ],
                ]],
                'hidden' => $edit ? ['vendor' => $s['vendor'], 'attribute' => $s['attribute']] : [],
            ];
        },
    ]);
}

function dalo_crud_usergroup(string $mode): void {
    $edit = ($mode === 'edit');
    dalo_render_form_page([
        'intro' => $edit ? 'mngradusergroupedit' : 'mngradusergroupnew.php',
        'help' => $edit ? 'mngradusergroupedit' : 'mngradusergroupnew',
        'selectbox' => true,
        'extra_js' => $edit ? ['static/js/productive_funcs.js'] : [],
        'back_link' => !$edit,
        'handler' => function () use ($edit): array {
            global $configValues, $failureMsg, $successMsg, $logAction;
            include_once dirname(__DIR__) . '/include/management/functions.php';
            require_once __DIR__ . '/user_group_pages_pdo.php';
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
            $in = $isPost ? $_POST : $_GET;
            $s = [
                'username' => is_string($in['username'] ?? null) ? trim($in['username']) : '',
                'groupname' => is_string($in['group'] ?? null) ? trim($in['group']) : '',
                'current_group' => is_string($in['current_group'] ?? null) ? trim($in['current_group']) : '',
                'priority' => 0,
            ];
            $pdo = null;
            if (!$edit) {
                $s['priority'] = normalize_user_group_priority($s['groupname'], is_scalar($_POST['priority'] ?? null) ? $_POST['priority'] : 0);
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                    else {
                        try {
                            $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                            dalo_usergroup_create($pdo, $configValues, $_POST['username'] ?? null, $_POST['group'] ?? null, $_POST['priority'] ?? 0);
                            $successMsg = sprintf('Added new user-group mapping (%s &isin; %s) [<a href="mng-rad-usergroup-edit.php?username=%s&current_group=%s">Edit</a>]', dalo_esc($s['username']), dalo_esc($s['groupname']), urlencode($s['username']), urlencode($s['groupname']));
                            $logAction = 'Added user-group mapping on page: ';
                        } catch (Throwable $e) {
                            $failureMsg = 'Unable to create user-group mapping: invalid input, existing mapping or database operation failed';
                            $logAction = 'User-group creation failed on page: ';
                        } finally { $pdo = null; }
                    }
                }
                $s['show_form'] = true;
                return $s;
            }
            if ($isPost) {
                if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                else {
                    try {
                        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                        dalo_usergroup_edit($pdo, $configValues, $_POST['username'] ?? null, $_POST['current_group'] ?? null, $_POST['group'] ?? null, $_POST['priority'] ?? 0);
                        $successMsg = 'Updated user-group mapping';
                        $logAction = 'Updated user-group mapping on page: ';
                        $s['current_group'] = $s['groupname'];
                    } catch (Throwable $e) {
                        $failureMsg = 'Unable to update user-group mapping: invalid or stale selection or database operation failed';
                        $logAction = 'User-group update failed on page: ';
                    } finally { $pdo = null; }
                }
            }
            try {
                $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                $tbl = dalo_usergroup_table($configValues, 'CONFIG_DB_TBL_RADUSERGROUP');
                $row = dalo_usergroup_query($pdo, "SELECT username,groupname,priority FROM $tbl WHERE username=? AND groupname=? ORDER BY id LIMIT 1", [$s['username'], $s['current_group']])->fetch(PDO::FETCH_NUM);
                if ($row) { [$s['username'], $s['groupname'], $s['priority']] = $row; }
                else { $s['username'] = $s['current_group'] = ''; if (!isset($failureMsg)) { $failureMsg = 'The user-group mapping is empty or invalid'; } }
            } catch (Throwable $e) {
                $s['username'] = $s['current_group'] = '';
                if (!isset($failureMsg)) { $failureMsg = 'Unable to load user-group mapping'; }
            } finally { $pdo = null; }
            $uEnc = dalo_esc($s['username']);
            if ($uEnc !== '') { $s['title_suffix'] = " $uEnc"; }
            $s['show_form'] = ($s['username'] !== '' && $s['current_group'] !== '');
            $s['globals'] = ['usernameList' => $uEnc];
            return $s;
        },
        'form' => function (array $s) use ($edit): array {
            global $failureMsg;
            $groups = get_groups();
            if (!$edit) { array_unshift($groups, ''); }
            $curGroup = $edit ? $s['groupname'] : (isset($failureMsg) ? $s['groupname'] : '');
            $prioVal = $edit ? normalize_user_group_priority($s['groupname'], $s['priority']) : (isset($failureMsg) ? $s['priority'] : '0');
            $prioField = ['id' => 'priority', 'name' => 'priority', 'caption' => t('all', 'Priority'), 'type' => 'number', 'min' => '-1', 'value' => $prioVal];
            if (($edit || isset($failureMsg)) && is_disabled_users_group($curGroup)) {
                $prioField['title'] = 'Reserved disabled-users group; priority is locked to -1 so it is evaluated before normal groups.';
            }
            if ($edit) {
                $fields = [
                    ['name' => 'username-presentation', 'caption' => t('all', 'Username'), 'type' => 'text', 'value' => $s['username'], 'tooltipText' => t('Tooltip', 'usernameTooltip'), 'disabled' => true],
                    ['name' => 'groupname-presentation', 'caption' => t('all', 'Groupname') . ' (current)', 'type' => 'text', 'value' => $s['groupname'], 'disabled' => true],
                    ['id' => 'group', 'name' => 'group', 'caption' => t('all', 'Groupname') . ' (new)', 'type' => 'select', 'options' => $groups, 'selected_value' => $s['groupname'], 'tooltipText' => t('Tooltip', 'groupTooltip'), 'onchange' => 'setDisabledUsersGroupPriority()'],
                    $prioField,
                ];
            } else {
                $users = get_users();
                array_unshift($users, '');
                $fields = [
                    ['id' => 'username', 'name' => 'username', 'caption' => t('all', 'Username'), 'type' => 'text', 'value' => isset($failureMsg) ? $s['username'] : '', 'tooltipText' => t('Tooltip', 'usernameTooltip'), 'datalist' => $users],
                    ['id' => 'group', 'name' => 'group', 'caption' => t('all', 'Groupname'), 'type' => 'select', 'options' => $groups, 'selected_value' => $curGroup, 'tooltipText' => t('Tooltip', 'groupTooltip'), 'onchange' => 'setDisabledUsersGroupPriority()'],
                    $prioField,
                ];
            }
            $dg = json_encode(DALO_DISABLED_USERS_GROUP);
            $dp = json_encode((string)DALO_DISABLED_USERS_GROUP_PRIORITY);
            return [
                'fieldsets' => [['title' => t('title', 'GroupInfo'), 'fields' => $fields]],
                'hidden' => $edit ? ['username' => $s['username'], 'current_group' => $s['groupname']] : [],
                'after_form' => function () use ($dg, $dp): void {
                    echo "<script>var disabledUsersGroupName={$dg},disabledUsersGroupPriority={$dp};function setDisabledUsersGroupPriority(){var g=document.getElementById('group'),p=document.getElementById('priority');if(!g||!p)return;if(g.value===disabledUsersGroupName){p.value=disabledUsersGroupPriority;p.min=disabledUsersGroupPriority;p.readOnly=true;p.classList.add('bg-body-secondary','text-muted');p.title='Reserved disabled-users group; priority is locked to -1 so it is evaluated before normal groups.';}else{p.min='0';p.readOnly=false;p.classList.remove('bg-body-secondary','text-muted');if(parseInt(p.value,10)<0)p.value='0';p.title='';}}document.addEventListener('DOMContentLoaded',setDisabledUsersGroupPriority);</script>";
                },
            ];
        },
    ]);
}

function dalo_crud_profile(string $mode): void {
    $edit = ($mode === 'edit');
    dalo_render_form_page([
        'intro' => $edit ? 'mngradprofilesedit.php' : 'mngradprofilesnew.php',
        'help' => $edit ? 'mngradprofilesedit' : 'mngradprofilesnew',
        'selectbox' => $edit,
        'extra_js' => $edit
            ? ['static/js/request.js', 'static/js/dynamic_attributes.js']
            : ['static/js/request.js', 'static/js/dynamic_attributes.js', 'static/js/productive_funcs.js'],
        'back_link' => !$edit,
        'handler' => function () use ($edit): array {
            global $configValues, $valid_ops, $failureMsg, $successMsg, $logAction;
            require_once __DIR__ . '/group_profiles_pdo.php';
            $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
            if (!$edit) {
                $profile = '';
                if ($isPost) {
                    if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; }
                    else {
                        $pdo = null;
                        try {
                            $profile = is_string($_POST['profile'] ?? null) ? trim($_POST['profile']) : '';
                            $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                            dalo_profile_write($pdo, $configValues, $profile, $_POST, $valid_ops, true);
                            $successMsg = sprintf('Successfully added a new profile (<strong>%s</strong>) [<a href="mng-rad-profiles-edit.php?profile_name=%s" title="Edit">Edit</a>]', dalo_esc($profile), urlencode($profile));
                            $logAction = 'Successfully added profile on page: ';
                        } catch (Throwable $e) {
                            $failureMsg = 'Unable to create profile: invalid input, existing name or database operation failed';
                            $logAction = 'Profile creation failed on page: ';
                        } finally { $pdo = null; }
                    }
                }
                return ['profile' => $profile];
            }
            $raw = $isPost ? ($_POST['profile_name'] ?? null) : ($_REQUEST['profile_name'] ?? null);
            $name = is_string($raw) ? trim($raw) : '';
            if (!in_array($name, array_map('strval', array_keys(get_groups())), true)) { $name = ''; }
            $enc = $name !== '' ? dalo_esc($name) : '';
            if ($isPost) {
                if (!dalo_check_post_csrf()) { $failureMsg = 'CSRF token error'; $logAction .= 'CSRF token error on page: '; }
                elseif ($name === '') { $failureMsg = 'You have specified an empty or invalid profile name'; $logAction .= 'Failed updating profile (possible empty or invalid profile name) on page: '; }
                else {
                    $pdo = null;
                    try {
                        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                        dalo_profile_write($pdo, $configValues, $name, $_POST, $valid_ops, false);
                        $successMsg = "Updated attributes for: <b> $enc </b>";
                        $logAction = 'Successfully updated profile on page: ';
                    } catch (Throwable $e) {
                        $failureMsg = 'Unable to update profile: invalid or stale selection or database operation failed';
                        $logAction = 'Profile update failed on page: ';
                    } finally { $pdo = null; }
                }
            }
            if ($name === '' && !isset($failureMsg)) {
                $failureMsg = 'You have specified an empty or invalid profile name';
                $logAction .= 'Failed updating profile (possible empty or invalid profile name) on page: ';
            }
            return [
                'profile' => $name,
                'show_form' => ($name !== ''),
                'title_suffix' => $enc !== '' ? " :: $enc" : '',
                'globals' => ['profile_name' => $name],
            ];
        },
        'form' => function (array $s) use ($edit): array {
            if (!$edit) {
                return [
                    'fieldsets' => [[
                        'title' => t('title', 'ProfileInfo'),
                        'fields' => [['name' => 'profile', 'caption' => 'Profile Name', 'type' => 'text', 'value' => $s['profile']]],
                    ]],
                    'after_fieldsets' => function (): void {
                        global $configValues, $valid_ops;
                        include_once dirname(__DIR__) . '/include/management/attributes.php';
                    },
                ];
            }
            $renderAttrs = function (string $tblKey, string $emptyMsg) use ($s): void {
                global $configValues;
                $pdo = null;
                try {
                    $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
                    $tblName = $configValues[$tblKey];
                    $tbl = dalo_attribute_pdo_table($configValues, $tblName, 'groupname');
                    $dict = dalo_group_table($configValues, 'CONFIG_DB_TBL_DALODICTIONARY');
                    $rows = dalo_group_query($pdo, "SELECT rad.attribute,rad.op,rad.value,dd.type,dd.recommendedTooltip,rad.id FROM $tbl AS rad LEFT JOIN $dict AS dd ON rad.attribute=dd.attribute AND dd.value IS NULL WHERE rad.groupname=?", [$s['profile']])->fetchAll(PDO::FETCH_NUM);
                    echo '<div class="container">';
                    if ($rows) {
                        foreach ($rows as $row) {
                            $r = array_map('dalo_esc', $row);
                            $id = (int)$r[5];
                            $name = sprintf('editValues_%s_%d[]', $tblName, $id);
                            $type = (preg_match('/-Password$/', $r[0]) === 1 && strtolower($configValues['CONFIG_IFACE_PASSWORD_HIDDEN']) == 'yes') ? 'password' : 'text';
                            print_edit_attribute([
                                'onclick' => sprintf("location.href='mng-rad-profiles-del.php?profile_name=%s&id=%d&tablename=%s'", urlencode($s['profile']), $id, $tblName),
                                'attribute' => $r[0], 'select_name' => $name, 'selected_option' => $r[1],
                                'id__attribute' => sprintf('%d__%s', $id, $r[0]), 'type' => $type, 'value' => $r[2],
                                'name' => $name, 'attr_type' => $r[3], 'attr_desc' => $r[4], 'table' => $tblName,
                            ]);
                        }
                        echo '<small class="mt-4 d-block">Notice that for supported password-like attributes, you can just specify a plaintext value. The system will take care of correctly hashing it.</small>';
                    } else {
                        echo '<div class="alert alert-info d-flex align-items-center" role="alert"><i class="bi bi-info-circle-fill me-2"></i><div>' . dalo_esc($emptyMsg) . '</div></div>';
                    }
                    echo '</div>';
                } catch (Throwable $e) {
                    echo '<div class="alert alert-danger">Unable to load profile attributes.</div>';
                } finally { $pdo = null; }
            };
            return [
                'tabs' => [
                    ['key' => 'RADIUSCheck', 'fieldsets' => [['title' => t('title', 'RADIUSCheck'), 'render' => fn() => $renderAttrs('CONFIG_DB_TBL_RADGROUPCHECK', t('messages', 'noCheckAttributesForGroup'))]]],
                    ['key' => 'RADIUSReply', 'fieldsets' => [['title' => t('title', 'RADIUSReply'), 'render' => fn() => $renderAttrs('CONFIG_DB_TBL_RADGROUPREPLY', t('messages', 'noReplyAttributesForGroup'))]]],
                    ['key' => 'Attributes', 'render' => function (): void {
                        global $configValues, $valid_ops;
                        include_once dirname(__DIR__) . '/include/management/attributes.php';
                    }],
                ],
                'hidden' => ['profile_name' => $s['profile']],
            ];
        },
    ]);
}
