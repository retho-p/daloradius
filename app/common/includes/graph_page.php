<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/common/includes/graph_page.php') !== false) {
    http_response_code(404);
    exit;
}

function dalo_render_overall_graph_page(string $category, bool $isUserPortal = false): void {
    global $configValues, $langCode, $operator, $login_user, $log, $logQuery;
    include 'library/checklogin.php';
    include_once __DIR__ . '/config_read.php';
    if ($isUserPortal) {
        $login_user = $_SESSION['login_user'];
    } else {
        $operator = $_SESSION['operator_user'];
        include 'library/check_operator_perm.php';
        require_once dirname(__DIR__, 2) . '/operators/library/widget_reads_pdo.php';
        dalo_widget_inputs();
    }
    include_once 'lang/main.php';
    include_once __DIR__ . '/layout.php';

    $isTraffic = ($category === 'download' || $category === 'upload');
    $goto_stats = isset($_GET['goto_stats']);
    $type = (isset($_GET['type']) && is_string($_GET['type']) && in_array(strtolower($_GET['type']), ['daily', 'monthly', 'yearly'], true))
          ? strtolower($_GET['type']) : 'daily';
    $size = (isset($_GET['size']) && is_string($_GET['size']) && in_array(strtolower($_GET['size']), ['gigabytes', 'megabytes'], true))
          ? strtolower($_GET['size']) : 'megabytes';

    $username = $isUserPortal ? (string)$login_user : (isset($_GET['username']) && is_string($_GET['username']) ? $_GET['username'] : '');
    $username_enc = $username !== '' ? htmlspecialchars($username, ENT_QUOTES, 'UTF-8') : '';

    if (!$isUserPortal) {
        $prefix = $category === 'login' ? 'overall_logins' : 'overall_' . $category;
        $GLOBALS[$prefix . '_username'] = $username_enc;
        $GLOBALS[$prefix . '_type'] = $type;
        if ($isTraffic) { $GLOBALS[$prefix . '_size'] = $size; }
    }

    $log = 'visited page: ';
    if ($username !== '') {
        $logQuery = "performed query for user [$username] of type [$type] on page: ";
    }

    $langSlug = $category === 'login' ? 'graphsoveralllogins' : 'graphsoverall' . $category;
    $title = t('Intro', $langSlug . '.php');
    $help = t('helpPage', $langSlug);

    print_html_prologue($title, $langCode, [], ['static/js/chart.umd.min.js', 'static/js/daloradius-charts.js']);
    print_title_and_help($title, $help);

    $inline_extra_js = '';
    if ($username !== '') {
        $navkeys = [['Graphs', t('menu', 'Graphs')], ['Statistics', t('all', 'Statistics')]];
        print_tab_header($navkeys);
        open_tab_wrapper();

        open_tab($navkeys, 0, true);
        $q = 'category=' . $category . '&type=' . $type . ($isTraffic ? '&size=' . $size : '')
           . ($isUserPortal ? '' : '&user=' . htmlspecialchars(urlencode($username), ENT_QUOTES, 'UTF-8'));
        $alt = $category === 'download'
            ? "traffic downloaded by user {$username_enc}"
            : ($category === 'upload' ? "traffic uploaded by user {$username_enc}" : "logins/hits by user {$username_enc}");
        printf('<div class="my-3 text-center" style="height:384px"><canvas data-chart-source="library/graphs/overall_users_data.php?%s" aria-label="%s" role="img"></canvas></div>', $q, $alt);
        close_tab($navkeys, 0);

        open_tab($navkeys, 1);
        echo '<div class="my-3 text-center">';
        require_once __DIR__ . '/overall_users_table.php';
        dalo_render_overall_users_table($category, $isUserPortal);
        echo '</div>';
        close_tab($navkeys, 1);

        close_tab_wrapper();
        if ($goto_stats) {
            $button_id = strtolower($navkeys[1][0]) . '-button';
            $inline_extra_js = "window.addEventListener('load', function() { document.getElementById('{$button_id}').click(); });";
        }
    } else {
        $failureMsg = 'You must provide a valid username';
        include __DIR__ . '/action_messages.php';
    }
    include 'include/config/logging.php';
    print_footer_and_html_epilogue($inline_extra_js);
}

function dalo_render_operator_graph_page(string $mode): void {
    global $configValues, $langCode, $operator, $log, $logQuery;
    include 'library/checklogin.php';
    $operator = $_SESSION['operator_user'];
    include_once __DIR__ . '/config_read.php';
    include 'library/check_operator_perm.php';
    if ($mode === 'alltime_logins') {
        require_once dirname(__DIR__, 2) . '/operators/library/widget_reads_pdo.php';
        dalo_widget_inputs();
    }
    include_once 'lang/main.php';
    if ($mode === 'logged_users') { include_once __DIR__ . '/validation.php'; }
    include_once __DIR__ . '/layout.php';

    $type = (isset($_GET['type']) && is_string($_GET['type']) && in_array(strtolower($_GET['type']), ['daily', 'monthly', 'yearly'], true))
          ? strtolower($_GET['type']) : 'daily';
    $size = (isset($_GET['size']) && is_string($_GET['size']) && in_array(strtolower($_GET['size']), ['gigabytes', 'megabytes'], true))
          ? strtolower($_GET['size']) : 'megabytes';
    $log = 'visited page: '; $inline_extra_js = '';
    $imgFmt = '<div class="my-3 text-center" style="height:384px"><canvas data-chart-source="%s" aria-label="%s" role="img"></canvas></div>';

    if ($mode === 'alltime_logins') {
        $GLOBALS['alltime_login_type'] = $type;
        $logQuery = "performed query of type [$type] on page: ";
        $langSlug = 'graphsalltimelogins';
        $navkeys = [['Graphs', t('menu', 'Graphs')], ['Statistics', t('all', 'Statistics')]];
    } elseif ($mode === 'traffic_compare') {
        $GLOBALS['traffic_compare_type'] = $type;
        $GLOBALS['traffic_compare_size'] = $size;
        $logQuery = "performed query of type [$type] and size [$size] on page: ";
        $langSlug = 'graphsalltimetrafficcompare';
        $navkeys = [['Download', 'Download Chart'], ['Upload', 'Upload Chart']];
    } else {
        $dt = (isset($_GET['logged_users_on_date']) && is_string($_GET['logged_users_on_date'])
               && preg_match(DATE_REGEX, $_GET['logged_users_on_date'], $m) === 1 && checkdate((int)$m[2], (int)$m[3], (int)$m[1]))
            ? $_GET['logged_users_on_date'] : date('Y-m-d');
        $GLOBALS['logged_users_on_date'] = $dt;
        preg_match(DATE_REGEX, $dt, $match);
        [$year, $month, $day] = [intval($match[1]), intval($match[2]), intval($match[3])];
        $logQuery = "performed query on the following interval  [$day - $month - $year] on page: ";
        $langSlug = 'graphsloggedusers';
        $navkeys = [['Daily', 'Daily Chart'], ['Monthly', 'Monthly Chart']];
    }

    $title = t('Intro', $langSlug . '.php');
    print_html_prologue($title, $langCode, [], ['static/js/chart.umd.min.js', 'static/js/daloradius-charts.js']);
    print_title_and_help($title, t('helpPage', $langSlug));
    print_tab_header($navkeys);
    open_tab_wrapper();
    open_tab($navkeys, 0, true);
    if ($mode === 'alltime_logins') {
        printf($imgFmt, sprintf('library/graphs/alltime_users_data.php?category=login&type=%s', $type), sprintf('%s all-time login/hit statistics', ucfirst($type)));
        close_tab($navkeys, 0);
        open_tab($navkeys, 1);
        echo '<div class="my-3 text-center">'; include 'library/tables/alltime_users_login.php'; echo '</div>';
        close_tab($navkeys, 1);
        if (isset($_GET['goto_stats'])) {
            $btn = strtolower($navkeys[1][0]) . '-button';
            $inline_extra_js = "window.addEventListener('load', function() { document.getElementById('{$btn}').click(); });";
        }
    } elseif ($mode === 'traffic_compare') {
        printf($imgFmt, sprintf('library/graphs/alltime_users_data.php?category=download&type=%s&size=%s', $type, $size), sprintf('%s all-time download traffic (in %s) statistics', ucfirst($type), $size));
        close_tab($navkeys, 0);
        open_tab($navkeys, 1);
        printf($imgFmt, sprintf('library/graphs/alltime_users_data.php?category=upload&type=%s&size=%s', $type, $size), sprintf('%s all-time upload traffic (in %s) statistics', ucfirst($type), $size));
        close_tab($navkeys, 1);
    } else {
        printf($imgFmt, sprintf('library/graphs/logged_users.php?day=%02d&month=%02d&year=%04d', $day, $month, $year), sprintf('user accounted per-hour on the %04d-%02d-%02d', $year, $month, $day));
        close_tab($navkeys, 0);
        open_tab($navkeys, 1);
        printf($imgFmt, sprintf('library/graphs/logged_users.php?month=%02d&year=%04d', $month, $year), sprintf('min/max user accounted per-day in the month %02d-%04d', $month, $year));
        close_tab($navkeys, 1);
    }
    close_tab_wrapper();
    include 'include/config/logging.php';
    print_footer_and_html_epilogue($inline_extra_js);
}
