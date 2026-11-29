<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/common/includes/sidebar_helpers.php') !== false) {
    http_response_code(404);
    exit;
}

function sb_link(string $label, string $href, string $icon = '', string $img = ''): array {
    $d = ['type' => 'link', 'label' => $label, 'href' => $href];
    if ($icon !== '') { $d['icon'] = $icon; }
    if ($img !== '') { $d['img'] = ['src' => $img]; }
    return $d;
}

function sb_form(string $title, string $action, array $components, string $icon = '', string $img = '', string $method = 'GET'): array {
    $d = ['type' => 'form', 'title' => $title, 'action' => $action, 'method' => $method, 'form_components' => $components];
    if ($icon !== '') { $d['icon'] = $icon; }
    if ($img !== '') { $d['img'] = ['src' => $img]; }
    return $d;
}

function sb_field(string $type, string $name, $value, array $extra = []): array {
    return array_merge(['id' => 'random', 'name' => $name, 'type' => $type, 'value' => $value ?? ''], $extra);
}

function sb_select(string $name, array $options, $selected = '', array $extra = []): array {
    return array_merge(['id' => 'random', 'name' => $name, 'type' => 'select', 'options' => $options, 'selected_value' => $selected ?? ''], $extra);
}

function sb_date(string $name, $value, string $captionKey, bool $sidebar = true): array {
    $d = ['id' => 'random', 'name' => $name, 'type' => 'date', 'value' => !empty($value) ? $value : '', 'caption' => t('all', $captionKey), 'tooltipText' => t('Tooltip', 'Date')];
    if ($sidebar) { $d['sidebar'] = true; }
    return $d;
}

function sb_ajax_user(string $table, $value, array $extra = []): array {
    return array_merge([
        'id' => 'random', 'name' => 'username', 'type' => 'text', 'value' => $value ?? '',
        'datalist' => ['type' => 'ajax', 'url' => 'library/ajax/json_api.php', 'search_param' => 'username',
                       'params' => ['datatype' => 'usernames', 'action' => 'list', 'table' => $table]],
        'tooltipText' => t('Tooltip', 'Username'), 'caption' => t('all', 'Username'), 'sidebar' => true,
    ], $extra);
}

function sb_order_fields(array $allOpts, $defaultFields, $curFields, $curOrderBy, $curOrderType, int $size = 7, string $defaultOrderType = 'asc', $defaultOrderBy = null): array {
    $firstKey = $defaultOrderBy ?? (array_is_list($allOpts) ? $allOpts[0] : array_key_first($allOpts));
    return [
        sb_select('sqlfields[]', $allOpts, $curFields ?? $defaultFields, ['caption' => t('button', 'AccountingFieldsinQuery'), 'multiple' => true, 'size' => $size, 'show_controls' => true]),
        sb_select('orderBy', $allOpts, $curOrderBy ?? $firstKey, ['caption' => t('button', 'OrderBy')]),
        sb_select('orderType', ['asc' => 'Ascending', 'desc' => 'Descending'], $curOrderType ?? $defaultOrderType, ['caption' => t('sidebar', 'OrderType')]),
    ];
}

function sb_support_box(array $configValues): array {
    $content = '';
    if (isset($configValues['DALORADIUS_VERSION'])) {
        $content .= '<br>version ' . $configValues['DALORADIUS_VERSION'];
        if (!empty($configValues['DALORADIUS_DATE'])) {
            $content .= ' / ' . $configValues['DALORADIUS_DATE'];
        }
    }
    return [
        'type' => 'textarea',
        'content' => sprintf('daloRADIUS - RADIUS Management%s', $content),
        'readmore' => ['href' => 'https://github.com/lirantal/daloradius', 'title' => t('sidebar', 'ReadMore'), 'label' => t('sidebar', 'ReadMore')],
    ];
}

function sb_crud(array $opts, array $spec): array {
    $ic = $spec['icons'] ?? ['plus-circle-fill', 'list-ul', 'pencil-square', 'x-circle-fill'];
    $img = $spec['imgs'] ?? ['', '', '', ''];
    $d = [sb_link($spec['new'][0], $spec['new'][1], $ic[0], $img[0])];
    if (!empty($spec['extra_top'])) {
        foreach ($spec['extra_top'] as $item) { $d[] = $item; }
    }
    if (count($opts) > 0) {
        if (!empty($spec['unshift'])) { array_unshift($opts, ''); }
        $d[] = sb_link($spec['list'][0], $spec['list'][1], $ic[1], $img[1]);
        $field = is_callable($spec['field']) ? ($spec['field'])($opts) : $spec['field'];
        $d[] = sb_form($spec['edit'][0], $spec['edit'][1], [$field], $ic[2], $img[2]);
        if (!empty($spec['extra_mid'])) {
            foreach ($spec['extra_mid'] as $item) { $d[] = $item; }
        }
        $d[] = sb_link($spec['del'][0], $spec['del'][1], $ic[3], $img[3]);
    }
    return $d;
}
