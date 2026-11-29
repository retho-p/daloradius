<?php
/* Unified parameterized builders and CSV helpers for all operator exports. */

function dalo_export_table($configValues, $key) {
    if (!isset($configValues[$key]) || !is_string($configValues[$key]) || preg_match('/\A[A-Za-z0-9_]+\z/D', $configValues[$key]) !== 1) {
        throw new InvalidArgumentException('Invalid export table configuration');
    }
    return '`' . $configValues[$key] . '`';
}

function dalo_export_assert_filters($filters, array $allowed, bool $scalarOnly = false): void {
    if (!is_array($filters)) { throw new InvalidArgumentException('Invalid export filters'); }
    foreach ($filters as $k => $v) {
        if (!is_string($k) || !in_array($k, $allowed, true) || ($scalarOnly && (!is_scalar($v) || is_bool($v)))) {
            throw new InvalidArgumentException('Unsupported export filter');
        }
    }
}

function dalo_export_str($filters, string $key): ?string {
    if (!array_key_exists($key, $filters)) { return null; }
    if (!is_string($filters[$key])) { throw new InvalidArgumentException('Invalid export filter value'); }
    return $filters[$key];
}

function dalo_export_accounting_date_filter($filters, $key) {
    $v = dalo_export_str($filters, $key);
    if ($v === null || $v === '') { return $v; }
    if (preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/D', $v, $m) !== 1 || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
        throw new InvalidArgumentException('Invalid export date');
    }
    return $v;
}

function dalo_export_descriptor($session, $get) {
    $type = $get['reportType'] ?? $session['reportType'] ?? null;
    if (!is_string($type)) { throw new InvalidArgumentException('Invalid export type'); }
    if ($type === 'usernameListByGroup') {
        $g = $get['groupname'] ?? null;
        if (!is_string($g) || trim($g) === '') { throw new InvalidArgumentException('Invalid group'); }
        return ['source' => 'mng-rad-profiles-list', 'type' => $type, 'filters' => ['groupname' => trim($g)]];
    }
    $d = $session['reportExport'] ?? null;
    if (!is_array($d) || !isset($d['source'], $d['type'], $d['filters']) || !is_string($d['source']) || !is_string($d['type']) || !is_array($d['filters'])) {
        throw new InvalidArgumentException('Missing export descriptor');
    }
    if ($type === 'reportsBatchTotalUsers') {
        if ($d['source'] !== 'rep-batch-details' || $d['type'] !== 'reportsBatchActiveUsers') { throw new InvalidArgumentException('Invalid batch export descriptor'); }
        $d['type'] = $type;
    } elseif ($type !== $d['type']) {
        throw new InvalidArgumentException('Mismatched export type');
    }
    return $d;
}

function dalo_export_accounting_query($source, $type, $filters, $configValues) {
    if (!is_string($source) || !is_string($type) || !is_array($configValues)) { throw new InvalidArgumentException('Invalid export descriptor'); }
    $t = fn(string $k) => dalo_export_table($configValues, $k);
    if ($source === 'acct-plans-usage') {
        if ($type !== 'reportsPlansUsage') { throw new InvalidArgumentException('Unsupported plan usage export type'); }
        dalo_export_assert_filters($filters, ['username', 'planname', 'startdate', 'enddate']);
        $w = ['ubi.username = ra.username', 'ubi.planname = bp.planname']; $b = [];
        foreach (['username' => 'ubi.username', 'planname' => 'bp.planname'] as $k => $c) {
            if (($v = dalo_export_str($filters, $k)) !== null && $v !== '') { $w[] = "$c = :plan_$k"; $b[":plan_$k"] = $v; }
        }
        if (($sd = dalo_export_accounting_date_filter($filters, 'startdate')) !== null && $sd !== '') { $w[] = 'ra.AcctStartTime >= :plan_startdate'; $b[':plan_startdate'] = $sd; }
        if (($ed = dalo_export_accounting_date_filter($filters, 'enddate')) !== null && $ed !== '') { $w[] = 'ra.AcctStartTime < (:plan_enddate + INTERVAL 1 DAY)'; $b[':plan_enddate'] = $ed; }
        return ['SELECT ubi.username AS username, ubi.planname AS planname, SUM(ra.acctsessiontime) AS sessiontime, SUM(ra.acctinputoctets) AS upload, SUM(ra.acctoutputoctets) AS download, bp.plantimebank AS planTimeBank, bp.planTimeType AS planTimeType FROM ' . $t('CONFIG_DB_TBL_DALOUSERBILLINFO') . ' AS ubi INNER JOIN ' . $t('CONFIG_DB_TBL_RADACCT') . ' AS ra ON ubi.username = ra.username INNER JOIN ' . $t('CONFIG_DB_TBL_DALOBILLINGPLANS') . ' AS bp ON ubi.planname = bp.planname WHERE ' . implode(' AND ', $w) . ' GROUP BY ubi.username ORDER BY username ASC', $b];
    }
    $allowedMap = ['acct-all' => [], 'acct-date' => ['startdate', 'enddate', 'username'], 'acct-hotspot-accounting' => ['hotspot'], 'acct-ipaddress' => ['ipaddress'], 'acct-nasipaddress' => ['nasipaddress'], 'acct-username' => ['username']];
    if (!isset($allowedMap[$source]) || $type !== 'accountingGeneric') { throw new InvalidArgumentException('Unsupported accounting export source'); }
    $allowed = $allowedMap[$source];
    dalo_export_assert_filters($filters, $allowed);
    $w = []; $b = [];
    if (in_array('startdate', $allowed, true) && ($sd = dalo_export_accounting_date_filter($filters, 'startdate')) !== null && $sd !== '') { $w[] = 'ra.AcctStartTime >= :acct_startdate'; $b[':acct_startdate'] = $sd; }
    if (in_array('enddate', $allowed, true) && ($ed = dalo_export_accounting_date_filter($filters, 'enddate')) !== null && $ed !== '') { $w[] = 'ra.AcctStartTime < (:acct_enddate + INTERVAL 1 DAY)'; $b[':acct_enddate'] = $ed; }
    if (in_array('username', $allowed, true) && ($u = dalo_export_str($filters, 'username')) !== null && $u !== '') { $w[] = 'ra.UserName = :acct_username'; $b[':acct_username'] = $u; }
    if ($source === 'acct-ipaddress' && ($ip = dalo_export_str($filters, 'ipaddress')) !== null && $ip !== '') { $w[] = 'ra.FramedIPAddress LIKE :acct_ipaddress'; $b[':acct_ipaddress'] = "%$ip%"; }
    if ($source === 'acct-nasipaddress' && ($nip = dalo_export_str($filters, 'nasipaddress')) !== null && $nip !== '') { $w[] = 'ra.NASIPAddress LIKE :acct_nasipaddress'; $b[':acct_nasipaddress'] = "%$nip%"; }
    if ($source === 'acct-hotspot-accounting' && array_key_exists('hotspot', $filters)) {
        if (!is_array($filters['hotspot'])) { throw new InvalidArgumentException('Invalid hotspot filter'); }
        $phs = [];
        foreach (array_values($filters['hotspot']) as $i => $h) {
            if (!is_string($h)) { throw new InvalidArgumentException('Invalid hotspot filter value'); }
            $phs[] = ":acct_hotspot_$i"; $b[":acct_hotspot_$i"] = $h;
        }
        if ($phs) { $w[] = 'hs.name IN (' . implode(', ', $phs) . ')'; }
    }
    $sql = 'SELECT ra.RadAcctId, hs.name AS hotspot, ra.UserName, ra.FramedIPAddress, ra.AcctStartTime, ra.AcctStopTime, ra.AcctSessionTime, ra.AcctInputOctets, ra.AcctOutputOctets, ra.AcctTerminateCause, ra.NASIPAddress FROM '
         . $t('CONFIG_DB_TBL_RADACCT') . ' AS ra LEFT JOIN ' . $t('CONFIG_DB_TBL_DALOHOTSPOTS') . ' AS hs ON ra.calledstationid = hs.mac'
         . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY ra.RadAcctId DESC';
    return [$sql, $b];
}

function dalo_export_batch_query($source, $type, $filters, $configValues) {
    $sup = ['rep-batch-list' => ['reportsBatchList'], 'mng-batch-list' => ['reportsBatchList'], 'rep-batch-details' => ['reportsBatchActiveUsers', 'reportsBatchTotalUsers'], 'bill-invoice-report' => ['reportsInvoiceList']];
    if (!is_string($source) || !is_string($type) || !is_array($filters) || !is_array($configValues) || !isset($sup[$source]) || !in_array($type, $sup[$source], true)) {
        throw new InvalidArgumentException('Unsupported batch export source/type');
    }
    $t = fn(string $k) => dalo_export_table($configValues, $k);
    if ($type === 'reportsBatchList') {
        dalo_export_assert_filters($filters, []);
        $act = $source === 'rep-batch-list' ? 'COUNT(DISTINCT(ra.username)) AS active_users' : 'NULL AS active_users';
        $join = $source === 'rep-batch-list' ? ' LEFT JOIN ' . $t('CONFIG_DB_TBL_RADACCT') . ' AS ra ON ra.username=ubi.username' : '';
        return ["SELECT bh.id, bh.batch_name, bh.batch_description, bh.batch_status, COUNT(DISTINCT(ubi.id)) AS total_users, $act, ubi.planname, bp.plancost, bp.plancurrency, hs.name AS HotspotName, bh.creationdate, bh.creationby, bh.updatedate, bh.updateby FROM " . $t('CONFIG_DB_TBL_DALOBATCHHISTORY') . ' AS bh LEFT JOIN ' . $t('CONFIG_DB_TBL_DALOUSERBILLINFO') . ' AS ubi ON bh.id=ubi.batch_id LEFT JOIN ' . $t('CONFIG_DB_TBL_DALOBILLINGPLANS') . " AS bp ON bp.planname=ubi.planname$join LEFT JOIN " . $t('CONFIG_DB_TBL_DALOHOTSPOTS') . ' AS hs ON bh.hotspot_id=hs.id GROUP BY bh.batch_name', []];
    }
    if ($type === 'reportsBatchActiveUsers' || $type === 'reportsBatchTotalUsers') {
        dalo_export_assert_filters($filters, ['batch_id', 'username']);
        if (!isset($filters['batch_id']) || !is_int($filters['batch_id']) || $filters['batch_id'] <= 0) { throw new InvalidArgumentException('Invalid batch identifier'); }
        $u = dalo_export_str($filters, 'username') ?? '';
        $b = [':batch_id' => $filters['batch_id']];
        if ($type === 'reportsBatchActiveUsers') {
            $uw = ($u !== '') ? ' AND ubi.username LIKE :username' : '';
            if ($u !== '') { $b[':username'] = "%$u%"; }
            return ['SELECT bh.batch_name AS batch_name, ubi.username AS username, IFNULL(ra.acctstarttime, \'0\') AS status, MIN(ra.acctstarttime) AS acctstarttime FROM ' . $t('CONFIG_DB_TBL_DALOUSERBILLINFO') . ' AS ubi LEFT JOIN ' . $t('CONFIG_DB_TBL_RADACCT') . ' AS ra ON ubi.username=ra.username INNER JOIN ' . $t('CONFIG_DB_TBL_DALOBATCHHISTORY') . " AS bh ON ubi.batch_id=bh.id WHERE ubi.batch_id=:batch_id$uw GROUP BY ubi.username", $b];
        }
        return ['SELECT ubi.username AS username, rc.attribute AS attribute, rc.value AS value FROM ' . $t('CONFIG_DB_TBL_DALOBATCHHISTORY') . ' AS bh INNER JOIN ' . $t('CONFIG_DB_TBL_DALOUSERBILLINFO') . ' AS ubi ON ubi.batch_id=bh.id INNER JOIN ' . $t('CONFIG_DB_TBL_RADCHECK') . " AS rc ON rc.username=ubi.username WHERE bh.id=:batch_id AND rc.op=':=' AND (rc.attribute='Auth-Type' OR rc.attribute LIKE '%-Password')", $b];
    }
    dalo_export_assert_filters($filters, ['startdate', 'enddate', 'username', 'invoice_status']);
    $w = []; $b = [];
    foreach (['startdate' => '>=', 'enddate' => '<='] as $df => $op) {
        if (($dv = dalo_export_accounting_date_filter($filters, $df)) !== null && $dv !== '') { $w[] = "a.date $op :$df"; $b[":$df"] = $dv; }
    }
    if (($u = dalo_export_str($filters, 'username')) !== null && $u !== '') { $w[] = 'b.username LIKE :username'; $b[':username'] = "%$u%"; }
    if (($st = dalo_export_str($filters, 'invoice_status')) !== null && $st !== '') { $w[] = 'a.status_id = :invoice_status'; $b[':invoice_status'] = $st; }
    $sql = 'SELECT a.id, a.date, a.status_id, a.type_id, b.contactperson, b.username, c.value AS status, COALESCE(e2.totalpayed, 0) AS totalpayed, COALESCE(d2.totalbilled, 0) AS totalbilled FROM '
         . $t('CONFIG_DB_TBL_DALOBILLINGINVOICE') . ' AS a INNER JOIN ' . $t('CONFIG_DB_TBL_DALOUSERBILLINFO') . ' AS b ON a.user_id=b.id INNER JOIN ' . $t('CONFIG_DB_TBL_DALOBILLINGINVOICESTATUS') . ' AS c ON a.status_id=c.id LEFT JOIN (SELECT SUM(d.amount + d.tax_amount) AS totalbilled, invoice_id FROM '
         . $t('CONFIG_DB_TBL_DALOBILLINGINVOICEITEMS') . ' AS d GROUP BY d.invoice_id) AS d2 ON d2.invoice_id=a.id LEFT JOIN (SELECT SUM(e.amount) AS totalpayed, invoice_id FROM '
         . $t('CONFIG_DB_TBL_DALOPAYMENTS') . ' AS e GROUP BY e.invoice_id) AS e2 ON e2.invoice_id=a.id' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' GROUP BY a.id';
    return [$sql, $b];
}

function dalo_export_reports_query($source, $type, $filters, $configValues) {
    $map = ['rep-online' => 'reportsOnlineUsers', 'rep-lastconnect' => 'reportsLastConnectionAttempts', 'rep-topusers' => 'TopUsers'];
    if (!is_string($source) || !is_string($type) || ($map[$source] ?? null) !== $type) { throw new InvalidArgumentException('Unsupported reports export source/type pair'); }
    $t = fn(string $k) => dalo_export_table($configValues, $k);
    $b = [];
    if ($source === 'rep-online') {
        dalo_export_assert_filters($filters, ['username'], true);
        $w = ["(ra.AcctStopTime IS NULL OR ra.AcctStopTime='0000-00-00 00:00:00')"];
        if (($u = dalo_export_str($filters, 'username')) !== null && $u !== '') { $w[] = 'ra.username LIKE :online_username'; $b[':online_username'] = "%$u%"; }
        return ['SELECT ra.username AS username, ra.framedipaddress AS framedipaddress, ra.callingstationid AS callingstationid, ra.acctstarttime AS acctstarttime, ra.acctsessiontime AS acctsessiontime, ra.nasipaddress AS nasipaddress, ra.calledstationid AS calledstationid FROM ' . $t('CONFIG_DB_TBL_RADACCT') . ' AS ra WHERE ' . implode(' AND ', $w) . ' ORDER BY ra.username ASC', $b];
    }
    if ($source === 'rep-lastconnect') {
        dalo_export_assert_filters($filters, ['startdate', 'enddate', 'username', 'radiusReply'], true);
        $v1 = ((string)($configValues['FREERADIUS_VERSION'] ?? '') === '1');
        $uCol = $v1 ? 'user' : 'username'; $dCol = $v1 ? 'date' : 'authdate';
        $w = [];
        if (($u = dalo_export_str($filters, 'username')) !== null && $u !== '') { $w[] = "pa.$uCol LIKE :lastconnect_username"; $b[':lastconnect_username'] = "%$u%"; }
        if (array_key_exists('startdate', $filters)) { $sd = dalo_export_accounting_date_filter($filters, 'startdate'); if ($sd === '') { throw new InvalidArgumentException('Invalid date'); } $w[] = "pa.$dCol >= :lastconnect_startdate"; $b[':lastconnect_startdate'] = $sd; }
        if (array_key_exists('enddate', $filters)) { $ed = dalo_export_accounting_date_filter($filters, 'enddate'); if ($ed === '') { throw new InvalidArgumentException('Invalid date'); } $w[] = "pa.$dCol < (:lastconnect_enddate + INTERVAL 1 DAY)"; $b[':lastconnect_enddate'] = $ed; }
        if (array_key_exists('radiusReply', $filters)) {
            $rr = dalo_export_str($filters, 'radiusReply');
            if ($rr === '') { throw new InvalidArgumentException('Invalid RADIUS reply'); }
            if ($rr !== 'Any') { $w[] = 'pa.reply = :lastconnect_radius_reply'; $b[':lastconnect_radius_reply'] = $rr; }
        }
        return ["SELECT pa.$uCol AS username, IF(STRCMP(CONCAT(ui.firstname, ' ', ui.lastname), ' ') = 0, '(n/a)', CONCAT(ui.firstname, ' ', ui.lastname)) AS fullname, pa.$dCol AS starttime, pa.reply AS reply FROM " . $t('CONFIG_DB_TBL_RADPOSTAUTH') . ' AS pa LEFT JOIN ' . $t('CONFIG_DB_TBL_DALOUSERINFO') . " AS ui ON pa.$uCol = ui.username" . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . " ORDER BY pa.$dCol DESC", $b];
    }
    dalo_export_assert_filters($filters, ['startdate', 'enddate', 'username'], true);
    $w = ["ra.AcctStopTime > '0000-00-00 00:00:01'"];
    if (array_key_exists('startdate', $filters)) { $sd = dalo_export_accounting_date_filter($filters, 'startdate'); if ($sd === '') { throw new InvalidArgumentException('Invalid date'); } $w[] = 'ra.AcctStartTime >= :topusers_startdate'; $b[':topusers_startdate'] = $sd; }
    if (array_key_exists('enddate', $filters)) { $ed = dalo_export_accounting_date_filter($filters, 'enddate'); if ($ed === '') { throw new InvalidArgumentException('Invalid date'); } $w[] = 'ra.AcctStartTime < (:topusers_enddate + INTERVAL 1 DAY)'; $b[':topusers_enddate'] = $ed; }
    if (($u = dalo_export_str($filters, 'username')) !== null && $u !== '') { $w[] = 'ra.UserName LIKE :topusers_username'; $b[':topusers_username'] = "%$u%"; }
    return ['SELECT DISTINCT ra.UserName AS username, ra.FramedIPAddress AS framedipaddress, ra.AcctStartTime AS acctstarttime, ra.AcctStopTime AS acctstoptime, SUM(ra.AcctSessionTime) AS Time, SUM(ra.AcctInputOctets) AS Upload, SUM(ra.AcctOutputOctets) AS Download, ra.AcctTerminateCause AS acctterminatecause, ra.NASIPAddress AS nasipaddress, SUM(ra.AcctInputOctets + ra.AcctOutputOctets) AS Bandwidth FROM ' . $t('CONFIG_DB_TBL_RADACCT') . ' AS ra WHERE ' . implode(' AND ', $w) . ' GROUP BY ra.UserName ASC ORDER BY ra.UserName ASC', $b];
}

function dalo_export_users_query($source, $type, $filters, $configValues) {
    $spec = ['mng-list-all' => ['usernameListGeneric', []], 'mng-search' => ['usernameListGeneric', ['username']], 'mng-rad-profiles-list' => ['usernameListByGroup', ['groupname']], 'usernameListByGroup' => ['usernameListByGroup', ['groupname']]];
    if (!is_string($source) || !is_string($type) || !is_array($filters) || !is_array($configValues) || !isset($spec[$source]) || $spec[$source][0] !== $type) {
        throw new InvalidArgumentException('Unsupported users export source/type pair');
    }
    dalo_export_assert_filters($filters, $spec[$source][1]);
    $t = fn(string $k) => dalo_export_table($configValues, $k);
    $rc = $t('CONFIG_DB_TBL_RADCHECK'); $rr = $t('CONFIG_DB_TBL_RADREPLY'); $ui = $t('CONFIG_DB_TBL_DALOUSERINFO');
    $b = []; $w = [];
    if ($type === 'usernameListByGroup') {
        $g = trim(dalo_export_str($filters, 'groupname') ?? '');
        if ($g === '') { throw new InvalidArgumentException('Invalid users export group filter'); }
        $from = $t('CONFIG_DB_TBL_RADUSERGROUP') . " AS rug INNER JOIN $rc AS rc ON rc.username = rug.username LEFT JOIN $ui AS ui ON rc.username = ui.username";
        $w[] = 'rug.groupname = :groupname'; $b[':groupname'] = $g;
    } else {
        $from = "$rc AS rc INNER JOIN $ui AS ui ON rc.username = ui.username";
        $w[] = "(rc.attribute='Auth-Type' OR rc.attribute LIKE '%-Password')";
        if ($source === 'mng-search' && ($u = dalo_export_str($filters, 'username')) !== null && $u !== '') {
            $conds = [];
            foreach (['username', 'firstname', 'lastname', 'homephone', 'workphone', 'mobilephone'] as $f) { $conds[] = "ui.$f LIKE :search_$f"; $b[":search_$f"] = "%$u%"; }
            $conds[] = "EXISTS (SELECT 1 FROM $rr AS rr WHERE rr.username=rc.username AND rr.value LIKE :search_reply_value)";
            $b[':search_reply_value'] = "%$u";
            $w[] = '(' . implode(' OR ', $conds) . ')';
        }
    }
    $sql = "SELECT rc.username AS username, COALESCE(MAX(CASE WHEN rc_export.attribute LIKE '%-Password' THEN rc_export.value END), MAX(CASE WHEN rc_export.attribute='Auth-Type' THEN rc_export.value END), '') AS password, "
         . "COALESCE(MAX(ui.email), '') AS email, COALESCE(MAX(ui.firstname), '') AS firstname, COALESCE(MAX(ui.lastname), '') AS lastname, "
         . "COALESCE(MAX(CASE WHEN rr_export.attribute='Framed-IP-Address' THEN rr_export.value END), '') AS framedipaddress, COALESCE(MAX(CASE WHEN rc_export.attribute='Expiration' THEN rc_export.value END), '') AS expiration, "
         . "COALESCE(MAX(ui.department), '') AS department, COALESCE(MAX(ui.company), '') AS company, COALESCE(MAX(ui.mobilephone), '') AS mobilephone, COALESCE(MAX(ui.workphone), '') AS workphone, "
         . "COALESCE(MAX(ui.homephone), '') AS homephone, COALESCE(MAX(ui.address), '') AS address, COALESCE(MAX(ui.city), '') AS city, COALESCE(MAX(ui.state), '') AS state, COALESCE(MAX(ui.country), '') AS country, COALESCE(MAX(ui.zip), '') AS zip, "
         . "COALESCE(MAX(CASE WHEN rr_export.attribute='Session-Timeout' THEN rr_export.value END), '') AS sessiontimeout, COALESCE(MAX(CASE WHEN rr_export.attribute='Idle-Timeout' THEN rr_export.value END), '') AS idletimeout, "
         . "COALESCE(MAX(CASE WHEN rc_export.attribute='Max-Daily-Session' THEN rc_export.value END), '') AS maxdailysession "
         . "FROM $from LEFT JOIN $rc AS rc_export ON rc_export.username=rc.username AND (rc_export.attribute LIKE '%-Password' OR rc_export.attribute IN ('Auth-Type', 'Expiration', 'Max-Daily-Session')) "
         . "LEFT JOIN $rr AS rr_export ON rr_export.username=rc.username AND rr_export.attribute IN ('Framed-IP-Address', 'Session-Timeout', 'Idle-Timeout') "
         . 'WHERE ' . implode(' AND ', $w) . ' GROUP BY rc.username ORDER BY rc.username ASC';
    return [$sql, $b];
}

function dalo_export_query($descriptor, $configValues) {
    $src = $descriptor['source'] ?? null; $type = $descriptor['type'] ?? null; $filters = $descriptor['filters'] ?? null;
    if (!is_string($src) || !is_string($type) || !is_array($filters)) { throw new InvalidArgumentException('Invalid export descriptor'); }
    $fam = ['acct-all' => 'accounting', 'acct-date' => 'accounting', 'acct-hotspot-accounting' => 'accounting', 'acct-ipaddress' => 'accounting', 'acct-nasipaddress' => 'accounting', 'acct-username' => 'accounting', 'acct-plans-usage' => 'accounting',
            'mng-list-all' => 'users', 'mng-search' => 'users', 'mng-rad-profiles-list' => 'users',
            'rep-online' => 'reports', 'rep-lastconnect' => 'reports', 'rep-topusers' => 'reports',
            'rep-batch-list' => 'batch', 'mng-batch-list' => 'batch', 'rep-batch-details' => 'batch', 'bill-invoice-report' => 'batch'];
    if (!isset($fam[$src])) { throw new InvalidArgumentException('Invalid export source'); }
    [$sql, $bindings] = ('dalo_export_' . $fam[$src] . '_query')($src, $type, $filters, $configValues);
    if (!is_string($sql) || !is_array($bindings) || !preg_match('/\A\s*SELECT\s/iu', $sql)) { throw new InvalidArgumentException('Invalid export query'); }
    return [$sql, $bindings];
}

function dalo_export_fetch(PDO $pdo, $descriptor, $configValues) {
    [$sql, $bindings] = dalo_export_query($descriptor, $configValues);
    $st = $pdo->prepare($sql);
    foreach ($bindings as $k => $v) {
        if (!is_string($k) || !preg_match('/\A:[A-Za-z_][A-Za-z0-9_]*\z/D', $k) || (!is_scalar($v) && $v !== null)) { throw new InvalidArgumentException('Invalid export binding'); }
        $st->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $st->execute();
    return $st;
}

function dalo_export_csv_cell($value) {
    $c = ($value === null) ? '' : (string)$value;
    return ($c !== '' && preg_match('/\A(?:[\t\r]|[\s\x00-\x1F]*[=+\-@])/', $c) === 1) ? "'" . $c : $c;
}

function dalo_export_csv_row($stream, array $row, $neutralizeFormulas = true) {
    $vals = array_map(fn($v) => $neutralizeFormulas ? dalo_export_csv_cell($v) : ($v === null ? '' : (string)$v), $row);
    if (fputcsv($stream, $vals, ',', '"', '') === false) { throw new RuntimeException('Unable to write CSV row'); }
}
