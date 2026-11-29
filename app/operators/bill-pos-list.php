<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/catalog_reads_pdo.php';

dalo_render_list_page([
    'intro' => 'billposlist.php', 'help' => 'billposlist',
    'extra_js' => ['static/js/request.js', 'static/js/readonly_info.js'],
    'checkbox_name' => 'username[]', 'del_action' => 'mng-del.php', 'escape_all' => true,
    'before_table' => function () { echo '<div id="returnMessages"></div>'; },
    'additional_controls' => [
        ['onclick' => "disableCheckbox('listall','library/ajax/user_actions.php')", 'label' => 'Disable', 'class' => 'btn-primary'],
        ['onclick' => "enableCheckbox('listall','library/ajax/user_actions.php')", 'label' => 'Enable', 'class' => 'btn-secondary'],
        ['onclick' => "refillSessionTimeCheckbox('listall', 'library/ajax/user_actions.php')", 'label' => 'Refill Session Time', 'class' => 'btn-secondary'],
        ['onclick' => "refillSessionTrafficCheckbox('listall', 'library/ajax/user_actions.php')", 'label' => 'Refill Session Traffic', 'class' => 'btn-secondary'],
    ],
    'cols' => fn() => ['id' => t('all', 'ID'), 'contactperson' => t('ContactInfo', 'ContactPerson'), 'company' => t('ContactInfo', 'Company'),
                       'username' => t('all', 'Username'), t('all', 'Password'), 'planname' => t('ContactInfo', 'PlanName')],
    'prepare' => function () {
        global $configValues, $planname;
        dalo_catalog_read_inputs($_GET, ['orderBy', 'orderType', 'planname']);
        $planname = is_string($_GET['planname'] ?? null) ? $_GET['planname'] : '';
        $pdo = dalo_catalog_read_open($configValues);
        [$sql, $vals] = dalo_catalog_pos_query($pdo, $configValues, $planname);
        return ['pdo' => $pdo, 'sql' => $sql, 'vals' => $vals,
                'pqs' => $planname !== '' ? '&planname=' . urlencode($planname) : '',
                'title_suffix' => $planname !== '' ? ' :: ' . dalo_esc($planname) : ''];
    },
    'count' => fn($c) => (int)dalo_catalog_read_rows($c['pdo'], "SELECT COUNT(*) FROM ({$c['sql']}) AS catalog_count", $c['vals'])[0][0],
    'rows' => fn($c, $ob, $ot, $off, $lim) => dalo_catalog_read_rows($c['pdo'], $c['sql'] . " ORDER BY $ob $ot LIMIT :offset, :limit", $c['vals'] + [':offset' => $off, ':limit' => $lim]),
    'on_error' => fn($e) => dalo_catalog_read_failure($e),
    'render_row' => function ($r, $c, $i, $raw) {
        global $configValues;
        [$u, $id, $val, $attr, $cp, , $pn, $comp, , $dis] = $r;
        $rawU = (string)$raw[0];
        $type = ($attr == 'Auth-Type' && $val == 'Accept') ? ((preg_match(MACADDR_REGEX, $u) || preg_match(IP_REGEX, $u)) ? 'MAC' : 'PIN') : 'USER';
        $img = sprintf('<i class="bi bi-%s-circle-fill text-%s me-1" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="%s"></i>', $dis ? 'dash' : 'check', $dis ? 'danger' : 'success', $dis ? 'disabled' : 'enabled');
        $bIcon = ['PIN' => '123', 'MAC' => 'ethernet', 'USER' => 'person-fill'][$type];
        $badge = sprintf('<i class="bi bi-%s me-1" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="%s"></i>', $bIcon, strtolower($type));
        $auth = strtolower($configValues['CONFIG_IFACE_PASSWORD_HIDDEN']) === 'yes' ? '[Password is hidden]' : $val;
        $aid = 'divContainerUserInfo_' . $i;
        $tt = get_tooltip_list_str(['subject' => sprintf('%s%s<span class="badge bg-primary ms-1">%s</span>', $img, $badge, $u),
            'onclick' => "daloInfo.user('$aid','username=" . urlencode($rawU) . "')", 'ajax_id' => $aid,
            'actions' => [['href' => 'bill-pos-edit.php?username=' . urlencode($rawU), 'label' => t('Tooltip', 'UserEdit')]]]);
        return [get_checkbox_str(['name' => 'username[]', 'value' => $u, 'label' => $id]), $cp, $comp, $tt, $auth, $pn];
    },
]);
