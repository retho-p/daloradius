<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/common/includes/user_reports.php') !== false) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/pdo_connection.php';
require_once __DIR__ . '/pages_common.php';

if (!function_exists('dalo_ur_pdo')) {
    function dalo_ur_pdo(array $configValues, ?PDO $pdo = null): PDO {
        return $pdo ?? dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
    }

    function dalo_ur_table(array $configValues, string $key): string {
        $name = $configValues[$key] ?? '';
        if (!is_string($name) || !preg_match('/\A[A-Za-z_][A-Za-z0-9_]{0,63}\z/', $name)) {
            throw new InvalidArgumentException('Invalid table configuration: ' . $key);
        }
        return '`' . $name . '`';
    }

    function dalo_ur_rows(PDO $pdo, string $sql, array $params = [], int $mode = PDO::FETCH_NUM): array {
        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll($mode);
    }

    function dalo_ur_username($username): string {
        if (!is_string($username) || trim($username) === '' || strlen($username) > 4096 || strpos($username, "\0") !== false) {
            throw new InvalidArgumentException('Invalid username');
        }
        return trim($username);
    }

    function open_accordion_item($descriptor) {
        $open = !empty($descriptor['open']);
        $label = htmlspecialchars((string)$descriptor['label'], ENT_QUOTES, 'UTF-8');
        $key = 'accordion-item-' . bin2hex(random_bytes(4));
        $parent = !empty($descriptor['parent_id'])
            ? sprintf(' data-bs-parent="#%s"', htmlspecialchars((string)$descriptor['parent_id'], ENT_QUOTES, 'UTF-8'))
            : '';
        $show = $open ? ' show' : '';
        $collapsed = $open ? '' : ' collapsed';
        $expanded = $open ? 'true' : 'false';
        echo "<div class=\"accordion-item\"><h2 class=\"accordion-header\" id=\"{$key}-head\">"
           . "<button class=\"accordion-button{$collapsed}\" type=\"button\" data-bs-toggle=\"collapse\" "
           . "data-bs-target=\"#{$key}-content\" aria-expanded=\"{$expanded}\" aria-controls=\"{$key}-content\">{$label}</button></h2>"
           . "<div id=\"{$key}-content\" class=\"accordion-collapse collapse{$show}\" aria-labelledby=\"{$key}-head\"{$parent}>"
           . '<div class="accordion-body">';
    }

    function close_accordion_item() { echo '</div></div></div>'; }
    function open_accordion_table_wrapper() { echo '<div class="table-responsive">'; }
    function close_accordion_table_wrapper() { echo '</div>'; }

    function dalo_ur_kv_table(array $rows): void {
        open_accordion_table_wrapper();
        echo '<table class="table table-striped">';
        foreach ($rows as $label => $value) {
            printf('<tr><th style="width: 25%%;text-align: right">%s</th><td style="text-align: left">%s</td></tr>',
                htmlspecialchars((string)$label, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'));
        }
        echo '</table>';
        close_accordion_table_wrapper();
    }

    function dalo_ur_unpack($arg3, $arg4, bool $defaultOpen): array {
        $open = $defaultOpen;
        $pdo = null;
        if ($arg3 instanceof PDO) { $pdo = $arg3; }
        elseif (is_bool($arg3)) { $open = $arg3; }
        if ($arg4 instanceof PDO) { $pdo = $arg4; }
        return [$open, $pdo];
    }

    function userSubscriptionAnalysis($username, $drawTable, $arg3 = null, $arg4 = null) {
        global $configValues;
        [$open, $pdo] = dalo_ur_unpack($arg3, $arg4, false);
        $buf = ob_get_level();
        ob_start();
        try {
            $pdo = dalo_ur_pdo($configValues, $pdo);
            $username = dalo_ur_username($username);
            $radacct = dalo_ur_table($configValues, 'CONFIG_DB_TBL_RADACCT');
            $windows = [
                'Global'  => null,
                'Monthly' => [date('Y-m-01'), date('Y-m-01', mktime(0, 0, 0, (int)date('m') + 1, 1, (int)date('Y')))],
                'Weekly'  => [date('Y-m-d', strtotime(date('Y') . 'W' . date('W') . '1')), date('Y-m-d', strtotime(date('Y') . 'W' . date('W') . '7'))],
                'Daily'   => [date('Y-m-d'), date('Y-m-d', mktime(0, 0, 0, (int)date('m'), (int)date('d') + 1, (int)date('Y')))],
            ];
            $metrics = [
                ['label' => 'Session Time', 'col' => 'SUMSession', 'fmt' => 'time'],
                ['label' => 'Download',     'col' => 'SUMDownload', 'fmt' => 'bytes'],
                ['label' => 'Upload',       'col' => 'SUMUpload', 'fmt' => 'bytes'],
                ['label' => 'Traffic',      'col' => 'SUMTraffic', 'fmt' => 'bytes'],
            ];
            $results = [];
            foreach ($windows as $name => $range) {
                $where = $range ? 'AcctStartTime<:end AND AcctStartTime>=:start AND UserName=:u AND acctstoptime>0' : 'UserName=:u AND acctstoptime>0';
                $params = $range ? [':start' => $range[0], ':end' => $range[1], ':u' => $username] : [':u' => $username];
                $sql = "SELECT SUM(AcctSessionTime) AS SUMSession, SUM(AcctOutputOctets) AS SUMDownload,
                               SUM(AcctInputOctets) AS SUMUpload, SUM(AcctInputOctets)+SUM(AcctOutputOctets) AS SUMTraffic
                          FROM {$radacct} WHERE {$where}";
                $results[$name] = dalo_ur_rows($pdo, $sql, $params, PDO::FETCH_ASSOC)[0] ?? [];
            }

            $radcheck = dalo_ur_table($configValues, 'CONFIG_DB_TBL_RADCHECK');
            $radreply = dalo_ur_table($configValues, 'CONFIG_DB_TBL_RADREPLY');
            $radgr = dalo_ur_table($configValues, 'CONFIG_DB_TBL_RADGROUPREPLY');
            $radug = dalo_ur_table($configValues, 'CONFIG_DB_TBL_RADUSERGROUP');

            $data2 = ['Expiration' => 'none', 'Session-Timeout' => 'none', 'Idle-Timeout' => 'none'];
            $r = dalo_ur_rows($pdo, "SELECT Value FROM {$radcheck} WHERE UserName=:u AND Attribute='Expiration'", [':u' => $username]);
            if (isset($r[0][0])) { $data2['Expiration'] = $r[0][0]; }
            $r = dalo_ur_rows($pdo, "SELECT Value FROM {$radreply} WHERE UserName=:u AND Attribute='Session-Timeout'", [':u' => $username]);
            if (isset($r[0][0])) { $data2['Session-Timeout'] = $r[0][0]; }
            $r = dalo_ur_rows($pdo,
                "SELECT Value FROM {$radreply} WHERE UserName=:u1 AND Attribute='Idle-Timeout'
                 UNION SELECT Value FROM {$radgr} WHERE Attribute='Idle-Timeout'
                   AND GroupName IN (SELECT groupname FROM {$radug} WHERE username=:u2 ORDER BY priority) LIMIT 1",
                [':u1' => $username, ':u2' => $username]);
            if (isset($r[0][0])) { $data2['Idle-Timeout'] = $r[0][0]; }

            if ($drawTable == 1) {
                open_accordion_item(['label' => 'Subscription Analysis', 'parent_id' => 'accordion-parent', 'open' => $open]);
                open_accordion_table_wrapper();
                echo '<table class="table table-striped"><tr><th style="width: 25%"></th>';
                foreach (array_keys($windows) as $label) { printf('<th>%s</th>', htmlspecialchars($label, ENT_QUOTES, 'UTF-8')); }
                echo '</tr>';
                foreach ($metrics as $m) {
                    echo '<tr><th style="width: 25%;">' . $m['label'] . '</th>';
                    foreach (array_keys($windows) as $w) {
                        $val = $results[$w][$m['col']] ?? null;
                        $formatted = $val === null ? '(n/a)' : ($m['fmt'] === 'time' ? time2str($val) : toxbyte($val));
                        printf('<td>%s</td>', htmlspecialchars($formatted, ENT_QUOTES, 'UTF-8'));
                    }
                    echo '</tr>';
                }
                echo '</table>';
                close_accordion_table_wrapper();
                dalo_ur_kv_table($data2);
                close_accordion_item();
            }
        } catch (Throwable $error) {
            while (ob_get_level() > $buf) { ob_end_clean(); }
            error_log('Shared user report failed: ' . get_class($error));
            if ($drawTable == 1) { echo '<div class="failure">Unable to load user summary.</div>'; }
            return false;
        } finally {
            if (ob_get_level() > $buf) { ob_end_flush(); }
        }
    }

    function userPlanInformation($username, $drawTable, $arg3 = null, $arg4 = null) {
        global $configValues;
        [$open, $pdo] = dalo_ur_unpack($arg3, $arg4, false);
        $buf = ob_get_level();
        ob_start();
        try {
            $pdo = dalo_ur_pdo($configValues, $pdo);
            $username = dalo_ur_username($username);
            $bp = dalo_ur_table($configValues, 'CONFIG_DB_TBL_DALOBILLINGPLANS');
            $ubi = dalo_ur_table($configValues, 'CONFIG_DB_TBL_DALOUSERBILLINFO');
            $radacct = dalo_ur_table($configValues, 'CONFIG_DB_TBL_RADACCT');
            $row = dalo_ur_rows($pdo,
                "SELECT bp.planTimeType, bp.planName, bp.planTimeBank, bp.planBandwidthUp, bp.planBandwidthDown,
                        bp.planTrafficTotal, bp.planTrafficUp, bp.planTrafficDown, bp.planRecurringPeriod
                   FROM {$bp} AS bp, {$ubi} AS ubi WHERE bp.planname = ubi.planname AND ubi.username = :u",
                [':u' => $username], PDO::FETCH_ASSOC)[0] ?? [];
            $kv = [
                t('all', 'PlanName') => !empty($row['planName']) ? $row['planName'] : '(n/a)',
                t('all', 'PlanRecurringPeriod') => !empty($row['planRecurringPeriod']) ? $row['planRecurringPeriod'] : '(n/a)',
                t('all', 'PlanTimeType') => !empty($row['planTimeType']) ? $row['planTimeType'] : '(n/a)',
                'Plan Bandwidth Download' => !empty($row['planBandwidthDown']) ? $row['planBandwidthDown'] : '(n/a)',
                'Plan Bandwidth Upload' => !empty($row['planBandwidthUp']) ? $row['planBandwidthUp'] : '(n/a)',
            ];
            $acc = dalo_ur_rows($pdo, "SELECT SUM(AcctSessionTime), SUM(AcctOutputOctets), SUM(AcctInputOctets) FROM {$radacct} WHERE username=:u", [':u' => $username])[0] ?? [];
            $pTime = (int)($row['planTimeBank'] ?? 0);
            $pDown = (int)($row['planTrafficDown'] ?? 0);
            $pUp = (int)($row['planTrafficUp'] ?? 0);
            $uTime = (int)($acc[0] ?? 0);
            $uDown = (int)($acc[1] ?? 0);
            $uUp = (int)($acc[2] ?? 0);

            if ($drawTable == 1) {
                open_accordion_item(['label' => 'Plan Information', 'parent_id' => 'accordion-parent', 'open' => $open]);
                open_accordion_table_wrapper();
                echo '<table class="table table-striped"><tr>';
                foreach ([t('all', 'Item'), 'Allowed by plan', t('all', 'Used'), 'Remainning'] as $h) {
                    printf('<th style="width: 25%%">%s</th>', htmlspecialchars($h, ENT_QUOTES, 'UTF-8'));
                }
                echo '</tr>';
                $body = [
                    ['Session Time', time2str($pTime), time2str($uTime), time2str($pTime - $uTime)],
                    ['Session Download', toxbyte($pDown), toxbyte($uDown), toxbyte($pDown ? $pDown - $uDown : 0)],
                    ['Session Upload', toxbyte($pUp), toxbyte($uUp), toxbyte($pUp ? $pUp - $uUp : 0)],
                ];
                foreach ($body as $r) {
                    echo '<tr>';
                    foreach ($r as $v) { printf('<td style="width: 25%%">%s</td>', htmlspecialchars($v, ENT_QUOTES, 'UTF-8')); }
                    echo '</tr>';
                }
                echo '</table>';
                close_accordion_table_wrapper();
                dalo_ur_kv_table($kv);
                close_accordion_item();
            }
        } catch (Throwable $error) {
            while (ob_get_level() > $buf) { ob_end_clean(); }
            error_log('Shared user report failed: ' . get_class($error));
            if ($drawTable == 1) { echo '<div class="failure">Unable to load user summary.</div>'; }
            return false;
        } finally {
            if (ob_get_level() > $buf) { ob_end_flush(); }
        }
    }

    function userConnectionStatus($username, $drawTable, $arg3 = null, $arg4 = null) {
        global $configValues;
        [$open, $pdo] = dalo_ur_unpack($arg3, $arg4, true);
        $buf = ob_get_level();
        ob_start();
        try {
            $pdo = dalo_ur_pdo($configValues, $pdo);
            $username = dalo_ur_username($username);
            $status = dalo_check_user_online($username, $pdo, $configValues);
            $radacct = dalo_ur_table($configValues, 'CONFIG_DB_TBL_RADACCT');
            $row = dalo_ur_rows($pdo,
                "SELECT AcctStartTime,
                        CASE WHEN AcctStopTime IS NULL THEN timestampdiff(SECOND,AcctStartTime,NOW()) ELSE AcctSessionTime END AS AcctSessionTime,
                        AcctInputOctets, AcctOutputOctets,
                        CONCAT(NASIPAddress, ' / Station ID: ', CalledStationId) AS NAS_IP_ID,
                        CONCAT(FramedIPAddress, ' / Station ID: ', CallingStationId) AS User_IP_ID
                   FROM {$radacct} WHERE Username=:u ORDER BY RadAcctId DESC LIMIT 1",
                [':u' => $username], PDO::FETCH_ASSOC)[0] ?? [];
            $kv = [
                'User Status' => $status,
                'Last Connection' => !empty($row['AcctStartTime']) ? $row['AcctStartTime'] : '(n/a)',
                'Online Time' => !empty($row['AcctSessionTime']) ? time2str($row['AcctSessionTime']) : '(n/a)',
                'Network Access Server (NAS)' => !empty($row['NAS_IP_ID']) ? $row['NAS_IP_ID'] : '(n/a)',
                'User Device' => !empty($row['User_IP_ID']) ? $row['User_IP_ID'] : '(n/a)',
                'User Upload' => !empty($row['AcctInputOctets']) ? toxbyte($row['AcctInputOctets']) : '(n/a)',
                'User Download' => !empty($row['AcctOutputOctets']) ? toxbyte($row['AcctOutputOctets']) : '(n/a)',
            ];
            if ($drawTable == 1) {
                open_accordion_item(['label' => 'Session Information', 'parent_id' => 'accordion-parent', 'open' => $open]);
                dalo_ur_kv_table($kv);
                close_accordion_item();
            }
        } catch (Throwable $error) {
            while (ob_get_level() > $buf) { ob_end_clean(); }
            error_log('Shared user report failed: ' . get_class($error));
            if ($drawTable == 1) { echo '<div class="failure">Unable to load user summary.</div>'; }
            return false;
        } finally {
            if (ob_get_level() > $buf) { ob_end_flush(); }
        }
    }

    function dalo_check_user_online($username, PDO $pdo, $configValues) {
        $username = dalo_ur_username($username);
        $radacct = dalo_ur_table($configValues, 'CONFIG_DB_TBL_RADACCT');
        $rows = dalo_ur_rows($pdo,
            "SELECT COUNT(username) FROM {$radacct}
              WHERE (AcctStopTime IS NULL OR AcctStopTime = '0000-00-00 00:00:00') AND Username=:u",
            [':u' => $username]);
        return 'User is ' . ((int)($rows[0][0] ?? 0) > 0 ? 'online' : 'offline');
    }

    function checkUserOnline($username, ?PDO $pdo = null) {
        global $configValues;
        try {
            return dalo_check_user_online($username, dalo_ur_pdo($configValues, $pdo), $configValues);
        } catch (Throwable $error) {
            error_log('User online lookup failed: ' . get_class($error));
            return 'User status unavailable';
        }
    }
}
