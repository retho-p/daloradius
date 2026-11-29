<?php
/* Server, runtime, storage, and network diagnostics dashboard for rep-stat-server.php. */
if (strpos($_SERVER['PHP_SELF'] ?? '', '/library/extensions/server_info.php') !== false) {
    header('Location: ../../index.php');
    exit;
}

require_once dirname(__DIR__, 3) . '/common/includes/pdo_connection.php';

function server_info_escape($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function server_info_na() { return t('serverStatus', 'notAvailable'); }
function server_info_read_file($p) { return (is_string($p) && $p !== '' && is_readable($p) && ($c = @file_get_contents($p)) !== false) ? $c : null; }

function server_info_can_exec() {
    if (!function_exists('exec')) { return false; }
    $dis = (string)ini_get('disable_functions');
    return $dis === '' || !in_array('exec', array_map('trim', explode(',', strtolower($dis))), true);
}

function server_info_exec($cmd, &$out, &$code) {
    $out = []; $code = 1;
    if (!server_info_can_exec()) { return false; }
    @exec($cmd, $out, $code);
    return true;
}

function server_info_percent($part, $total) {
    return (is_numeric($part) && is_numeric($total) && (float)$total > 0)
        ? round(max(0.0, min(100.0, ((float)$part / (float)$total) * 100.0)), 1) : null;
}

function server_info_threshold_variant($pct, $warn = 75.0, $danger = 90.0) {
    if ($pct === null) { return 'secondary'; }
    return $pct >= $danger ? 'danger' : ($pct >= $warn ? 'warning' : 'success');
}

function server_info_format_duration($sec) {
    if ($sec === null || !is_numeric($sec) || (float)$sec < 0) { return server_info_na(); }
    $s = (int)floor((float)$sec);
    if ($s < 60) { return $s . 's'; }
    $d = intdiv($s, 86400); $h = intdiv($s % 86400, 3600); $m = intdiv($s % 3600, 60);
    return implode(' ', array_filter([$d > 0 ? "{$d}d" : '', ($h > 0 || $d > 0) ? "{$h}h" : '', "{$m}m"]));
}

function convert_ToMB($bytes) {
    if ($bytes === null || !is_numeric($bytes) || (float)$bytes < 0) { return server_info_na(); }
    $b = (float)$bytes;
    if ($b == 0.0) { return '0 B'; }
    $u = ['B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];
    $i = max(0, min((int)floor(log($b, 1024)), count($u) - 1));
    return sprintf('%1.2f %s', $b / (1024 ** $i), $u[$i]);
}

function get_system_name_and_version() {
    foreach (['/etc/os-release', '/usr/lib/os-release'] as $path) {
        if (($c = server_info_read_file($path)) === null) { continue; }
        $p = [];
        foreach (explode("\n", $c) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) { continue; }
            [$k, $v] = explode('=', $line, 2);
            $p[$k] = trim(trim($v), "\"'");
        }
        if (!empty($p['PRETTY_NAME'])) { return $p['PRETTY_NAME']; }
        if (!empty($p['NAME'])) { return !empty($p['VERSION']) ? "{$p['NAME']} {$p['VERSION']}" : $p['NAME']; }
    }
    $u = trim(php_uname('s') . ' ' . php_uname('r'));
    return $u !== '' ? $u : server_info_na();
}

function get_uptime_seconds() {
    if (($c = server_info_read_file('/proc/uptime')) !== null) {
        $p = preg_split('/\s+/', trim($c));
        if (!empty($p) && is_numeric($p[0])) { return (float)$p[0]; }
    }
    return null;
}

function uptime() { return ($s = get_uptime_seconds()) !== null ? server_info_format_duration($s) : server_info_na(); }

function get_hostname() {
    foreach ([server_info_read_file('/proc/sys/kernel/hostname'), @gethostname(), php_uname('n')] as $cand) {
        if (is_string($cand) && trim($cand) !== '') { return trim($cand); }
    }
    return server_info_na();
}

function get_datetime() { return date('Y-m-d H:i:s') ?: server_info_na(); }

function get_cpu_info() {
    $model = null; $cores = 0;
    if (($c = server_info_read_file('/proc/cpuinfo')) !== null) {
        foreach (explode("\n", $c) as $line) {
            if (strpos($line, ':') === false) { continue; }
            [$k, $v] = array_map('trim', explode(':', $line, 2));
            if ($k === 'processor') { $cores++; }
            elseif ($model === null && $v !== '' && in_array($k, ['model name', 'Model', 'Hardware', 'Processor'], true)) { $model = $v; }
        }
    }
    if ($cores === 0 && server_info_exec('nproc 2>/dev/null', $o, $rc) && $rc === 0 && !empty($o) && ctype_digit(trim($o[0]))) {
        $cores = (int)trim($o[0]);
    }
    return ['model' => $model, 'cores' => $cores > 0 ? $cores : null];
}

function get_load_average() {
    if (function_exists('sys_getloadavg') && is_array($l = @sys_getloadavg()) && count($l) >= 3 && is_numeric($l[0])) {
        return ['1m' => (float)$l[0], '5m' => (float)$l[1], '15m' => (float)$l[2]];
    }
    if (($c = server_info_read_file('/proc/loadavg')) !== null) {
        $p = preg_split('/\s+/', trim($c));
        if (count($p) >= 3 && is_numeric($p[0]) && is_numeric($p[1]) && is_numeric($p[2])) {
            return ['1m' => (float)$p[0], '5m' => (float)$p[1], '15m' => (float)$p[2]];
        }
    }
    return null;
}

function is_freeradius_running_locally() {
    foreach ((@glob('/proc/[0-9]*/comm', GLOB_NOSORT) ?: []) as $f) {
        if (($n = @file_get_contents($f)) !== false && in_array(strtolower(trim($n)), ['freeradius', 'radiusd'], true)) { return true; }
    }
    return false;
}

function get_memory() {
    $units = ['kB' => 10, 'MB' => 20, 'GB' => 30, 'TB' => 40]; $res = [];
    if (($c = server_info_read_file('/proc/meminfo')) === null) { return $res; }
    foreach (explode("\n", $c) as $line) {
        if (preg_match('/^([^:]+):\s+(\d+)(?:\s+([kMGT]B))?$/', trim($line), $m) === 1) {
            $res[$m[1]] = (float)$m[2] * (isset($m[3], $units[$m[3]]) ? (2 ** $units[$m[3]]) : 1);
        }
    }
    return $res;
}

function get_memory_summary() {
    $raw = get_memory();
    if (empty($raw['MemTotal']) || $raw['MemTotal'] <= 0) { return null; }
    $tot = (float)$raw['MemTotal']; $freeRaw = (float)($raw['MemFree'] ?? 0);
    $avail = isset($raw['MemAvailable'])
        ? max(0.0, min($tot, (float)$raw['MemAvailable']))
        : max(0.0, min($tot, $freeRaw + (float)($raw['Buffers'] ?? 0) + (float)($raw['Cached'] ?? 0) + (float)($raw['SReclaimable'] ?? 0)));
    $used = max(0.0, $tot - $avail); $free = max(0.0, min($freeRaw, $avail)); $rec = max(0.0, $avail - $free);
    $swTot = (float)($raw['SwapTotal'] ?? 0); $swFree = (float)($raw['SwapFree'] ?? 0); $swUsed = max(0.0, $swTot - $swFree);
    return [
        'total' => $tot, 'used' => $used, 'reclaimable' => $rec, 'free' => $free, 'available' => $avail,
        'used_pct' => server_info_percent($used, $tot), 'reclaimable_pct' => server_info_percent($rec, $tot),
        'swap_total' => $swTot, 'swap_used' => $swUsed, 'swap_free' => $swFree,
        'swap_pct' => $swTot > 0 ? server_info_percent($swUsed, $swTot) : null,
    ];
}

function get_filesystems() {
    $ignored = ['tmpfs','devtmpfs','squashfs','proc','sysfs','devpts','mqueue','hugetlbfs','pstore','securityfs','debugfs','tracefs','fusectl','configfs','efivarfs','ramfs','autofs','nsfs','rpc_pipefs','cgroup','cgroup2','binfmt_misc','bpf','overlay'];
    $fs = []; $seen = [];
    if (server_info_exec('df -P -B1 -T 2>/dev/null', $out, $rc) && $rc === 0 && count($out) > 1) {
        foreach (array_slice($out, 1) as $line) {
            $p = preg_split('/\s+/', trim($line), 7);
            if (count($p) < 7 || !is_numeric($p[2]) || (float)$p[2] <= 0) { continue; }
            [$dev, $type, $tot, $used, $avail, , $mnt] = $p;
            if (($mnt !== '/' && (in_array(strtolower($type), $ignored, true) || preg_match('#^/(proc|sys|dev|run|etc)(/|$)#', $mnt))) || isset($seen[$mnt])) { continue; }
            $seen[$mnt] = true;
            $t = (float)$tot; $u = is_numeric($used) ? (float)$used : max(0.0, $t - (float)$avail); $f = is_numeric($avail) ? (float)$avail : max(0.0, $t - $u);
            $fs[] = ['device' => $dev, 'fstype' => $type, 'mount' => $mnt, 'total' => $t, 'used' => $u, 'free' => $f, 'percent' => server_info_percent($u, $t)];
        }
    }
    if (!isset($seen['/']) && ($t = @disk_total_space('/')) > 0 && ($f = @disk_free_space('/')) !== false) {
        $u = max(0.0, (float)$t - (float)$f);
        array_unshift($fs, ['device' => '', 'fstype' => '', 'mount' => '/', 'total' => (float)$t, 'used' => $u, 'free' => (float)$f, 'percent' => server_info_percent($u, (float)$t)]);
    }
    usort($fs, fn($a, $b) => $a['mount'] === '/' ? -1 : ($b['mount'] === '/' ? 1 : strcmp($a['mount'], $b['mount'])));
    return $fs;
}

function get_interface_traffic() {
    $res = [];
    if (($c = server_info_read_file('/proc/net/dev')) === null) { return $res; }
    foreach (explode("\n", $c) as $line) {
        if (strpos($line, ':') === false) { continue; }
        [$if, $rest] = explode(':', $line, 2); $if = trim($if);
        if ($if === '' || $if === 'lo') { continue; }
        $cols = preg_split('/\s+/', trim($rest));
        if (count($cols) >= 9 && is_numeric($cols[0]) && is_numeric($cols[8])) {
            $res[$if] = ['rx' => (float)$cols[0], 'tx' => (float)$cols[8]];
        }
    }
    return $res;
}

function _server_info_iface_cmd(string $ifname, array $fmts, ?callable $ok = null): string {
    $arg = escapeshellarg($ifname);
    foreach ($fmts as $fmt) {
        server_info_exec(sprintf($fmt, $arg, $arg), $o, $rc);
        if ($rc === 0 && !empty($o) && ($v = trim($o[0])) !== '' && ($ok === null || $ok($v))) { return $v; }
    }
    return server_info_na();
}

function get_ip_addr($ifname) {
    return _server_info_iface_cmd($ifname, [
        '(ip addr show %s 2>/dev/null || /sbin/ip addr show %s 2>/dev/null) | grep inet | grep -v inet6 | sed -E "s/^\s+//g" | cut -d" " -f2 | cut -d"/" -f1',
        '(ifconfig %s 2>/dev/null || /sbin/ifconfig %s 2>/dev/null) | grep -oE "inet ([0-9]{1,3}\.?){4}" | cut -d" " -f2',
    ]);
}

function get_mac_addr($ifname) {
    $re = '/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/i';
    if (($m = server_info_read_file('/sys/class/net/' . basename($ifname) . '/address')) !== null && preg_match($re, trim($m))) { return trim($m); }
    return _server_info_iface_cmd($ifname, [
        '(ip addr show %s 2>/dev/null || /sbin/ip addr show %s 2>/dev/null) | grep "link/ether" | sed -E "s/^\s+//g" | cut -d" " -f2',
        '(ifconfig %s 2>/dev/null || /sbin/ifconfig %s 2>/dev/null) | grep "ether" | sed -E "s/^\s+//g" | cut -d" " -f2',
    ], fn($v) => (bool)preg_match($re, $v));
}

function get_mask_addr($ifname) {
    return _server_info_iface_cmd($ifname, [
        'echo -n "/"; (ip addr show %s 2>/dev/null || /sbin/ip addr show %s 2>/dev/null) | grep inet | grep -v inet6 | sed -E "s/^\s+//g" | cut -d" " -f2 | cut -d"/" -f2',
        '(ifconfig %s 2>/dev/null || /sbin/ifconfig %s 2>/dev/null) | grep -oE "netmask ([0-9]{1,3}\.?){4}" | cut -d" " -f2',
    ], fn($v) => $v !== '/');
}

function server_info_is_virtual_interface($ifname) {
    $base = basename($ifname);
    if ($base !== '' && $base !== '.' && $base !== '..' && @file_exists($sys = '/sys/class/net/' . $base)) {
        $real = @realpath($sys);
        return is_string($real) && $real !== '' ? str_starts_with($real, '/sys/devices/virtual/') : !@file_exists($sys . '/device');
    }
    return (bool)preg_match('/^(docker\d*|veth[a-z0-9@._-]+|br-[a-z0-9]+|virbr\d*|cni\d*|flannel[a-z0-9._-]*|cali[a-z0-9._-]*|kube-[a-z0-9._-]+|tun\d*|tap\d*|wg\d*|bond\d*|dummy\d*)$/i', $ifname);
}

function get_network_interfaces() {
    $traffic = get_interface_traffic(); $ifaces = []; $parsed = false;
    if (server_info_exec('(ip -j addr show 2>/dev/null || /sbin/ip -j addr show 2>/dev/null)', $o, $rc) && $rc === 0 && is_array($dec = json_decode(implode("\n", $o), true))) {
        $parsed = true;
        foreach ($dec as $e) {
            $n = (string)($e['ifname'] ?? '');
            if ($n === '' || $n === 'lo') { continue; }
            $st = strtoupper((string)($e['operstate'] ?? 'UNKNOWN'));
            if ($st === 'UNKNOWN' && is_array($e['flags'] ?? null) && in_array('UP', $e['flags'], true)) { $st = 'UP'; }
            $mac = (isset($e['address']) && preg_match('/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/i', (string)$e['address'])) ? (string)$e['address'] : null;
            $v4 = $v6 = [];
            foreach ($e['addr_info'] ?? [] as $a) {
                if (($loc = (string)($a['local'] ?? '')) === '') { continue; }
                $cidr = $loc . (isset($a['prefixlen']) ? '/' . $a['prefixlen'] : '');
                if (($a['family'] ?? '') === 'inet') { $v4[] = $cidr; } elseif (($a['family'] ?? '') === 'inet6') { $v6[] = $cidr; }
            }
            $ifaces[$n] = ['name' => $n, 'state' => $st, 'ipv4' => $v4, 'ipv6' => $v6, 'mac' => $mac, 'rx' => $traffic[$n]['rx'] ?? null, 'tx' => $traffic[$n]['tx'] ?? null, 'virtual' => server_info_is_virtual_interface($n)];
        }
    }
    if (!$parsed) {
        foreach (array_keys($traffic) as $n) {
            $sr = server_info_read_file('/sys/class/net/' . basename($n) . '/operstate');
            $ip = get_ip_addr($n); $mk = get_mask_addr($n); $mac = get_mac_addr($n);
            $v4 = $ip !== server_info_na() ? [$mk !== server_info_na() ? $ip . (str_starts_with($mk, '/') ? $mk : " ($mk)") : $ip] : [];
            $ifaces[$n] = ['name' => $n, 'state' => ($sr !== null && trim($sr) !== '') ? strtoupper(trim($sr)) : 'UNKNOWN', 'ipv4' => $v4, 'ipv6' => [], 'mac' => $mac !== server_info_na() ? $mac : null, 'rx' => $traffic[$n]['rx'] ?? null, 'tx' => $traffic[$n]['tx'] ?? null, 'virtual' => server_info_is_virtual_interface($n)];
        }
    }
    uasort($ifaces, fn($a, $b) => ($a['virtual'] <=> $b['virtual']) ?: (($a['state'] === 'UP' ? 0 : 1) <=> ($b['state'] === 'UP' ? 0 : 1)) ?: strcmp($a['name'], $b['name']));
    return array_values($ifaces);
}

function get_database_status($configValues) {
    $st = ['connected' => false, 'version' => null, 'latency_ms' => null, 'uptime' => null, 'engine' => isset($configValues['CONFIG_DB_ENGINE']) ? (string)$configValues['CONFIG_DB_ENGINE'] : null];
    $pdo = null;
    try {
        $t0 = microtime(true);
        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
        $q = $pdo->prepare('SELECT VERSION()'); $q->execute();
        $v = $q->fetchColumn();
        $st = array_merge($st, ['connected' => true, 'version' => is_string($v) ? $v : null, 'latency_ms' => round((microtime(true) - $t0) * 1000.0, 1)]);
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            foreach (['SELECT VARIABLE_VALUE FROM information_schema.GLOBAL_STATUS WHERE VARIABLE_NAME=:m', 'SELECT VARIABLE_VALUE FROM performance_schema.global_status WHERE VARIABLE_NAME=:m'] as $sql) {
                try {
                    $u = $pdo->prepare($sql); $u->execute([':m' => 'Uptime']);
                    if (is_numeric($uv = $u->fetchColumn())) { $st['uptime'] = (int)$uv; break; }
                } catch (Throwable $ignored) {}
            }
            if ($st['uptime'] === null) {
                try {
                    $r = ($u = $pdo->query("SHOW GLOBAL STATUS LIKE 'Uptime'")) !== false ? $u->fetch(PDO::FETCH_ASSOC) : false;
                    if (is_array($r) && is_numeric($r['Value'] ?? null)) { $st['uptime'] = (int)$r['Value']; }
                } catch (Throwable $ignored) {}
            }
        }
    } catch (Throwable $e) { $st['connected'] = false; }
    finally { $pdo = null; }
    return $st;
}

/* --- Collect metrics & render dashboard --- */
$e = 'server_info_escape';
$distro = get_system_name_and_version(); $hostname = get_hostname();
$kernel = trim(php_uname('r')); $arch = trim(php_uname('m'));
$datetime = get_datetime(); $timezone = date_default_timezone_get();
$uptimeSec = get_uptime_seconds(); $uptimeStr = $uptimeSec !== null ? server_info_format_duration($uptimeSec) : server_info_na();
$cpuInfo = get_cpu_info(); $loadAvg = get_load_average(); $freeradiusLocal = is_freeradius_running_locally();
$memSummary = get_memory_summary(); $filesystems = get_filesystems();
$rootFs = (!empty($filesystems) && $filesystems[0]['mount'] === '/') ? $filesystems[0] : null;
$interfaces = get_network_interfaces(); $dbStatus = get_database_status($configValues);
$daloVer = (string)($configValues['DALORADIUS_VERSION'] ?? server_info_na());
$daloDate = (string)($configValues['DALORADIUS_DATE'] ?? '');
$cpuLoadPct = ($loadAvg !== null && ($cpuInfo['cores'] ?? 0) > 0) ? round(min(100.0, ($loadAvg['1m'] / $cpuInfo['cores']) * 100.0), 1) : null;
$cpuVar = server_info_threshold_variant($cpuLoadPct, 70.0, 100.0);
$cpuLbl = $cpuVar === 'danger' ? t('serverStatus', 'statusHigh') : ($cpuVar === 'warning' ? t('serverStatus', 'statusElevated') : t('serverStatus', 'statusNormal'));
$memPct = $memSummary['used_pct'] ?? null; $memVar = server_info_threshold_variant($memPct, 75.0, 90.0);
$diskPct = $rootFs['percent'] ?? null; $diskVar = server_info_threshold_variant($diskPct, 80.0, 90.0);
$naEsc = $e(server_info_na());
$coreLbl = $cpuInfo['cores'] !== null ? sprintf('%d %s', $cpuInfo['cores'], $cpuInfo['cores'] === 1 ? t('serverStatus', 'core') : t('serverStatus', 'cores')) : '';

$kpiCards = [
    ['title' => t('serverStatus', 'cpuLoad'), 'icon' => 'cpu', 'var' => $cpuVar, 'pct' => $cpuLoadPct,
     'val' => ($loadAvg !== null ? $e(number_format($loadAvg['1m'], 2)) : $naEsc) . ($cpuLoadPct !== null ? ' <span class="badge text-bg-' . $e($cpuVar) . ' fs-6 fw-normal align-middle ms-1">' . $e($cpuLbl) . '</span>' : ''),
     'sub' => $loadAvg !== null ? $e(sprintf('%.2f / %.2f / %.2f', $loadAvg['1m'], $loadAvg['5m'], $loadAvg['15m'])) . ($coreLbl !== '' ? ' &middot; ' . $e($coreLbl) : '') : $naEsc],
    ['title' => t('serverStatus', 'memoryRam'), 'icon' => 'memory', 'var' => $memVar, 'pct' => $memPct,
     'val' => $memPct !== null ? $e(number_format($memPct, 1) . '%') : $naEsc,
     'sub' => $memSummary !== null ? $e(convert_ToMB($memSummary['used'])) . ' / ' . $e(convert_ToMB($memSummary['total'])) . ' &middot; ' . $e(t('serverStatus', 'available')) . ': ' . $e(convert_ToMB($memSummary['available'])) : $naEsc],
    ['title' => t('serverStatus', 'rootDisk'), 'icon' => 'hdd', 'var' => $diskVar, 'pct' => $diskPct,
     'val' => $diskPct !== null ? $e(number_format($diskPct, 1) . '%') : $naEsc,
     'sub' => $rootFs !== null ? $e(sprintf(t('serverStatus', 'freeOf'), convert_ToMB($rootFs['free']), convert_ToMB($rootFs['total']))) : $naEsc],
    ['title' => t('serverStatus', 'systemUptime'), 'icon' => 'clock-history', 'var' => 'primary', 'pct' => null,
     'val' => $e($uptimeStr), 'sub_title' => "$hostname — $distro",
     'sub' => '<i class="bi bi-hdd-network me-1" aria-hidden="true"></i><strong>' . $e($hostname) . '</strong> &middot; ' . $e($distro)],
];

echo '<div class="row g-3 mb-4">';
foreach ($kpiCards as $c) {
    $v = $e($c['var']);
    echo '<div class="col-12 col-sm-6 col-xl-3"><div class="card h-100 shadow-sm"><div class="card-body d-flex flex-column justify-content-between">'
       . '<div class="d-flex align-items-start justify-content-between gap-2 mb-2"><div class="min-w-0">'
       . '<div class="text-muted small text-uppercase fw-semibold">' . $e($c['title']) . '</div>'
       . '<div class="fs-4 fw-bold mt-1">' . $c['val'] . '</div></div>'
       . "<div class=\"server-kpi-icon rounded-3 d-flex align-items-center justify-content-center bg-{$v}-subtle text-{$v}\"><i class=\"bi bi-{$c['icon']} fs-4\" aria-hidden=\"true\"></i></div></div>";
    if ($c['pct'] !== null) {
        $p = $e($c['pct']);
        echo "<div class=\"progress mb-2\" style=\"height: 6px;\" role=\"progressbar\" aria-label=\"" . $e($c['title']) . "\" aria-valuenow=\"{$p}\" aria-valuemin=\"0\" aria-valuemax=\"100\"><div class=\"progress-bar bg-{$v}\" style=\"width: {$p}%\"></div></div>";
    }
    $attr = isset($c['sub_title']) ? ' class="text-muted small text-truncate" title="' . $e($c['sub_title']) . '"' : ' class="text-muted small"';
    echo "<div{$attr}>{$c['sub']}</div></div></div></div>";
}
echo '</div>';

$procText = !empty($cpuInfo['model']) ? ($cpuInfo['model'] . ($coreLbl !== '' ? " ($coreLbl)" : '')) : ($coreLbl !== '' ? $coreLbl : server_info_na());
$dbHtml = $dbStatus['connected']
    ? '<span class="badge text-bg-success me-1"><i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>' . $e(t('serverStatus', 'dbConnected')) . '</span>'
      . (!empty($dbStatus['version']) ? '<span>' . $e($dbStatus['version']) . '</span>' : '')
      . '<div class="text-muted small mt-1">'
      . ($dbStatus['latency_ms'] !== null ? $e(number_format($dbStatus['latency_ms'], 1) . ' ms') : '')
      . ($dbStatus['uptime'] !== null ? ' &middot; ' . $e(t('serverStatus', 'dbUptime')) . ': ' . $e(server_info_format_duration($dbStatus['uptime'])) : '') . '</div>'
    : '<span class="badge text-bg-danger"><i class="bi bi-x-circle-fill me-1" aria-hidden="true"></i>' . $e(t('serverStatus', 'dbUnavailable')) . '</span>';
$radHtml = $freeradiusLocal
    ? '<span class="badge text-bg-success"><i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>' . $e(t('serverStatus', 'daemonRunningLocal')) . '</span>'
    : '<span class="badge text-bg-secondary" data-bs-toggle="tooltip" data-bs-title="' . $e(t('serverStatus', 'daemonRemoteHint')) . '"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>' . $e(t('serverStatus', 'daemonNotDetectedLocal')) . '</span>';

$envRows = [
    ['hostname', '<code>' . $e($hostname) . '</code>'],
    ['operatingSystem', $e($distro)],
    ['kernelAndArch', $e($kernel !== '' ? ($arch !== '' ? "$kernel ($arch)" : $kernel) : server_info_na())],
    ['processor', $e($procText)],
    ['serverDateTime', $e($datetime) . ' <span class="badge text-bg-light border text-muted ms-1">' . $e($timezone) . '</span>'],
    ['daloVersion', $e($daloDate !== '' ? "$daloVer ($daloDate)" : $daloVer)],
    ['phpRuntime', $e(PHP_VERSION . ' (' . PHP_SAPI . ')')],
    ['webServer', $e(!empty($_SERVER['SERVER_SOFTWARE']) ? (string)$_SERVER['SERVER_SOFTWARE'] : server_info_na())],
    ['database', $dbHtml],
    ['freeradiusDaemon', $radHtml],
];

echo '<div class="row g-3 mb-4"><div class="col-12 col-xl-6"><div class="card h-100 shadow-sm">'
   . '<div class="card-header bg-light d-flex align-items-center gap-2"><i class="bi bi-pc-display text-primary" aria-hidden="true"></i><h5 class="card-title mb-0 fs-6 fw-semibold">' . $e(t('serverStatus', 'systemAndEnvironment')) . '</h5></div>'
   . '<div class="table-responsive"><table class="table table-sm table-hover mb-0 server-kv-table"><tbody>';
foreach ($envRows as [$k, $html]) {
    echo '<tr><th scope="row" class="ps-3">' . $e(t('serverStatus', $k)) . '</th><td class="pe-3">' . $html . '</td></tr>';
}
echo '</tbody></table></div></div></div>';

/* Right column: Load Average, Memory Breakdown, Storage */
echo '<div class="col-12 col-xl-6 d-flex flex-column gap-3"><div class="card shadow-sm">'
   . '<div class="card-header bg-light d-flex align-items-center justify-content-between gap-2"><div class="d-flex align-items-center gap-2"><i class="bi bi-activity text-primary" aria-hidden="true"></i><h5 class="card-title mb-0 fs-6 fw-semibold">' . $e(t('serverStatus', 'loadAverage')) . '</h5></div>'
   . ($coreLbl !== '' ? '<span class="text-muted small">' . $e($coreLbl) . '</span>' : '') . '</div><div class="card-body">';
if ($loadAvg !== null) {
    echo '<div class="row g-2">';
    foreach (['1m' => 'load1m', '5m' => 'load5m', '15m' => 'load15m'] as $k => $lk) {
        echo '<div class="col-4"><div class="border rounded px-2 py-2 text-center"><div class="fs-5 fw-bold">' . $e(number_format($loadAvg[$k], 2)) . '</div><div class="text-muted small">' . $e(t('serverStatus', $lk)) . '</div></div></div>';
    }
    echo '</div>';
} else { echo '<span class="text-muted small">' . $naEsc . '</span>'; }
echo '</div></div>';

echo '<div class="card shadow-sm"><div class="card-header bg-light d-flex align-items-center justify-content-between gap-2"><div class="d-flex align-items-center gap-2"><i class="bi bi-memory text-primary" aria-hidden="true"></i><h5 class="card-title mb-0 fs-6 fw-semibold">' . $e(t('serverStatus', 'memoryBreakdown')) . '</h5></div>'
   . ($memSummary !== null ? '<span class="text-muted small">' . $e(t('serverStatus', 'memTotal')) . ': <strong>' . $e(convert_ToMB($memSummary['total'])) . '</strong></span>' : '') . '</div><div class="card-body">';
if ($memSummary !== null) {
    $uCls = $memVar === 'success' ? 'bg-primary' : 'bg-' . $memVar;
    $uPct = (float)($memSummary['used_pct'] ?? 0);
    $rPct = min(max(0.0, 100.0 - $uPct), (float)($memSummary['reclaimable_pct'] ?? 0));
    echo '<div class="progress-stacked mb-3" style="--bs-progress-height: 14px;">'
       . '<div class="progress" role="progressbar" aria-label="' . $e(t('serverStatus', 'memUsed')) . '" aria-valuenow="' . $e($uPct) . '" aria-valuemin="0" aria-valuemax="100" style="width: ' . $e($uPct) . '%"><div class="progress-bar ' . $e($uCls) . '"></div></div>'
       . '<div class="progress" role="progressbar" aria-label="' . $e(t('serverStatus', 'memReclaimable')) . '" aria-valuenow="' . $e($rPct) . '" aria-valuemin="0" aria-valuemax="100" style="width: ' . $e($rPct) . '%"><div class="progress-bar bg-info bg-opacity-75"></div></div></div><div class="row g-2 small mb-3">';
    foreach ([['memUsed', $memSummary['used'], $uCls, ''], ['memReclaimable', $memSummary['reclaimable'], 'bg-info bg-opacity-75', ''], ['memFree', $memSummary['free'], 'bg-secondary bg-opacity-25', ''], ['memAvailable', $memSummary['available'], null, ' text-success']] as [$mk, $mv, $dot, $vc]) {
        echo '<div class="col-6 col-sm-3">' . ($dot !== null ? '<div class="d-flex align-items-center gap-1 text-muted"><span class="server-legend-dot ' . $e($dot) . '"></span>' : '<div class="text-muted">') . $e(t('serverStatus', $mk)) . '</div><div class="fw-semibold' . $vc . '">' . $e(convert_ToMB($mv)) . '</div></div>';
    }
    echo '</div><div class="border-top pt-2"><div class="d-flex align-items-center justify-content-between small mb-1"><span class="text-muted fw-semibold">' . $e(t('serverStatus', 'swap')) . '</span>'
       . ($memSummary['swap_total'] > 0
           ? '<span>' . $e(convert_ToMB($memSummary['swap_used'])) . ' / ' . $e(convert_ToMB($memSummary['swap_total'])) . ' (' . $e(number_format((float)$memSummary['swap_pct'], 1) . '%') . ')</span>'
           : '<span class="text-muted">' . $e(t('serverStatus', 'swapNotConfigured')) . '</span>') . '</div>';
    if ($memSummary['swap_total'] > 0) {
        $sv = $e(server_info_threshold_variant($memSummary['swap_pct'], 50.0, 80.0)); $sp = $e($memSummary['swap_pct']);
        echo "<div class=\"progress\" style=\"height: 6px;\" role=\"progressbar\" aria-label=\"" . $e(t('serverStatus', 'swap')) . "\" aria-valuenow=\"{$sp}\" aria-valuemin=\"0\" aria-valuemax=\"100\"><div class=\"progress-bar bg-{$sv}\" style=\"width: {$sp}%\"></div></div>";
    }
    echo '</div>';
} else { echo '<span class="text-muted small">' . $naEsc . '</span>'; }
echo '</div></div>';

echo '<div class="card shadow-sm flex-grow-1"><div class="card-header bg-light d-flex align-items-center gap-2"><i class="bi bi-hdd-stack text-primary" aria-hidden="true"></i><h5 class="card-title mb-0 fs-6 fw-semibold">' . $e(t('serverStatus', 'storageFilesystems')) . '</h5></div>';
if (!empty($filesystems)) {
    echo '<div class="table-responsive"><table class="table table-sm table-hover mb-0 align-middle"><thead class="table-light"><tr><th class="ps-3">' . $e(t('serverStatus', 'mountPoint')) . '</th><th>' . $e(t('serverStatus', 'fsType')) . '</th><th>' . $e(t('serverStatus', 'usedTotal')) . '</th><th>' . $e(t('serverStatus', 'freeSpace')) . '</th><th class="pe-3">' . $e(t('serverStatus', 'usage')) . '</th></tr></thead><tbody>';
    foreach ($filesystems as $fs) {
        $fv = $e(server_info_threshold_variant($fs['percent'], 80.0, 90.0));
        echo '<tr><td class="ps-3"><code>' . $e($fs['mount']) . '</code></td><td class="text-muted small">' . ($fs['fstype'] !== '' ? $e($fs['fstype']) : '&mdash;') . '</td>'
           . '<td class="small">' . $e(convert_ToMB($fs['used'])) . ' / ' . $e(convert_ToMB($fs['total'])) . '</td><td class="small">' . $e(convert_ToMB($fs['free'])) . '</td>'
           . '<td class="pe-3 server-usage-cell"><div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height: 6px;"><div class="progress-bar bg-' . $fv . '" style="width: ' . $e($fs['percent'] ?? 0) . '%"></div></div>'
           . '<span class="small fw-semibold">' . ($fs['percent'] !== null ? $e(number_format($fs['percent'], 1) . '%') : $naEsc) . '</span></div></td></tr>';
    }
    echo '</tbody></table></div>';
} else {
    echo '<div class="card-body"><div class="alert alert-info mb-0 py-2 small"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>' . $e(t('serverStatus', 'noStorageData')) . '</div></div>';
}
echo '</div></div></div>';

/* Network Interfaces Card */
$vCnt = count(array_filter($interfaces, fn($i) => $i['virtual']));
$collapseV = ($vCnt > 0 && $vCnt < count($interfaces));
echo '<div class="card shadow-sm mb-3"><div class="card-header bg-light d-flex flex-wrap align-items-center justify-content-between gap-2">'
   . '<div class="d-flex align-items-center gap-2"><i class="bi bi-ethernet text-primary" aria-hidden="true"></i><h5 class="card-title mb-0 fs-6 fw-semibold">' . $e(t('serverStatus', 'networkInterfaces')) . '</h5><span class="badge text-bg-secondary">' . count($interfaces) . '</span></div>';
if ($collapseV) {
    echo '<div class="form-check form-switch mb-0 small"><input class="form-check-input" type="checkbox" role="switch" id="toggleVirtualInterfaces"><label class="form-check-label text-muted" for="toggleVirtualInterfaces">' . $e(sprintf(t('serverStatus', 'showVirtualInterfaces'), $vCnt)) . '</label></div>';
}
echo '</div>';
if (!empty($interfaces)) {
    echo '<div class="table-responsive"><table class="table table-sm table-hover table-striped mb-0 align-middle server-net-table"><thead class="table-light"><tr><th class="ps-3">' . $e(t('serverStatus', 'ifaceName')) . '</th><th>' . $e(t('serverStatus', 'ifaceStatus')) . '</th><th>' . $e(t('serverStatus', 'ifaceIpv4')) . '</th><th>' . $e(t('serverStatus', 'ifaceIpv6')) . '</th><th>' . $e(t('serverStatus', 'ifaceMac')) . '</th><th class="pe-3">' . $e(t('serverStatus', 'ifaceTraffic')) . '</th></tr></thead><tbody>';
    foreach ($interfaces as $if) {
        [$sCls, $sLbl] = $if['state'] === 'UP' ? ['text-bg-success', t('serverStatus', 'stateUp')] : ($if['state'] === 'DOWN' ? ['text-bg-secondary', t('serverStatus', 'stateDown')] : ['text-bg-light border text-dark', t('serverStatus', 'stateUnknown')]);
        echo '<tr' . ($if['virtual'] ? ' data-virtual-iface="1"' : '') . ($collapseV && $if['virtual'] ? ' class="d-none"' : '') . '>'
           . '<td class="ps-3"><code>' . $e($if['name']) . '</code>' . ($if['virtual'] ? ' <span class="badge text-bg-light border text-muted ms-1 fw-normal">' . $e(t('serverStatus', 'ifaceVirtualBadge')) . '</span>' : '') . '</td>'
           . '<td><span class="badge ' . $e($sCls) . '"><i class="bi bi-circle-fill me-1" style="font-size: 0.5rem; vertical-align: middle;" aria-hidden="true"></i>' . $e($sLbl) . '</span></td>'
           . '<td class="server-net-wrap">' . (!empty($if['ipv4']) ? implode('<br>', array_map($e, $if['ipv4'])) : '<span class="text-muted">&mdash;</span>') . '</td>'
           . '<td class="server-net-wrap small">' . (!empty($if['ipv6']) ? implode('<br>', array_map($e, $if['ipv6'])) : '<span class="text-muted">&mdash;</span>') . '</td>'
           . '<td>' . (!empty($if['mac']) ? '<code>' . $e($if['mac']) . '</code>' : '<span class="text-muted">&mdash;</span>') . '</td>'
           . '<td class="pe-3 small">' . ($if['rx'] !== null || $if['tx'] !== null ? '<span class="me-2" title="RX"><i class="bi bi-arrow-down text-success" aria-hidden="true"></i> ' . $e(convert_ToMB($if['rx'])) . '</span><span title="TX"><i class="bi bi-arrow-up text-primary" aria-hidden="true"></i> ' . $e(convert_ToMB($if['tx'])) . '</span>' : '<span class="text-muted">&mdash;</span>') . '</td></tr>';
    }
    echo '</tbody></table></div>';
} else {
    echo '<div class="card-body"><div class="alert alert-info mb-0 py-2 small"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>' . $e(t('serverStatus', 'noNetworkInterfaces')) . '</div></div>';
}
echo '</div>';
