<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/ip_pool_pages_pdo.php';
include_once __DIR__ . '/include/management/functions.php';

dalo_render_list_page([
    'intro' => 'mngradippoollist.php', 'help' => 'mngradippoollist', 'defaultOrderBy' => 'expiry_time', 'defaultOrderType' => 'desc',
    'extra_js' => ['static/js/request.js', 'static/js/readonly_info.js'],
    'checkbox_name' => 'item[]', 'del_action' => 'mng-rad-ippool-del.php', 'escape_all' => true, 'errorMsg' => 'Unable to load IP pools',
    'cols' => fn() => ['id' => t('all', 'ID'), 'pool_name' => t('all', 'PoolName'), 'framedipaddress' => t('all', 'IPAddress'),
                       'nasipaddress' => t('all', 'NASIPAddress'), 'CalledStationId' => t('all', 'CalledStationId'),
                       'CallingStationID' => t('all', 'CallingStationID'), 'expiry_time' => t('all', 'ExpiryTime'),
                       'username' => t('all', 'Username'), 'pool_key' => t('all', 'PoolKey')],
    'prepare' => function () {
        global $configValues;
        $v = $_GET['pool_name'] ?? '';
        if (!is_string($v) || strlen($v) > 4096 || strpos($v, "\0") !== false || !preg_match('//u', $v)) { throw new InvalidArgumentException('Invalid pool filter'); }
        $pn = str_replace('%', '', trim($v));
        return ['pdo' => dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default'),
                'tbl' => dalo_ippool_table($configValues),
                'where' => $pn !== '' ? ' WHERE pool_name LIKE ?' : '', 'bind' => $pn !== '' ? ['%' . $pn . '%'] : [],
                'pqs' => $pn !== '' ? '&pool_name=' . rawurlencode($pn) : '',
                'title_suffix' => $pn !== '' ? ' :: ' . dalo_esc($pn) : ''];
    },
    'count' => fn($c) => (int)dalo_ippool_query($c['pdo'], "SELECT COUNT(id) FROM {$c['tbl']}{$c['where']}", $c['bind'])->fetchColumn(),
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_ippool_query($c['pdo'],
        "SELECT id,pool_name,framedipaddress,nasipaddress,calledstationid,callingstationid,expiry_time,username,pool_key FROM {$c['tbl']}{$c['where']} ORDER BY $ob $ot LIMIT ?,?",
        array_merge($c['bind'], [$off, $lim]))->fetchAll(PDO::FETCH_NUM),
    'render_row' => function ($r, $c, $i, $raw) {
        [$id, $pn, $ip, $nas, $csid, $clsid, $exp, $u, $pk] = $r;
        $rawPn = (string)$raw[1]; $rawU = (string)$raw[7]; $item = 'ippool-' . $id; $na = t('all', 'NotAvailable');
        $t1 = get_tooltip_list_str(['subject' => $pn, 'actions' => [
            ['href' => 'mng-rad-ippool-list.php?pool_name=' . rawurlencode($rawPn), 'label' => 'Apply Filter'],
            ['href' => "mng-rad-ippool-edit.php?item=$item", 'label' => t('Tooltip', 'EditIPAddress')],
            ['href' => "mng-rad-ippool-del.php?item[]=$item", 'label' => t('Tooltip', 'RemoveIPAddress')],
        ]]);
        $t2 = preg_match(LOOSE_IP_REGEX, $ip) ? get_tooltip_list_str(['subject' => $ip, 'actions' => [['href' => 'acct-ipaddress.php?ipaddress=' . urlencode($ip), 'label' => t('button', 'IPAccounting')]]]) : ($ip ?: $na);
        $t3 = (preg_match(IP_REGEX, $nas) || preg_match(HOSTNAME_REGEX, $nas)) ? get_tooltip_list_str(['subject' => $nas, 'actions' => [['href' => 'acct-nasipaddress.php?ipaddress=' . urlencode($nas), 'label' => t('button', 'NASIPAccounting')]]]) : ($nas ?: $na);
        if ($rawU !== '') {
            $aid = "divContainerUserInfo_$i"; $acts = [];
            if (user_exists($c['pdo'], $rawU, 'CONFIG_DB_TBL_RADACCT')) { $acts[] = ['href' => 'acct-username.php?username=' . rawurlencode($rawU), 'label' => t('button', 'UserAccounting')]; }
            if (user_exists($c['pdo'], $rawU, 'CONFIG_DB_TBL_RADCHECK')) { $acts[] = ['href' => 'mng-edit.php?username=' . rawurlencode($rawU), 'label' => t('Tooltip', 'UserEdit')]; }
            $t4 = get_tooltip_list_str(['subject' => $u, 'onclick' => "daloInfo.user('$aid','username=" . rawurlencode($rawU) . "')", 'ajax_id' => $aid, 'actions' => $acts]);
        } else { $t4 = $na; }
        $badge = $exp !== '' ? sprintf('<span class="badge %s">%s</span>', strtotime($exp) > time() ? 'text-bg-success' : 'text-bg-danger', $exp) : $na;
        return [get_checkbox_str(['name' => 'item[]', 'value' => $item, 'label' => $id]), $t1, $t2, $t3, $csid ?: $na, $clsid ?: $na, $badge, $t4, $pk ?: $na];
    },
]);
