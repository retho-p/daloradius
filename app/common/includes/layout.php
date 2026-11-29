<?php
/* Shared HTML, table, form, sidebar menu, and tab layout helpers. */
if (strpos($_SERVER['PHP_SELF'] ?? '', '/common/includes/layout.php') !== false) {
    http_response_code(404);
    exit;
}

const DEFAULT_COMMON_PROLOGUE_CSS = [
    'static/css/bootstrap.min.css',
    'static/css/icons/bootstrap-icons.min.css',
    'static/css/daloradius-responsive.css',
];
const DEFAULT_COMMON_PROLOGUE_JS = ['static/js/pages_common.js'];
const DEFAULT_COMMON_EPILOGUE_JS = ['static/js/bootstrap.bundle.min.js'];

function fix_placeholder_text($text) {
    $text = str_replace('"', "'", strip_tags(html_entity_decode((string)$text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    return trim((string)preg_replace('/[\s\h\v\xA0]+/u', ' ', $text));
}

function date_range_default($strategy = 'current_month') {
    $now = time();
    return match ($strategy) {
        'all_time'       => ['start' => '', 'end' => ''],
        'month_to_date'  => ['start' => date('Y-m-01', $now), 'end' => date('Y-m-d', $now)],
        'year_to_date'   => ['start' => date('Y-01-01', $now), 'end' => date('Y-m-d', $now)],
        'previous_month' => (static function () use ($now) {
            $p = mktime(0, 0, 0, (int)date('n', $now) - 1, 1, (int)date('Y', $now));
            return ['start' => date('Y-m-01', $p), 'end' => date('Y-m-t', $p)];
        })(),
        'last_7_days'    => ['start' => date('Y-m-d', strtotime('-6 days', $now)), 'end' => date('Y-m-d', $now)],
        'last_30_days'   => ['start' => date('Y-m-d', strtotime('-29 days', $now)), 'end' => date('Y-m-d', $now)],
        default          => ['start' => date('Y-m-01', $now), 'end' => date('Y-m-t', $now)],
    };
}

function print_html_prologue($title, $lang = 'en', $extra_css = [], $extra_js = [], $inline_extra_css = '', $inline_extra_js = '',
                             $common_css = DEFAULT_COMMON_PROLOGUE_CSS, $common_js = DEFAULT_COMMON_PROLOGUE_JS) {
    global $configValues;
    $lang = strtolower((string)$lang);
    $dir = ($lang === 'ar') ? 'rtl' : 'ltr';
    $pageTitle = ucfirst((string)$title) . ' :: daloRADIUS';
    echo "<!DOCTYPE html>\n<html lang=\"{$lang}\" dir=\"{$dir}\">\n<head>\n<title>{$pageTitle}</title>\n"
       . "<meta charset=\"utf-8\">\n<meta http-equiv=\"content-type\" content=\"text/html; charset=utf-8\">\n"
       . "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n<meta name=\"copyright\" content=\"Filippo Lauria\">\n<meta name=\"robots\" content=\"noindex\">\n"
       . "<link rel=\"apple-touch-icon\" sizes=\"180x180\" href=\"static/images/favicon/apple-touch-icon.png\">\n"
       . "<link rel=\"icon\" type=\"image/png\" sizes=\"32x32\" href=\"static/images/favicon/favicon-32x32.png\">\n"
       . "<link rel=\"icon\" type=\"image/png\" sizes=\"16x16\" href=\"static/images/favicon/favicon-16x16.png\">\n"
       . "<link rel=\"manifest\" href=\"static/images/favicon/site.webmanifest\">\n";
    foreach (array_merge($common_css, $extra_css) as $href) { printf("<link rel=\"stylesheet\" href=\"%s\">\n", $href); }
    if (!empty($inline_extra_css)) { echo "<style>{$inline_extra_css}</style>\n"; }
    foreach (array_merge($common_js, $extra_js) as $src) { printf("<script src=\"%s\"></script>\n", $src); }
    if (!empty($inline_extra_js)) { echo "<script>{$inline_extra_js}</script>\n"; }
    echo "</head>\n<body>\n<div class=\"app-page\">\n";
    include_once 'include/menu/nav.php';
    if (file_exists('include/menu/subnav.php') && is_readable('include/menu/subnav.php')) {
        include_once 'include/menu/subnav.php';
    }
    echo '<div class="container-fluid app-shell px-0"><div class="row g-0">'
       . '<aside id="sidebarOffcanvas" class="offcanvas-lg offcanvas-start app-sidebar col-lg-2 bg-light text-dark border-end" tabindex="-1" aria-labelledby="sidebarOffcanvasLabel">'
       . '<div class="offcanvas-header d-lg-none"><h2 class="offcanvas-title fs-5" id="sidebarOffcanvasLabel">Menu</h2>'
       . '<button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebarOffcanvas" aria-label="Close"></button></div>'
       . '<div class="offcanvas-body d-block p-2 p-lg-3">';
    include_once 'include/menu/sidebar.php';
    echo "</div></aside><main class=\"app-content col-12 col-lg-10 p-2 p-lg-3 bg-white text-dark\">\n";
}

function print_footer_and_html_epilogue($inline_extra_js = '', $extra_js = [], $common_js = DEFAULT_COMMON_EPILOGUE_JS) {
    echo "</main></div></div>\n"
       . '<div class="app-footer p-3 p-lg-4 text-center text-bg-light border-top border-bottom"><div class="d-flex align-items-center">'
       . '<div class="flex-shrink-0 text-bg-white"><img src="static/images/daloradius_small.png" alt="daloRADIUS"></div><div class="flex-grow-1 ms-3">';
    include 'page-footer.php';
    echo '</div></div></div></div>';
    foreach (array_merge($common_js, $extra_js) as $src) { printf("<script src=\"%s\"></script>\n", $src); }
    echo "<script>\n" . (!empty($inline_extra_js) ? $inline_extra_js . "\n" : '')
       . "var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle=\"tooltip\"]')),\n"
       . "tooltipList = tooltipTriggerList.map(function (el) { return new bootstrap.Tooltip(el); });\n"
       . "</script>\n</body></html>";
}

function print_title_and_help($title, $help = '') {
    printf('<h3>%s', $title);
    if (empty($help)) { echo "</h3>\n"; return; }
    $id = 'modal_' . rand();
    echo "<button type=\"button\" class=\"btn btn-light ms-2\" data-bs-toggle=\"modal\" data-bs-target=\"#{$id}\"><i class=\"bi bi-question-circle\"></i></button></h3>\n"
       . "<div class=\"modal fade\" id=\"{$id}\" tabindex=\"-1\" aria-labelledby=\"{$id}_label\" aria-hidden=\"true\"><div class=\"modal-dialog modal-lg\"><div class=\"modal-content\">"
       . "<div class=\"modal-header\"><h1 class=\"modal-title fs-5\" id=\"{$id}_label\">{$title} :: help</h1><button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"modal\" aria-label=\"Close\"></button></div>"
       . "<div class=\"modal-body\">{$help}</div>"
       . "<div class=\"modal-footer\"><button type=\"button\" class=\"btn btn-secondary\" data-bs-dismiss=\"modal\">Close</button></div>"
       . "</div></div></div>\n";
}

function open_form($d = []) {
    $name = !empty($d['name']) ? $d['name'] : 'form-' . rand();
    $id = !empty($d['id']) ? $d['id'] : $name;
    printf('<form name="%s" id="%s"', $name, $id);
    if (!empty($d['disabled'])) { echo ' disabled'; }
    if (!empty($d['hidden'])) { echo ' style="display: none"'; }
    if (!empty($d['action'])) { printf(' action="%s"', $d['action']); }
    printf(' method="%s">', strtoupper(!empty($d['method']) ? $d['method'] : 'POST'));
}

function close_form() { echo '</form>'; }

function open_fieldset($d = []) {
    echo '<fieldset class="mt-2" style="display: ' . (!empty($d['hidden']) ? 'none' : 'block') . '"';
    if (!empty($d['id'])) { printf(' id="%s"', strip_tags(trim($d['id']))); }
    if (!empty($d['disabled'])) { echo ' disabled'; }
    echo '>';
    if (!empty($d['title'])) { printf('<h5>%s</h5>', strip_tags(trim(html_entity_decode($d['title'])))); }
    echo '<div class="row">';
}

function close_fieldset() { echo '</div></fieldset>'; }

function print_back_to_previous_page() {
    if (!empty(trim((string)($_SESSION['PREV_LIST_PAGE'] ?? '')))) {
        printf('<div style="float: right; text-align: right; margin: 0; font-size: small"><a href="%s" title="Back to Previous Page">Back to Previous Page</a></div>', trim($_SESSION['PREV_LIST_PAGE']));
        unset($_SESSION['PREV_LIST_PAGE']);
    }
}

/* --- TABLE LAYOUT FUNCTIONS --- */

function get_tooltip_list_str($d) {
    $onclick = isset($d['onclick']) ? sprintf('onclick="%s"', $d['onclick']) : '';
    $res = "<div class=\"dropdown\"><a href=\"#\" class=\"d-block link-dark text-decoration-none dropdown-toggle\" {$onclick} data-bs-toggle=\"dropdown\" aria-expanded=\"false\">{$d['subject']}</a><ul class=\"dropdown-menu text-small\">";
    if (!empty($d['actions']) && is_array($d['actions'])) {
        foreach ($d['actions'] as $a) { $res .= sprintf('<li><a class="dropdown-item" href="%s">%s</a></li>', $a['href'], $a['label']); }
        if (isset($d['ajax_id']) || isset($d['content'])) { $res .= '<li><hr class="dropdown-divider"></li>'; }
    }
    if (isset($d['ajax_id'])) { $res .= sprintf('<li><span class="dropdown-item" id="%s"><i class="bi bi-hourglass-split"></i></span></li>', $d['ajax_id']); }
    elseif (isset($d['content'])) { $res .= sprintf('<li><span class="dropdown-item">%s</span></li>', $d['content']); }
    return $res . '</ul></div>';
}

function print_tooltip_list($d) { echo get_tooltip_list_str($d); }

function get_nas_tooltip_str($shortname, $ipaddress) {
    $shortname = trim((string)$shortname);
    $ipaddress = trim((string)$ipaddress);
    if ($ipaddress === '') { return $shortname !== '' ? $shortname : t('all', 'NotDefined'); }
    $hasShort = ($shortname !== '');
    $d = [
        'subject' => $hasShort ? $shortname : $ipaddress,
        'actions' => [
            ['href' => sprintf('acct-nasipaddress.php?nasipaddress=%s', urlencode($ipaddress)), 'label' => t('button', 'NASIPAccounting')],
            ['href' => sprintf('mng-rad-nas-edit.php?nasname=%s', urlencode($ipaddress)), 'label' => t('button', 'EditNAS')],
        ],
    ];
    if ($hasShort) { $d['content'] = t('all', 'NASIPAddress') . ': ' . $ipaddress; }
    return get_tooltip_list_str($d);
}

function print_common_controls($name) {
    $fn = 'select_' . rand();
    echo "<div class=\"btn-group btn-group-sm\" role=\"group\">"
       . "<button type=\"button\" class=\"btn btn-outline-primary btn-sm\" onclick=\"{$fn}('all')\">Select All</button>"
       . "<button type=\"button\" class=\"btn btn-outline-danger btn-sm\" onclick=\"{$fn}('none')\">Select None</button></div>"
       . "<script>function {$fn}(w){var s=(w=='all'),b=document.getElementsByName('{$name}');for(var i=0;i<b.length;i++)if(b[i].type=='checkbox')b[i].checked=s;}</script>\n";
}

function print_additional_controls($descriptors) {
    foreach ($descriptors as $d) {
        $label = (isset($d['icon']) ? sprintf('<i class="bi bi-%s me-1"></i>', trim($d['icon'])) : '') . ($d['label'] ?? '');
        printf('<button class="btn btn-sm %s ms-1" type="button" onclick="%s">%s</button>', $d['class'] ?? 'btn-primary', $d['onclick'], $label);
    }
}

function get_csv_export_control($extra_query = '', $label = null) {
    $href = 'include/management/fileExport.php?reportFormat=csv';
    $extra = ltrim(trim((string)$extra_query), '&');
    if ($extra !== '') { $href .= '&' . $extra; }
    return ['onclick' => sprintf("location.href='%s'", $href), 'label' => $label ?? t('button', 'CSVExport'), 'class' => 'btn-light', 'icon' => 'filetype-csv'];
}

function get_checkbox_str($d) {
    $id = $d['id'] ?? 'checkbox-' . rand();
    $res = sprintf('<div class="form-check"><input class="form-check-input" type="checkbox" value="%s" name="%s" id="%s">', $d['value'], $d['name'], $id);
    if (!empty($d['label'])) { $res .= sprintf('<label class="form-check-label" for="%s">%s</label>', $id, $d['label']); }
    return $res . '</div>';
}

function print_checkbox($d) { echo get_checkbox_str($d); }

function print_table_prologue($d) {
    echo '<div class="row g-2 p-0 my-3 align-items-center table-controls">'
       . '<div class="col-12 col-lg-4 d-flex justify-content-start align-items-center flex-wrap gap-1">';
    if (isset($d['start']) && is_array($d['start'])) {
        if (isset($d['start']['common_controls'])) { print_common_controls($d['start']['common_controls']); }
        if (isset($d['start']['additional_controls']) && is_array($d['start']['additional_controls'])) { print_additional_controls($d['start']['additional_controls']); }
    }
    echo '</div><div class="col-12 col-lg-4 d-flex justify-content-center align-items-center flex-wrap gap-1">';
    if (!empty($d['center']['draw'])) { print_page_numbering($d['center']['params']); }
    echo '</div><div class="col-12 col-lg-4 d-flex justify-content-start justify-content-lg-end align-items-center flex-wrap gap-1">';
    if (isset($d['end']) && is_array($d['end'])) { print_additional_controls($d['end']); }
    echo '</div></div>';
}

function print_simple_table($table) {
    if (!isset($table['title'], $table['rows']) || !count($table['rows'])) { return; }
    echo '<div class="container mb-4"><div class="col-12 col-lg-8 offset-lg-2">';
    printf('<h5>%s</h5><div class="table-responsive"><table class="table table-striped">', $table['title']);
    foreach ($table['rows'] as [$k, $v]) {
        printf('<tr class="row"><th scope="row" class="col-6 text-end">%s</th><td class="col-6 text-start">%s</td></tr>', $k, $v);
    }
    echo '</table></div></div></div>';
}

function print_table_top($d = []) {
    if (isset($d['form'])) { open_form($d['form']); }
    $class = 'table table-striped table-hover' . (isset($d['class']) ? ' ' . $d['class'] : '');
    $class = implode(' ', array_unique(explode(' ', $class)));
    echo "\n<div class=\"table-responsive mb-3\"><table class=\"{$class}\"><thead><tr>\n";
}

function print_table_middle() { echo "\n</tr></thead><tbody>\n"; }

function print_table_foot($p) {
    printf('<tfoot><tr><td colspan="%s">displayed <strong>%s</strong> record(s)', $p['colspan'], $p['rows_per_page']);
    if (!empty($p['multiple_pages'])) { printf(' out of <strong>%s</strong>', $p['num_rows']); }
    echo "</td></tr></tfoot>\n";
}

function print_table_bottom($d = []) {
    echo "</tbody>\n";
    if (isset($d['table_foot'])) { print_table_foot($d['table_foot']); }
    echo "</table>\n</div>\n";
    if (isset($d['form'])) {
        print_form_component(['name' => 'csrf_token', 'type' => 'hidden', 'value' => dalo_csrf_token()]);
        close_form();
    }
}

function print_table_row($row) {
    echo '<tr>';
    foreach ($row as $item) { printf('<td>%s</td>', $item); }
    echo '</tr>';
}

/* --- SHARED FORM & MENU COMPONENT HELPERS --- */

function _dalo_resolve_id(array $d, bool $allowRandom = false): string {
    if (empty($d['id'])) { return (string)($d['name'] ?? ''); }
    if ($allowRandom && strtolower(trim((string)$d['id'])) === 'random') { return 'id_' . rand(); }
    return (string)$d['id'];
}

function _dalo_prepare_datalist(array $d, string $id): ?array {
    if (empty($d['datalist']) || !is_array($d['datalist'])) { return null; }
    $dl = $d['datalist'];
    $type = (isset($dl['type']) && in_array(strtolower(trim($dl['type'])), ['traditional', 'shared', 'ajax'], true))
        ? strtolower(trim($dl['type'])) : 'traditional';
    if (!isset($dl['type']) || $type === 'traditional' && !isset($dl['options'])) {
        $dl = ['type' => 'traditional', 'options' => $dl];
    } else {
        $dl['type'] = $type;
    }
    $seed = ($type === 'shared') ? ($dl['id'] ?? null) : $id;
    if ($seed === null) { return null; }
    $dl['datalist_id'] = $seed . '_list';
    if ($type === 'ajax') {
        $pairs = [];
        foreach ($dl['params'] ?? [] as $k => $v) { $pairs[] = "$k=$v"; }
        $dl['qs'] = implode('&', $pairs);
    }
    return $dl;
}

function _dalo_render_datalist(array $dl, string $inputId): void {
    $dlId = $dl['datalist_id'];
    if ($dl['type'] === 'traditional') {
        printf('<datalist id="%s">', $dlId);
        foreach ($dl['options'] as $v) { printf("<option value=\"%s\">\n", htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8')); }
        echo '</datalist>';
    } elseif ($dl['type'] === 'ajax') {
        printf('<datalist id="%s"></datalist>', $dlId);
        $in = 'input_' . rand();
        $dlv = 'datalist_' . rand();
        $sp = 'searchparam_' . rand();
        echo "<script>var {$in}=document.getElementById('{$inputId}'),{$dlv}=document.getElementById('{$dlId}');"
           . "{$in}.oninput=function(){var {$sp}={$in}.value;if({$sp}.length>=3){{$dlv}.innerHTML='';"
           . "var url=`{$dl['url']}?{$dl['qs']}&{$dl['search_param']}=\${{$sp}}`;"
           . "const x=new XMLHttpRequest();x.open('GET',url,true);x.getResponseHeader('Content-type','application/json');"
           . "x.onload=function(){JSON.parse(this.responseText).forEach(function(item){var o=document.createElement('option');o.value=item;{$dlv}.appendChild(o);});};x.send();}};</script>\n";
    }
}

function _dalo_render_input(array $d, bool $menu): void {
    global $configValues;
    $id = _dalo_resolve_id($d, $menu);
    $type = strtolower((string)($d['type'] ?? 'text'));
    if ($menu) { echo '<div class="text-start">'; }
    if (!empty($d['caption']) && !in_array($type, ['hidden', 'button', 'submit'], true)) {
        if ($menu) { printf('<label for="%s" class="form-label d-inline ms-1"><small>%s</small></label>', $id, $d['caption']); }
        else { printf('<label for="%s" class="%s mx-1 mb-1">%s</label>', $id, in_array($type, ['radio', 'checkbox'], true) ? 'form-check-label' : 'form-label', $d['caption']); }
    }
    if (!$menu && !empty($d['random'])) { echo '<div class="input-group">'; }
    $cls = $menu ? 'form-control form-control-sm' : (in_array($type, ['radio', 'checkbox'], true) ? 'form-check-input' : 'form-control');
    printf('<input class="%s" type="%s" name="%s" id="%s"', $cls, $type, $d['name'], $id);

    if (array_key_exists('value', $d) && ($v = trim((string)$d['value'])) !== '') {
        printf(' value="%s"', htmlspecialchars($v, ENT_QUOTES, 'UTF-8'));
    }
    if ($type === 'password') {
        $max = array_key_exists('maxlength', $d) ? $d['maxlength'] : $configValues['CONFIG_DB_PASSWORD_MAX_LENGTH'];
        $min = array_key_exists('minlength', $d) ? $d['minlength'] : $configValues['CONFIG_DB_PASSWORD_MIN_LENGTH'];
        if ($max !== null) { printf(' maxlength="%d"', (int)$max); }
        if ($min !== null) { printf(' minlength="%d"', (int)$min); }
    }
    if (in_array($type, ['number', 'date'], true)) {
        foreach (['min', 'max'] as $a) { if (isset($d[$a]) && trim((string)$d[$a]) !== '') { printf(' %s="%s"', $a, trim((string)$d[$a])); } }
        if ($type === 'number' && isset($d['step']) && trim((string)$d['step']) !== '') { printf(' step="%s"', trim((string)$d['step'])); }
    }
    if (!$menu && in_array($type, ['button', 'submit'], true)) { echo ' class="btn btn-primary"'; }
    if (!$menu && in_array($type, ['checkbox', 'radio'], true) && !empty($d['checked'])) { echo ' checked'; }
    if (!empty($d['disabled'])) { echo ' disabled'; }
    if (!empty($d['required'])) { echo ' required'; }
    if (!$menu && isset($d['tabindex'])) { printf(' tabindex="%s"', $d['tabindex']); }
    if (isset($d['pattern'])) { printf(' pattern="%s"', $d['pattern']); }
    if (!$menu && isset($d['title'])) { printf(' title="%s"', preg_replace('/\s+/', ' ', str_replace("\n", ' ', strip_tags((string)$d['title'])))); }
    if (!$menu && isset($d['onclick'])) { printf(' onclick="%s"', $d['onclick']); }

    $dl = _dalo_prepare_datalist($d, $id);
    if ($dl !== null) { printf(' list="%s" autocomplete="off"', $dl['datalist_id']); }

    if ($menu && array_key_exists('tooltipText', $d)) {
        $tt = fix_placeholder_text($d['tooltipText']);
        printf(' data-bs-toggle="tooltip" data-bs-placement="right" data-bs-title="%s" placeholder="%s"', $tt, $tt);
    } elseif (!$menu && !empty($d['tooltipText'])) {
        $tt = fix_placeholder_text($d['tooltipText']);
        printf(' placeholder="%s"', $tt);
        if (array_key_exists('sidebar', $d) && $d['sidebar'] !== false) { printf(' tooltipText="%s"', $tt); }
        printf(' aria-describedby="%s-help"', $id);
    }
    echo '>';

    if (!$menu && !empty($d['random'])) {
        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        $chars = json_encode((string)($configValues['CONFIG_USER_ALLOWEDRANDOMCHARS'] ?? ''), $flags);
        $onclick = sprintf('randomAlphanumeric(%s, 8, %s)', json_encode($id, $flags), is_string($chars) ? $chars : '""');
        printf('<span class="input-group-text"><button class="btn btn-link btn-sm" type="button" onclick="%s" data-bs-toggle="tooltip" data-bs-placement="right" data-bs-title="Random"><i class="bi bi-shuffle"></i></button></span></div>',
            htmlspecialchars($onclick, ENT_QUOTES, 'UTF-8'));
    }
    if ($dl !== null) { _dalo_render_datalist($dl, $id); }
    if ($menu) { echo '</div>'; }
}

function _dalo_render_select(array $d, bool $menu): void {
    $id = _dalo_resolve_id($d, $menu);
    if ($menu) { echo '<div class="text-start">'; }
    if (isset($d['caption'])) {
        printf($menu ? '<label for="%s" class="form-label d-inline ms-1"><small>%s</small></label>' : '<label for="%s" class="form-label mb-1">%s</label>', $id, $d['caption']);
    }
    printf('<select class="%s" name="%s" id="%s"', $menu ? 'form-select form-select-sm' : 'form-select', $d['name'], $id);
    if (isset($d['onchange'])) { printf(' onchange="%s"', $d['onchange']); }
    if (!empty($d['multiple'])) { echo ' multiple'; }
    if (!$menu && isset($d['title'])) { printf(' title="%s"', preg_replace('/\s+/', ' ', str_replace("\n", ' ', strip_tags((string)$d['title'])))); }
    if (!empty($d['size']) && (int)$d['size'] > 0) { printf(' size="%s"', $d['size']); }
    if (!isset($d['options']) || !is_array($d['options'])) { echo ' disabled'; }
    if ($menu && array_key_exists('tooltipText', $d)) {
        $tt = fix_placeholder_text($d['tooltipText']);
        printf(' data-bs-toggle="tooltip" data-bs-placement="right" data-bs-title="%s" placeholder="%s"', $tt, $tt);
    } elseif (!$menu && isset($d['tooltipText']) && ($tt = fix_placeholder_text($d['tooltipText'])) !== '') {
        printf(' placeholder="%s"', $tt);
        if (array_key_exists('sidebar', $d) && $d['sidebar'] !== false) { printf(' tooltipText="%s"', $tt); }
    }
    echo '>';

    $isInt = !empty($d['integer_value']);
    $selList = (!empty($d['selected_value'])) ? (is_array($d['selected_value']) ? $d['selected_value'] : [$d['selected_value']]) : [];
    foreach ($d['options'] ?? [] as $k => $elem) {
        $val = $isInt ? (int)$k : (!is_int($k) ? $k : $elem);
        printf('<option value="%s"', htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8'));
        foreach ($selList as $sv) {
            if (($isInt && !$menu ? (int)$sv : $sv) === $val) { echo ' selected'; break; }
        }
        printf('>%s</option>', htmlspecialchars((string)$elem, ENT_QUOTES, 'UTF-8'));
    }
    echo '</select>';

    if (!empty($d['show_controls']) && !empty($d['multiple'])) {
        $fn = 'select_' . rand();
        echo $menu
            ? "<div class=\"btn-group btn-group-sm mt-1 d-flex\" role=\"group\"><button type=\"button\" class=\"btn btn-outline-primary btn-sm\" onclick=\"{$fn}('all')\">Select All</button><button type=\"button\" class=\"btn btn-outline-danger btn-sm\" onclick=\"{$fn}('none')\">Select None</button></div>"
            : "<a style=\"display: inline\" href=\"#\" onclick=\"{$fn}('all')\">Select All</a> <a style=\"display: inline\" href=\"#\" onclick=\"{$fn}('none')\">Select None</a>";
        echo "<script>function {$fn}(w){var s=(w=='all'),o=document.getElementById('{$id}').options;for(var i=0;i<o.length;i++)o[i].selected=s;}</script>\n";
    }
    if ($menu) { echo '</div>'; }
}

function print_input_field($d) { _dalo_render_input($d, false); }
function menu_print_input_field($d) { _dalo_render_input($d, true); }
function print_select($d) { _dalo_render_select($d, false); }
function menu_print_select($d) { _dalo_render_select($d, true); }

function print_calculated_select($d) {
    $id = _dalo_resolve_id($d);
    printf('<label for="%s" class="form-label mb-1">%s</label><div class="input-group"><input type="%s" class="form-control" name="%s" id="%s"', $id, $d['caption'], $d['type'], $d['name'], $id);
    if (isset($d['tabindex'])) { printf(' tabindex="%s"', $d['tabindex']); }
    printf('><span class="input-group-text">&lt;</span><select class="form-select" onchange="javascript:setText(this.id, \'%s\')" id="option-%d">', $id, rand());
    foreach ($d['options'] as $v => $l) { printf("<option value=\"%s\">%s</option>\n", $v, $l); }
    echo '</select></div>';
}

function print_textarea($d) {
    $id = _dalo_resolve_id($d);
    $cls = !empty(trim((string)($d['class'] ?? ''))) ? trim($d['class']) : 'form-control';
    printf('<label for="%s" class="form-label mb-1">%s</label><textarea class="%s" name="%s" id="%s"', $id, $d['caption'], $cls, $d['name'], $id);
    if (isset($d['oninput'])) { printf(' oninput="%s"', $d['oninput']); }
    if (isset($d['tabindex'])) { printf(' tabindex="%s"', $d['tabindex']); }
    echo '>' . (isset($d['content']) ? htmlspecialchars((string)$d['content'], ENT_QUOTES, 'UTF-8') : '') . '</textarea>';
}

function print_edit_attribute($d) {
    global $valid_ops;
    echo '<div class="d-flex flex-row justify-content-center align-items-center gap-2 my-1">'
       . sprintf('<div><a href="#" onclick="%s"><i class="bi bi-x-circle-fill text-danger me-2"></i></a><strong>%s</strong></div>', $d['onclick'], $d['attribute'])
       . sprintf('<div class="flex-fill"><input type="hidden" name="%s" value="%s"><input class="form-control" type="%s" value="%s" name="%s"></div>', $d['name'], $d['id__attribute'], $d['type'], $d['value'], $d['name'])
       . sprintf('<div><select name="%s" class="form-select">', $d['name']);
    foreach ($valid_ops as $op) { printf('<option value="%s"%s>%s</option>', $op, $op == $d['selected_option'] ? ' selected' : '', $op); }
    printf('</select></div><input type="hidden" name="%s" value="%s">', $d['name'], $d['table']);
    if (isset($d['attr_type']) || isset($d['attr_desc'])) {
        $tt = '';
        $at = strip_tags(trim((string)($d['attr_type'] ?? '')));
        $ad = strip_tags(trim((string)($d['attr_desc'] ?? '')));
        if ($at !== '') { $tt .= "Type: {$at}."; }
        if ($ad !== '') { $tt .= "\nTooltip Description: {$ad}."; }
        if (trim($tt) !== '') { printf('<div><i class="bi bi-info-circle-fill" data-bs-toggle="tooltip" data-bs-placement="left" data-bs-title="%s"></i></div>', $tt); }
    }
    echo '</div>';
}

function print_button($d) {
    $cls = isset($d['class']) ? trim($d['class']) : 'btn-primary';
    $type = isset($d['type']) ? strtolower(trim($d['type'])) : 'button';
    echo '<div class="my-3' . ($type === 'submit' || !empty($d['large']) ? ' d-grid' : '') . '">';
    printf('<button type="%s" class="btn %s"%s>', $type, $cls, isset($d['onclick']) ? sprintf(' onclick="%s"', trim($d['onclick'])) : '');
    if (isset($d['icon'])) { printf('<i class="bi bi-%s mx-1"></i>', trim($d['icon'])); }
    if (isset($d['value'])) { echo trim($d['value']); }
    echo '</button></div>';
}

function print_form_component($d) {
    $id = _dalo_resolve_id($d);
    $d['id'] = $id;
    $type = $d['type'] ?? 'text';
    $wrap = !in_array($type, ['hidden', 'button', 'submit'], true);
    if ($wrap) { printf("<div class=\"mb-1 %s\">\n", trim((string)($d['class'] ?? ''))); }
    if ($type === 'textarea') { print_textarea($d); }
    elseif ($type === 'select') { print_select($d); }
    elseif ($type === 'submit' || $type === 'button') { print_button($d); }
    else { print_input_field($d); }
    if (!empty($d['tooltipText']) && (!array_key_exists('sidebar', $d) || $d['sidebar'] === false)) {
        printf('<div id="%s-help" class="form-text">%s</div>', $id, fix_placeholder_text($d['tooltipText']));
    }
    if ($wrap) { echo "</div>\n"; }
}

/* --- MENU LAYOUT FUNCTIONS --- */

function menu_print_form_component($d) {
    $d['id'] = !empty($d['id']) ? $d['id'] : ($d['name'] ?? '');
    $type = strtolower((string)($d['type'] ?? 'text'));
    if ($type === 'select') { menu_print_select($d); } else { menu_print_input_field($d); }
}

function menu_open($title) { printf('<h1 class="fs-4">%s</h1>', $title); }
function menu_close() {}
function menu_open_section($title) { printf('<h2 class="fs-6 sidebar-heading px-3 mt-4 mb-1 text-muted text-uppercase">%s</h2><ul class="nav nav-pills nav-fill flex-column">', $title); }
function menu_close_section() { echo "</ul>\n"; }

function menu_print_link($d) {
    $label = (isset($d['icon']) ? sprintf('<i class="bi bi-%s me-1"></i>', $d['icon']) : '') . strip_tags(trim($d['label']));
    $cls = ($d['href'] === basename($_SERVER['PHP_SELF'] ?? '')) ? 'active' : '';
    printf("<li class=\"nav-item p-0 m-0\"><a class=\"nav-link py-2 px-0 m-0 %s\" href=\"%s\"%s>%s</a></li>\n", $cls, $d['href'], $cls ? ' aria-current="page"' : '', $label);
}

function menu_print_textarea($d) {
    echo '<li class="nav-item"><div class="card"><div class="card-body"><div class="d-grid gap-1">';
    printf('<small class="card-text">%s</small>', $d['content']);
    if (isset($d['readmore'])) {
        $rm = $d['readmore'];
        printf('<a target="%s" href="%s" class="btn btn-sm btn-outline-dark">%s</a>', $rm['target'] ?? '_self', $rm['href'], $rm['label']);
    }
    echo '</div></div></div></li>';
}

function menu_print_form($d) {
    foreach (['title', 'action', 'method'] as $k) { $d[$k] = strip_tags(trim($d[$k])); }
    $cur = ($d['action'] === basename($_SERVER['PHP_SELF'] ?? ''));
    $label = (isset($d['icon']) ? sprintf('<i class="bi bi-%s me-1"></i>', $d['icon']) : '') . $d['title'];
    printf('<li class="nav-item"><div class="card p-1 my-1%s"><form name="%s" action="%s" method="%s" class="d-grid gap-2"><button type="submit" class="btn %s btn-sm">%s</button>',
        $cur ? ' border border-primary' : '', $d['form_name'] ?? 'form_' . rand(), urlencode($d['action']), strtoupper($d['method']), $cur ? 'btn-primary' : 'btn-secondary', $label);
    foreach ($d['form_components'] as $c) { menu_print_form_component($c); }
    echo '</form></div></li>';
}

function menu_print_item($d) {
    match ($d['type'] ?? 'link') {
        'textarea' => menu_print_textarea($d),
        'form'     => menu_print_form($d),
        default    => menu_print_link($d),
    };
}

function menu_print($menu) {
    menu_open($menu['title']);
    foreach ($menu['sections'] as $sec) {
        menu_open_section($sec['title']);
        foreach ($sec['descriptors'] as $d) { menu_print_item($d); }
        menu_close_section();
    }
    menu_close();
}

/* --- TABS LAYOUT FUNCTIONS --- */

function _dalo_tab_meta($key): array {
    return is_array($key)
        ? [strtolower($key[0]), strtolower($key[0]) . '-tab', strtolower($key[0]) . '-button', $key[1]]
        : [strtolower($key), strtolower("$key-tab"), strtolower("$key-button"), t('title', $key)];
}

function print_tab_navbuttons($buttons) {
    if (!is_array($buttons) || !count($buttons)) { return; }
    echo '<div class="tab">';
    $i = 0;
    foreach ($buttons as $id => $cap) {
        printf('<button id="%s-button" class="tablinks%s" onclick="openTab(event, \'%s\')">%s</button>', $id, $i++ === 0 ? ' active' : '', $id, strip_tags($cap));
    }
    echo "</div>\n";
}

function print_tab_header($keywords = [], $active = 0) {
    if (!is_array($keywords) || !count($keywords)) { return; }
    echo '<ul class="nav nav-tabs" role="tablist">';
    foreach ($keywords as $i => $key) {
        [, $tabId, $btnId, $cap] = _dalo_tab_meta($key);
        $act = ($i == $active);
        printf("<li class=\"nav-item\" role=\"presentation\"><button type=\"button\" role=\"tab\" data-bs-toggle=\"tab\" class=\"nav-link%s\" id=\"%s\" data-bs-target=\"#%s\" aria-controls=\"%s\"%s>%s</button></li>\n",
            $act ? ' active' : '', $btnId, $tabId, $tabId, $act ? ' aria-selected="true"' : '', strip_tags($cap));
    }
    echo "</ul>\n";
}

function open_tab_wrapper() { echo '<div class="tab-content my-1">'; }
function close_tab_wrapper() { echo "</div>\n"; }

function open_tab($keywords = [], $index = 0, $display = false) {
    if (empty($keywords[$index])) { return; }
    [$lbl, $tabId] = _dalo_tab_meta($keywords[$index]);
    printf("<div id=\"%s\" class=\"tab-pane fade%s\" role=\"tabpanel\" aria-labelledby=\"%s\" tabindex=\"%d\">\n", $tabId, $display ? ' show active' : '', $lbl, $index);
}

function close_tab($keywords = [], $index = 0) {
    echo '</div>' . (!empty($keywords[$index]) ? '<!-- #' . _dalo_tab_meta($keywords[$index])[1] . ' -->' : '') . "\n";
}
