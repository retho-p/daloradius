<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/common/includes/overall_users_table.php') !== false) {
    http_response_code(404);
    exit;
}

function dalo_render_overall_users_table(string $category, bool $isUserPortal = false): void {
    global $configValues;
    $isTraffic = ($category === 'download' || $category === 'upload');
    $metricKey = $category === 'download' ? 'downloads' : ($category === 'upload' ? 'uploads' : 'logins');
    $type = (isset($_GET['type']) && is_string($_GET['type']) && in_array(strtolower($_GET['type']), ['daily', 'monthly', 'yearly'], true))
          ? strtolower($_GET['type']) : 'daily';
    $size = (isset($_GET['size']) && is_string($_GET['size']) && in_array(strtolower($_GET['size']), ['gigabytes', 'megabytes'], true))
          ? strtolower($_GET['size']) : 'megabytes';
    $orderType = (isset($_GET['orderType']) && is_string($_GET['orderType']) && in_array(strtolower($_GET['orderType']), ['desc', 'asc'], true))
               ? strtolower($_GET['orderType']) : 'asc';
    $selected_param = ['daily' => 'day', 'monthly' => 'month', 'yearly' => 'year'][$type];
    $defaultOrder = $isTraffic ? $metricKey : $selected_param;
    $orderBy = (isset($_GET['orderBy']) && is_string($_GET['orderBy']) && in_array(strtolower($_GET['orderBy']), [$metricKey, $selected_param], true))
             ? strtolower($_GET['orderBy']) : $defaultOrder;

    $labels = ['day' => 'Day of month', 'month' => 'Month of year', 'year' => 'Year'];
    $sizeDiv = ['gigabytes' => 1073741824, 'megabytes' => 1048576];
    $shortSize = ['gigabytes' => 'GBs', 'megabytes' => 'MBs'];
    include_once __DIR__ . '/pages_common.php';

    $failureMsg = null;
    $res = [];
    $numrows = 0;

    if ($isUserPortal) {
        require_once dirname(__DIR__, 2) . '/users/library/portal_widgets_pdo.php';
        $username = (string)($_SESSION['login_user'] ?? '');
        $username_enc = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
        $widgetPdo = null;
        try {
            $widgetPdo = dalo_portal_handle($configValues);
            $res = dalo_portal_widget_statistics($widgetPdo, $configValues, $username, $category, $type, $orderBy, $orderType);
            $numrows = count($res);
        } catch (Throwable $e) {
            $failureMsg = 'Portal statistics unavailable';
        } finally {
            $widgetPdo = null;
        }
    } else {
        require_once dirname(__DIR__, 2) . '/operators/library/widget_reads_pdo.php';
        dalo_widget_inputs();
        $username = (isset($_GET['username']) && is_string($_GET['username'])) ? $_GET['username'] : '';
        $username_enc = $username !== '' ? htmlspecialchars($username, ENT_QUOTES, 'UTF-8') : '';
        $widgetPDO = null;
        try {
            $widgetPDO = dalo_widget_open();
            $tbl = dalo_widget_table($configValues, 'CONFIG_DB_TBL_RADACCT');
            $valid = $username !== '' && count(dalo_widget_rows($widgetPDO, "SELECT DISTINCT(username) FROM {$tbl} WHERE username=:u", [':u' => $username])) === 1;
            if ($valid) {
                $agg = $category === 'download' ? 'SUM(AcctOutputOctets)' : ($category === 'upload' ? 'SUM(AcctInputOctets)' : 'COUNT(AcctStartTime)');
                $monthFn = $isTraffic ? "CONCAT(LEFT(MONTHNAME(AcctStartTime), 3), ' (', YEAR(AcctStartTime), ')')" : "CONCAT(MONTHNAME(AcctStartTime), ' (', YEAR(AcctStartTime), ')')";
                if ($type === 'yearly') {
                    $orderClause = $orderBy === 'year' ? "year {$orderType}" : "{$metricKey} {$orderType}, year ASC";
                    $sql = "SELECT YEAR(AcctStartTime) AS year, {$agg} AS {$metricKey} FROM {$tbl} WHERE username=:u AND AcctStopTime>0 GROUP BY year ORDER BY {$orderClause}";
                } elseif ($type === 'monthly') {
                    $orderClause = $orderBy === 'month'
                        ? "YEAR(AcctStartTime) {$orderType}, MONTH(AcctStartTime) {$orderType}"
                        : "{$metricKey} {$orderType}, YEAR(AcctStartTime) ASC, MONTH(AcctStartTime) ASC";
                    $sql = "SELECT {$monthFn}, {$agg} AS {$metricKey} FROM {$tbl} WHERE username=:u AND AcctStopTime>0 GROUP BY YEAR(AcctStartTime), MONTH(AcctStartTime) ORDER BY {$orderClause}";
                } else {
                    $orderClause = $orderBy === 'day' ? "day {$orderType}" : "{$metricKey} {$orderType}, day ASC";
                    $sql = "SELECT DATE(AcctStartTime) AS day, {$agg} AS {$metricKey} FROM {$tbl} WHERE username=:u AND AcctStopTime>0 GROUP BY day ORDER BY {$orderClause}";
                }
                $res = dalo_widget_rows($widgetPDO, $sql, [':u' => $username]);
                $numrows = count($res);
            }
        } catch (Throwable $e) {
            error_log('Overall users stats failed: ' . get_class($e));
            $failureMsg = 'Unable to load statistics';
        } finally {
            $widgetPDO = null;
        }
    }

    if ($numrows > 0) {
        $colCaption = $isTraffic ? ucfirst($metricKey) . ' count in ' . $size : 'Logins/hits count';
        $cols = [$selected_param => $labels[$selected_param], $metricKey => $colCaption];
        $colspan = count($cols);
        include __DIR__ . '/pagination.php';
        $drawNumberLinks = strtolower($configValues['CONFIG_IFACE_TABLES_LISTING_NUM']) == 'yes' && $maxPage > 1;
        $pageRows = array_slice($res, (int)$offset, (int)$rowsPerPage);
        $pqs = $isTraffic
            ? sprintf('&type=%s&size=%s%s&goto_stats=true', $type, $size, $isUserPortal ? '' : '&username=' . urlencode($username))
            : sprintf('&type=%s%s&goto_stats=true', $type, $isUserPortal ? '' : '&username=' . urlencode($username));

        echo '<div class="my-3 text-center">';
        if ($isTraffic) {
            printf('<h4>%s of traffic in %s %s produced by user %s</h4>', $size, $category, $type, $username_enc);
        } else {
            printf('<h4>%s login/hit statistics for user <em>%s</em></h4>', ucfirst($type), $username_enc);
        }
        $params = [
            'num_rows' => $numrows, 'rows_per_page' => $rowsPerPage, 'page_num' => $pageNum,
            'order_by' => $orderBy, 'order_type' => $orderType, 'partial_query_string' => $pqs,
        ];
        print_table_prologue(['center' => ['draw' => $drawNumberLinks, 'params' => $params]]);
        print_table_top();
        printTableHead($cols, $orderBy, $orderType, $pqs);
        print_table_middle();
        foreach ($pageRows as $row) {
            $val = $isTraffic
                ? number_format(floatval((int)$row[1] / $sizeDiv[$size]), 1, '.', '') . ' ' . $shortSize[$size]
                : (string)(int)$row[1];
            echo '<tr><td>' . htmlspecialchars((string)$row[0], ENT_QUOTES, 'UTF-8') . '</td><td>' . $val . '</td></tr>';
        }
        print_table_bottom(['table_foot' => [
            'num_rows' => $numrows, 'rows_per_page' => count($pageRows),
            'colspan' => $colspan, 'multiple_pages' => $drawNumberLinks,
        ]]);
        printLinks(setupLinks_str($pageNum, $maxPage, $orderBy, $orderType, $pqs), $drawNumberLinks);
        echo '</div>';
    } else {
        $noun = $category === 'download' ? 'download(s)' : ($category === 'upload' ? 'upload(s)' : 'login(s)');
        $failureMsg = $failureMsg ?? "No {$noun} found";
    }
    if (!empty($failureMsg)) {
        include __DIR__ . '/action_messages.php';
    }
}
