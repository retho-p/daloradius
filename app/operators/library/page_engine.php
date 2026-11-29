<?php
/* Declarative page engine for daloRADIUS operator pages (list, delete, form, logs, accounting, config). */
if (strpos($_SERVER['PHP_SELF'] ?? '', '/library/page_engine.php') !== false) {
    http_response_code(404);
    exit;
}

function dalo_op_boot(array $opts = []): void {
    global $configValues, $langCode, $operator, $log, $logAction, $logQuery, $logDebugSQL;
    include_once dirname(__DIR__, 2) . '/common/includes/config_read.php';
    include dirname(__DIR__) . '/library/checklogin.php';
    $operator = $_SESSION['operator_user'];
    if ($opts['perm'] ?? true) {
        include dirname(__DIR__) . '/library/check_operator_perm.php';
    }
    include_once dirname(__DIR__) . '/lang/main.php';
    include_once dirname(__DIR__, 2) . '/common/includes/validation.php';
    include_once dirname(__DIR__, 2) . '/common/includes/layout.php';
    include_once dirname(__DIR__, 2) . '/common/includes/pages_common.php';
    if (!empty($opts['selectbox'])) {
        include_once dirname(__DIR__) . '/include/management/populate_selectbox.php';
    }
    $log = 'visited page: ';
    $logAction = '';
    $logQuery = $opts['logQuery'] ?? '';
    $logDebugSQL = '';
}

function dalo_esc($v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

function dalo_check_post_csrf(): bool {
    return isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) && dalo_check_csrf_token($_POST['csrf_token']);
}

function dalo_check_max_input_vars(): bool {
    $limit = (int)ini_get('max_input_vars');
    return $limit <= 0 || count($_POST, COUNT_RECURSIVE) < $limit;
}

function dalo_pick_order(array $cols, string $defaultBy = '', string $defaultType = 'asc', ?array $whitelist = null): array {
    $keys = $whitelist ?? array_values(array_filter(array_keys($cols), fn($k) => !is_int($k)));
    $by = (isset($_GET['orderBy']) && is_string($_GET['orderBy']) && in_array($_GET['orderBy'], $keys, true))
        ? $_GET['orderBy'] : ($defaultBy !== '' ? $defaultBy : ($keys[0] ?? 'id'));
    $type = (isset($_GET['orderType']) && is_string($_GET['orderType']) && in_array(strtolower($_GET['orderType']), ['asc', 'desc'], true))
        ? strtolower($_GET['orderType']) : $defaultType;
    return [$by, $type];
}

function dalo_render_list_page(array $spec): void {
    global $configValues, $langCode, $operator, $log, $logAction, $logQuery, $logDebugSQL, $failureMsg, $successMsg;
    dalo_op_boot(['logQuery' => $spec['logQuery'] ?? 'performed query for listing of records on page: ', 'selectbox' => !empty($spec['selectbox'])]);
    $_SESSION['PREV_LIST_PAGE'] = $_SERVER['REQUEST_URI'];

    $cols = is_callable($spec['cols']) ? ($spec['cols'])() : $spec['cols'];
    [$orderBy, $orderType] = dalo_pick_order($cols, $spec['defaultOrderBy'] ?? '', $spec['defaultOrderType'] ?? 'asc', $spec['orderWhitelist'] ?? null);
    $pqs = '';
    $ctx = [];
    if (!empty($spec['prepare'])) {
        $ctx = ($spec['prepare'])($orderBy, $orderType);
        if (isset($ctx['pqs'])) { $pqs = (string)$ctx['pqs']; }
        if (isset($ctx['cols'])) { $cols = $ctx['cols']; }
        if (isset($ctx['orderBy'])) { $orderBy = $ctx['orderBy']; }
        if (isset($ctx['orderType'])) { $orderType = $ctx['orderType']; }
        foreach ($ctx['globals'] ?? [] as $gk => $gv) { $GLOBALS[$gk] = $gv; }
    }

    $title = $spec['raw_title'] ?? t('Intro', $spec['intro']);
    if (!empty($ctx['title_suffix'])) { $title .= $ctx['title_suffix']; }
    $help = $ctx['raw_help'] ?? (!empty($spec['help']) ? t('helpPage', $spec['help']) . ($ctx['help_suffix'] ?? '') : '');
    print_html_prologue($title, $langCode, $spec['extra_css'] ?? [], $spec['extra_js'] ?? []);
    print_title_and_help($title, $help);

    if (!empty($spec['before_table'])) { ($spec['before_table'])($ctx); }

    $skipQuery = !empty($ctx['skip']);
    $numrows = 0;
    $rows = [];
    $colspan = count($cols);
    if (!$skipQuery) {
        try {
            $numrows = (int)($spec['count'])($ctx);
        } catch (Throwable $e) {
            $failureMsg = $spec['errorMsg'] ?? 'Unable to load records';
            if (!empty($spec['on_error'])) { ($spec['on_error'])($e); }
        }
    }

    $tabs = !empty($spec['tabs']) ? (is_callable($spec['tabs']) ? ($spec['tabs'])($ctx) : $spec['tabs']) : null;
    $alwaysTabs = $tabs && !empty($spec['tabs_always']);
    $showTabs = $tabs && ($alwaysTabs || $numrows > 0);
    $navkeys = [];
    if ($showTabs) {
        $navkeys = array_map(fn($tb) => [$tb[0], $tb[1]], $tabs);
        print_tab_header($navkeys);
        open_tab_wrapper();
        open_tab($navkeys, 0, true);
    }

    if ($numrows > 0) {
        include dirname(__DIR__, 2) . '/common/includes/pagination.php';
        $drawNumberLinks = strtolower($configValues['CONFIG_IFACE_TABLES_LISTING_NUM']) == 'yes' && $maxPage > 1;
        try {
            $rows = ($spec['rows'])($ctx, $orderBy, $orderType, (int)$offset, (int)$rowsPerPage);
        } catch (Throwable $e) {
            $failureMsg = $spec['errorMsg'] ?? 'Unable to load records';
            if (!empty($spec['on_error'])) { ($spec['on_error'])($e); }
        }
        $perPage = count($rows);

        $params = [
            'num_rows' => $numrows, 'rows_per_page' => $rowsPerPage, 'page_num' => $pageNum,
            'order_by' => $orderBy, 'order_type' => $orderType,
        ];
        if ($pqs !== '') { $params['partial_query_string'] = $pqs; }

        $formName = $spec['form_name'] ?? 'listall';
        if (empty($spec['no_prologue'])) {
            $desc = ['center' => ['draw' => $drawNumberLinks, 'params' => $params]];
            if (!empty($spec['checkbox_name'])) {
                $desc['start'] = ['common_controls' => $spec['checkbox_name']];
                if (!empty($spec['additional_controls'])) {
                    $desc['start']['additional_controls'] = is_callable($spec['additional_controls'])
                        ? ($spec['additional_controls'])($formName, $ctx) : $spec['additional_controls'];
                }
            }
            if (!empty($spec['prologue_end'])) {
                $desc['end'] = is_callable($spec['prologue_end']) ? ($spec['prologue_end'])($ctx) : $spec['prologue_end'];
            }
            print_table_prologue($desc);
        }

        $topDesc = $spec['table_top'] ?? [];
        if (!empty($spec['del_action'])) {
            $topDesc['form'] = ['action' => $spec['del_action'], 'method' => $spec['del_method'] ?? 'POST', 'name' => $formName];
        }
        print_table_top($topDesc);
        printTableHead($cols, $orderBy, $orderType, $pqs);
        print_table_middle();

        if (!empty($spec['custom_tbody'])) {
            ($spec['custom_tbody'])($rows, $ctx, $pageNum, $orderBy, $orderType);
        } else {
            $idx = 0;
            foreach ($rows as $row) {
                $rawRow = $row;
                if (!empty($spec['escape_all'])) {
                    foreach ($row as $k => $v) { $row[$k] = dalo_esc($v); }
                }
                $cells = ($spec['render_row'])($row, $ctx, $idx, $rawRow);
                if ($cells !== null) {
                    print_table_row($cells);
                }
                $idx++;
            }
        }

        $bottomDesc = ['table_foot' => [
            'num_rows' => $numrows, 'rows_per_page' => $perPage,
            'colspan' => $colspan, 'multiple_pages' => $drawNumberLinks,
        ]];
        if (!empty($topDesc['form'])) { $bottomDesc['form'] = $topDesc; }
        print_table_bottom($bottomDesc);
        printLinks(setupLinks_str($pageNum, $maxPage, $orderBy, $orderType, $pqs), $drawNumberLinks);
        if (!empty($spec['after_rows'])) { ($spec['after_rows'])($ctx); }
    } elseif (!$skipQuery) {
        if (!empty($spec['empty_prologue_end'])) {
            print_table_prologue(['end' => is_callable($spec['empty_prologue_end']) ? ($spec['empty_prologue_end'])($ctx) : $spec['empty_prologue_end']]);
        }
        $failureMsg = $failureMsg ?? ($spec['emptyMsg'] ?? 'Nothing to display');
        include_once dirname(__DIR__, 2) . '/common/includes/action_messages.php';
    }

    if ($showTabs) {
        close_tab($navkeys, 0);
        for ($ti = 1; $ti < count($tabs); $ti++) {
            open_tab($navkeys, $ti);
            ($tabs[$ti][2])($ctx);
            close_tab($navkeys, $ti);
        }
        close_tab_wrapper();
    }

    if (!empty($failureMsg)) {
        include_once dirname(__DIR__, 2) . '/common/includes/action_messages.php';
    }
    if (!empty($spec['clear_export_on_empty']) && ($numrows === 0 || !empty($failureMsg))) {
        unset($_SESSION['reportExport'], $_SESSION['reportTable'], $_SESSION['reportQuery'], $_SESSION['reportType']);
    }
    if (!empty($spec['after_table'])) { ($spec['after_table'])($ctx); }

    include dirname(__DIR__) . '/include/config/logging.php';
    $ijs = !empty($spec['inline_js_fn']) ? ($spec['inline_js_fn'])($ctx) : ($spec['inline_js'] ?? '');
    print_footer_and_html_epilogue($ijs);
}

function dalo_t($v): string {
    if (is_callable($v)) { return (string)$v(); }
    if (is_array($v) && count($v) >= 2) { return (string)t($v[0], $v[1]); }
    return (string)($v ?? '');
}

function dalo_render_delete_page(array $spec): void {
    global $configValues, $langCode, $operator, $log, $logAction, $logDebugSQL, $failureMsg, $successMsg;
    dalo_op_boot(['selectbox' => !empty($spec['selectbox'])]);

    $param = $spec['param'] ?? 'item';
    $selected = [];
    $isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';

    if ($isPost) {
        if (!dalo_check_post_csrf()) {
            $failureMsg = 'CSRF token error';
        } elseif (!dalo_check_max_input_vars()) {
            $failureMsg = $spec['truncatedMsg'] ?? 'Selection exceeds server input limit';
        } else {
            try {
                $res = ($spec['delete'])($_POST[$param] ?? null, $_POST);
                if (is_array($res)) {
                    $selected = $res['selected'] ?? [];
                    if (!empty($res['success'])) { $successMsg = $res['success']; }
                    if (!empty($res['failure'])) { $failureMsg = $res['failure']; }
                    if (!empty($res['log'])) { $logAction .= $res['log']; }
                }
            } catch (Throwable $e) {
                $failureMsg = ($spec['errorMap'] ?? null) ? ($spec['errorMap'])($e) : ($spec['deleteError'] ?? 'Unable to delete selected item(s)');
                $logAction .= 'Failed deleting item(s) [' . get_class($e) . '] on page: ';
            }
        }
    } elseif (isset($_GET[$param]) && !empty($spec['preselect'])) {
        try {
            $selected = ($spec['preselect'])($_GET[$param]);
        } catch (Throwable $e) {
            $failureMsg = $spec['invalidMsg'] ?? 'Invalid selection';
        }
    } elseif (isset($_GET[$param])) {
        $raw = is_array($_GET[$param]) ? $_GET[$param] : [$_GET[$param]];
        $selected = array_values(array_filter($raw, fn($v) => is_string($v) && trim($v) !== ''));
    }

    $options = [];
    if (!empty($spec['options'])) {
        try {
            $options = ($spec['options'])();
            $validKeys = !empty($spec['assoc_options']) ? array_keys($options) : array_values($options);
            $selected = array_values(array_intersect($selected, $validKeys));
        } catch (Throwable $e) {
            $failureMsg = $spec['optionsError'] ?? 'Unable to load options';
        }
    }

    $title = $spec['raw_title'] ?? t('Intro', $spec['intro']);
    $help = !empty($spec['help']) ? t('helpPage', $spec['help']) : '';
    print_html_prologue($title, $langCode);
    print_title_and_help($title, $help);
    include_once dirname(__DIR__, 2) . '/common/includes/action_messages.php';

    if (!isset($successMsg) || !empty($spec['keep_form_on_success'])) {
        $isMulti = $spec['multiple'] ?? true;
        $fieldName = $isMulti ? $param . '[]' : $param;
        $formSelected = isset($successMsg) ? [] : $selected;
        $fields = !empty($spec['fields']) ? ($spec['fields'])($options, $formSelected) : [[
            'name' => $fieldName,
            'id' => $param,
            'type' => 'select',
            'caption' => dalo_t($spec['caption'] ?? ''),
            'options' => $options,
            'multiple' => $isMulti,
            'selected_value' => count($formSelected) > 0 ? $formSelected : '',
            'size' => $spec['size'] ?? 5,
            'show_controls' => !empty($spec['show_controls']),
        ]];
        open_form();
        open_fieldset(['title' => dalo_t($spec['fieldset_title'] ?? ''), 'disabled' => ($spec['fieldset_disabled'] ?? (count($options) === 0 && empty($spec['allow_empty_options'])))]);
        foreach ($fields as $f) { print_form_component($f); }
        close_fieldset();
        print_form_component(['name' => 'csrf_token', 'type' => 'hidden', 'value' => dalo_csrf_token()]);
        print_form_component(['type' => 'submit', 'name' => 'submit', 'value' => $spec['submit_label'] ?? t('buttons', 'apply')]);
        close_form();
    }

    print_back_to_previous_page();
    include dirname(__DIR__) . '/include/config/logging.php';
    print_footer_and_html_epilogue();
}

function dalo_audit_fieldset(array $s, string $dateType = 'datetime-local'): array {
    return [
        'title' => 'Other Information',
        'fields' => [
            ['name' => 'creationdate', 'caption' => t('all', 'CreationDate'), 'type' => $dateType, 'disabled' => true, 'value' => $s['creationdate'] ?? ''],
            ['name' => 'creationby', 'caption' => t('all', 'CreationBy'), 'type' => 'text', 'disabled' => true, 'value' => $s['creationby'] ?? ''],
            ['name' => 'updatedate', 'caption' => t('all', 'UpdateDate'), 'type' => $dateType, 'disabled' => true, 'value' => $s['updatedate'] ?? ''],
            ['name' => 'updateby', 'caption' => t('all', 'UpdateBy'), 'type' => 'text', 'disabled' => true, 'value' => $s['updateby'] ?? ''],
        ],
    ];
}

function dalo_render_form_page(array $spec): void {
    global $configValues, $langCode, $operator, $log, $logAction, $logDebugSQL, $failureMsg, $successMsg;
    dalo_op_boot(['selectbox' => !empty($spec['selectbox'])]);

    $state = !empty($spec['handler']) ? ($spec['handler'])() : [];
    foreach ($state['globals'] ?? [] as $gk => $gv) { $GLOBALS[$gk] = $gv; }

    $title = $spec['raw_title'] ?? t('Intro', $spec['intro']);
    $help = !empty($spec['help']) ? t('helpPage', $spec['help']) : '';
    print_html_prologue($title, $langCode, $spec['extra_css'] ?? [], $spec['extra_js'] ?? [], '', $state['head_js'] ?? '');
    if ($spec['show_title'] ?? true) {
        print_title_and_help($title . ($state['title_suffix'] ?? ''), $help);
    }
    include_once dirname(__DIR__, 2) . '/common/includes/action_messages.php';

    $showForm = $state['show_form'] ?? !isset($successMsg);
    if ($showForm && !empty($spec['form'])) {
        $formDef = ($spec['form'])($state);
        if (!empty($formDef['before_tabs'])) { ($formDef['before_tabs'])($state); }
        if (!empty($formDef['tabs'])) {
            $navkeys = array_map(fn($tb) => isset($tb['label']) ? [$tb['key'], $tb['label']] : $tb['key'], $formDef['tabs']);
            print_tab_header($navkeys);
            open_form($formDef['attrs'] ?? []);
            open_tab_wrapper();
            foreach ($formDef['tabs'] as $idx => $tab) {
                open_tab($navkeys, $idx, $idx === 0);
                if (!empty($tab['render'])) {
                    ($tab['render'])($state);
                } else {
                    foreach ($tab['fieldsets'] ?? [] as $fs) {
                        open_fieldset(['title' => $fs['title'] ?? '', 'id' => $fs['id'] ?? '', 'disabled' => !empty($fs['disabled'])]);
                        if (!empty($fs['render'])) { ($fs['render'])($state); }
                        else { foreach ($fs['fields'] ?? [] as $f) { print_form_component($f); } }
                        if (!empty($fs['after_fields'])) { ($fs['after_fields'])($state); }
                        close_fieldset();
                    }
                }
                close_tab($navkeys, $idx);
            }
            close_tab_wrapper();
        } else {
            open_form($formDef['attrs'] ?? []);
            foreach ($formDef['fieldsets'] ?? [] as $fs) {
                open_fieldset(['title' => $fs['title'] ?? '', 'disabled' => !empty($fs['disabled'])]);
                if (!empty($fs['render'])) { ($fs['render'])($state); }
                else { foreach ($fs['fields'] ?? [] as $f) { print_form_component($f); } }
                if (!empty($fs['after_fields'])) { ($fs['after_fields'])($state); }
                close_fieldset();
            }
        }
        if (!empty($formDef['after_fieldsets'])) { ($formDef['after_fieldsets'])($state); }
        foreach ($formDef['hidden'] ?? [] as $hName => $hVal) {
            print_form_component(['name' => $hName, 'type' => 'hidden', 'value' => $hVal]);
        }
        if (empty($formDef['no_submit'])) {
            print_form_component(['name' => 'csrf_token', 'type' => 'hidden', 'value' => dalo_csrf_token()]);
            print_form_component(['type' => 'submit', 'name' => 'submit', 'value' => $formDef['submit'] ?? t('buttons', 'apply')]);
        }
        close_form();
        if (!empty($formDef['after_form'])) { ($formDef['after_form'])($state); }
    }

    if ($spec['back_link'] ?? true) {
        print_back_to_previous_page();
    }
    include dirname(__DIR__) . '/include/config/logging.php';
    print_footer_and_html_epilogue($state['inline_js'] ?? ($spec['inline_js'] ?? ''));
}

function dalo_render_log_page(string $intro, string $help, string $label, string $cfgKey, array $fallbackPaths, array $opts = []): void {
    global $configValues, $langCode, $operator, $log, $count, $filter, $failureMsg;
    dalo_op_boot();
    include_once dirname(__DIR__) . '/library/extensions/system_logs.php';

    $count = filter_var($_GET['count'] ?? 50, FILTER_VALIDATE_INT, ['options' => ['default' => 50, 'min_range' => 1]]);
    $rawFilter = (isset($_GET['filter']) && is_string($_GET['filter'])) ? $_GET['filter'] : '';
    if (!empty($opts['allowed_filters'])) {
        $cand = !empty($opts['upper']) ? strtoupper($rawFilter) : $rawFilter;
        $filter = in_array($cand, $opts['allowed_filters'], true) ? $cand : '';
    } else {
        $filter = $rawFilter;
    }

    $title = sprintf('%s &bull; lines: %d', t('Intro', $intro), $count);
    if ($filter !== '') {
        $title .= sprintf(', filter: %s', dalo_esc($filter));
    }
    print_html_prologue($title, $langCode);
    print_title_and_help($title, t('helpPage', $help));

    if (!empty($opts['require_config']) && empty($configValues[$cfgKey])) {
        $failureMsg = sprintf('The system could not locate your <em>%s</em>.<br>Please specify its location in the <a href="config-logging.php">%s</a> section.',
            $label, t('button', 'LoggingSettings'));
    } else {
        $paths = $fallbackPaths;
        if ($cfgKey !== '' && !empty($configValues[$cfgKey])) {
            array_unshift($paths, $configValues[$cfgKey]);
        }
        $failureMsg = print_system_log($paths, $label, $filter, $count);
    }

    include dirname(__DIR__, 2) . '/common/includes/action_messages.php';
    include dirname(__DIR__) . '/include/config/logging.php';
    print_footer_and_html_epilogue();
}

function dalo_render_radacct_page(string $source, array $opts = []): void {
    global $configValues, $langCode, $operator, $log, $logQuery, $logDebugSQL, $failureMsg,
           $username, $startdate, $enddate, $ipaddress, $nasipaddress, $hotspot;
    dalo_op_boot();
    require_once dirname(__DIR__) . '/library/accounting_pages_pdo.php';
    unset($_SESSION['reportExport'], $_SESSION['reportTable'], $_SESSION['reportQuery'], $_SESSION['reportType']);
    try {
        dalo_accounting_validate_request($_GET);
    } catch (Throwable $e) {
        http_response_code(400);
        exit('Invalid accounting filters');
    }
    if (isset($_REQUEST['page']) && !is_string($_REQUEST['page'])) { $_REQUEST['page'] = '1'; }

    $filters = [];
    $pqsParts = [];
    $valid = true;
    $titleSuffix = '';
    $showAccordion = false;

    if ($source === 'acct-username') {
        $username = dalo_accounting_scalar($_GET, 'username');
        $valid = ($username !== '');
        if ($valid) { $filters['username'] = $username; $pqsParts[] = 'username=' . urlencode($username); }
        $logQuery = 'performed query ' . ($valid ? "for [$username] " : '') . 'on page: ';
        $showAccordion = $valid;
    } elseif ($source === 'acct-date') {
        $username = dalo_accounting_scalar($_GET, 'username');
        $def = date_range_default('current_month');
        $startdate = dalo_accounting_date($_GET, 'startdate', $def['start']);
        $enddate = dalo_accounting_date($_GET, 'enddate', $def['end']);
        $filters = ['startdate' => $startdate, 'enddate' => $enddate, 'username' => $username];
        if ($startdate !== '') { $pqsParts[] = 'startdate=' . $startdate; }
        if ($enddate !== '') { $pqsParts[] = 'enddate=' . $enddate; }
        if ($username !== '') { $pqsParts[] = 'username=' . urlencode($username); }
        $logQuery = "performed query for user [$username] and start date [$startdate] and end date [$enddate] on page: ";
        $showAccordion = ($username !== '');
    } elseif ($source === 'acct-ipaddress') {
        $ipaddress = (isset($_GET['ipaddress']) && is_string($_GET['ipaddress']) && preg_match(LOOSE_IP_REGEX, $_GET['ipaddress'])) ? $_GET['ipaddress'] : '';
        $filters = ['ipaddress' => $ipaddress];
        if ($ipaddress !== '') { $pqsParts[] = 'ipaddress=' . urlencode($ipaddress); }
        $logQuery = sprintf('performed query for %s on page: ', $ipaddress !== '' ? "IP address [$ipaddress]" : 'all IP addresses');
    } elseif ($source === 'acct-nasipaddress') {
        $nasipaddress = (isset($_GET['nasipaddress']) && is_string($_GET['nasipaddress']) && preg_match(LOOSE_IP_REGEX, $_GET['nasipaddress'])) ? $_GET['nasipaddress'] : '';
        $filters = ['nasipaddress' => $nasipaddress];
        if ($nasipaddress !== '') { $pqsParts[] = 'nasipaddress=' . urlencode($nasipaddress); }
        $logQuery = sprintf('performed query for %s on page: ', $nasipaddress !== '' ? "NAS IP address [$nasipaddress]" : 'all NAS IP addresses');
    } elseif ($source === 'acct-hotspot-accounting') {
        $hotspot = dalo_accounting_hotspots($_GET);
        $filters = ['hotspot' => $hotspot];
        foreach ($hotspot as $h) { $pqsParts[] = 'hotspot[]=' . urlencode($h); }
        if (count($hotspot) > 0) {
            $titleSuffix = ' :: ' . dalo_esc($hotspot[0]) . (count($hotspot) > 1 ? ', &hellip;' : '');
        }
        $logQuery = count($hotspot) ? sprintf('performed accounting query for %d hotspot(s) on page: ', count($hotspot)) : 'performed accounting query on page: ';
    } else {
        $logQuery = 'performed query for all accounting records on page: ';
    }

    $cols = [
        'radacctid' => t('all', 'ID'), 'name' => t('all', 'HotSpot'), 'username' => t('all', 'Username'),
        'framedipaddress' => t('all', 'IPAddress'), 'acctstarttime' => t('all', 'StartTime'), 'acctstoptime' => t('all', 'StopTime'),
        'acctsessiontime' => t('all', 'TotalTime'), 'acctinputoctets' => t('all', 'Upload'), 'acctoutputoctets' => t('all', 'Download'),
        'acctterminatecause' => t('all', 'Termination'), 'nasipaddress' => t('all', 'NASIPAddress'),
    ];
    [$orderBy, $orderType] = dalo_pick_order($cols, 'radacctid', 'desc');
    $pqs = $pqsParts ? '&' . implode('&', $pqsParts) : '';

    $extraJs = ['static/js/request.js', 'static/js/readonly_info.js'];
    if ($showAccordion) { $extraJs[] = 'static/js/pages_common.js'; }
    $title = t('Intro', $opts['intro']);
    print_html_prologue($title, $langCode, [], $extraJs);
    print_title_and_help($title . $titleSuffix, t('helpPage', $opts['help']));

    $pdo = null;
    $numrows = 0;
    if ($valid) {
        $_SESSION['reportType'] = 'accountingGeneric';
        $_SESSION['reportExport'] = ['source' => $source, 'type' => 'accountingGeneric', 'filters' => $filters];
        $rows = [];
        try {
            $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
            [$sql, $bindings] = dalo_accounting_query($source, $filters, $configValues);
            $numrows = dalo_accounting_count($pdo, $sql, $bindings, $configValues);
        } catch (Throwable $e) {
            dalo_accounting_failure($e);
        }

        if ($numrows > 0) {
            include dirname(__DIR__, 2) . '/common/includes/pagination.php';
            $drawNumberLinks = strtolower($configValues['CONFIG_IFACE_TABLES_LISTING_NUM']) == 'yes' && $maxPage > 1;
            try {
                $rows = dalo_accounting_rows($pdo, $sql, $bindings, $source, $orderBy, $orderType, $offset, $rowsPerPage);
            } catch (Throwable $e) {
                dalo_accounting_failure($e);
            }
            $params = ['num_rows' => $numrows, 'rows_per_page' => $rowsPerPage, 'page_num' => $pageNum,
                       'order_by' => $orderBy, 'order_type' => $orderType];
            if ($pqs !== '') { $params['partial_query_string'] = $pqs; }
            $desc = ['center' => ['draw' => $drawNumberLinks, 'params' => $params], 'end' => isset($failureMsg) ? [] : [get_csv_export_control()]];
            print_table_prologue($desc);
            print_table_top(['class' => 'table-sm']);
            printTableHead($cols, $orderBy, $orderType, $pqs);
            print_table_middle();

            $count = 0;
            foreach ($rows as $row) {
                $rawUser = (string)($row[2] ?? '');
                $rawHs = (string)($row[1] ?? '');
                $r = array_map(fn($v) => dalo_esc($v), $row);
                [$id, $hs, $u, $ip, $st, $sp, $dur, $up, $dn, $term, $nas] = $r;

                if ($rawHs !== '' && dalo_accounting_exists($pdo, $rawHs, 'CONFIG_DB_TBL_DALOHOTSPOTS')) {
                    $aid = 'divContainerHotspotInfo_' . $count;
                    $t1 = get_tooltip_list_str(['subject' => $hs, 'onclick' => "daloInfo.hotspot('$aid','hotspot=" . urlencode($rawHs) . "')", 'ajax_id' => $aid,
                        'actions' => [['href' => 'mng-hs-edit.php?name=' . urlencode($rawHs), 'label' => t('Tooltip', 'HotspotEdit')],
                                      ['href' => 'acct-hotspot-compare.php', 'label' => t('all', 'Compare')]]]);
                } else { $t1 = $hs !== '' ? $hs : '(n/a)'; }

                if ($rawUser !== '' && ($source !== 'acct-username' || dalo_accounting_exists($pdo, $rawUser, 'CONFIG_DB_TBL_RADCHECK'))) {
                    $aid = 'divContainerUserInfo_' . $count;
                    $acts = [];
                    if ($source !== 'acct-username' && dalo_accounting_exists($pdo, $rawUser, 'CONFIG_DB_TBL_RADACCT')) {
                        $acts[] = ['href' => 'acct-username.php?username=' . urlencode($rawUser), 'label' => t('button', 'UserAccounting')];
                    }
                    if (dalo_accounting_exists($pdo, $rawUser, 'CONFIG_DB_TBL_RADCHECK')) {
                        $acts[] = ['href' => 'mng-edit.php?username=' . urlencode($rawUser), 'label' => t('Tooltip', 'UserEdit')];
                    }
                    $t2 = get_tooltip_list_str(['subject' => $u, 'onclick' => "daloInfo.user('$aid','username=" . urlencode($rawUser) . "')", 'ajax_id' => $aid, 'actions' => $acts]);
                } else { $t2 = $u !== '' ? $u : '(n/a)'; }

                $t3 = preg_match(LOOSE_IP_REGEX, $ip) ? get_tooltip_list_str(['subject' => $ip, 'actions' => [['href' => 'acct-ipaddress.php?ipaddress=' . urlencode($ip), 'label' => t('button', 'IPAccounting')]]]) : ($ip !== '' ? $ip : '(n/a)');
                $t4 = preg_match(LOOSE_IP_REGEX, $nas) ? get_tooltip_list_str(['subject' => $nas, 'actions' => [['href' => 'acct-nasipaddress.php?nasipaddress=' . urlencode($nas), 'label' => t('button', 'NASIPAccounting')]]]) : ($nas !== '' ? $nas : '(n/a)');

                print_table_row([$id, $t1, $t2, $t3, $st, $sp, time2str($dur, true), toxbyte($up), toxbyte($dn), $term, $t4]);
                $count++;
            }

            print_table_bottom(['table_foot' => ['num_rows' => $numrows, 'rows_per_page' => count($rows), 'colspan' => count($cols), 'multiple_pages' => $drawNumberLinks]]);
            printLinks(setupLinks_str($pageNum, $maxPage, $orderBy, $orderType, $pqs), $drawNumberLinks);
        } else {
            $failureMsg = $failureMsg ?? 'Nothing to display';
        }

        if ($showAccordion) {
            echo '<div class="accordion m-2" id="accordion-parent">';
            require_once dirname(__DIR__, 2) . '/common/includes/user_reports.php';
            userPlanInformation($username, 1);
            userSubscriptionAnalysis($username, 1);
            userConnectionStatus($username, 1);
            echo '</div>';
        }
    } else {
        $failureMsg = 'Please specify a valid username';
    }

    include dirname(__DIR__, 2) . '/common/includes/action_messages.php';
    include dirname(__DIR__) . '/include/config/logging.php';
    if (empty($numrows) || isset($failureMsg)) {
        unset($_SESSION['reportExport'], $_SESSION['reportTable'], $_SESSION['reportQuery'], $_SESSION['reportType']);
    }
    unset($pdo);
    print_footer_and_html_epilogue($showAccordion ? 'window.onload = function() { setupAccordion() };' : '');
}

function dalo_render_config_page(array $spec): void {
    global $configValues, $langCode, $operator, $log, $logAction, $failureMsg, $successMsg;
    dalo_op_boot();
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!dalo_check_post_csrf()) {
            $failureMsg = 'CSRF token error';
            $logAction .= 'CSRF token error on page: ';
        } else {
            if (($spec['apply'])($_POST, $configValues) !== false) {
                include dirname(__DIR__, 2) . '/common/includes/config_write.php';
            }
        }
    }
    $title = t('Intro', $spec['intro']);
    $help = !empty($spec['help']) ? t('helpPage', $spec['help']) : '';
    print_html_prologue($title, $langCode);
    print_title_and_help($title, $help);
    include_once dirname(__DIR__, 2) . '/common/includes/action_messages.php';

    $formDef = ($spec['form'])($configValues);
    open_form();
    if (!empty($formDef['tabs'])) {
        $navkeys = array_map(fn($t) => [$t['key'], $t['label']], $formDef['tabs']);
        print_tab_header($navkeys);
        open_tab_wrapper();
        foreach ($formDef['tabs'] as $idx => $tab) {
            open_tab($navkeys, $idx, $idx === 0);
            foreach ($tab['fieldsets'] as $fs) {
                open_fieldset(['title' => $fs['title'] ?? '']);
                foreach ($fs['fields'] as $f) { print_form_component($f); }
                close_fieldset();
            }
            close_tab($navkeys, $idx);
        }
        close_tab_wrapper();
    } else {
        foreach ($formDef['fieldsets'] as $fs) {
            open_fieldset(['title' => $fs['title'] ?? '']);
            foreach ($fs['fields'] as $f) { print_form_component($f); }
            close_fieldset();
        }
    }
    print_form_component(['name' => 'csrf_token', 'type' => 'hidden', 'value' => dalo_csrf_token()]);
    print_form_component(['type' => 'submit', 'name' => 'submit', 'value' => t('buttons', 'apply')]);
    close_form();
    include dirname(__DIR__) . '/include/config/logging.php';
    print_footer_and_html_epilogue();
}
