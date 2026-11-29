<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/common/includes/landing_page.php') !== false) {
    http_response_code(404);
    exit;
}

function dalo_render_landing(string $introKey, string $helpKey = '', array $opts = []): void {
    global $configValues, $langCode, $operator, $login_user, $log;
    include 'library/checklogin.php';
    if (isset($_SESSION['operator_user'])) { $operator = $_SESSION['operator_user']; }
    if (isset($_SESSION['login_user'])) { $login_user = $_SESSION['login_user']; }
    include_once __DIR__ . '/config_read.php';
    include_once 'lang/main.php';
    include_once __DIR__ . '/layout.php';

    $log = 'visited page: ';
    $title = $opts['raw_title'] ?? t('Intro', $introKey);
    $help = $helpKey !== '' ? t('helpPage', $helpKey) : '';
    $extraJs = !empty($opts['chart']) ? ['static/js/chart.umd.min.js', 'static/js/daloradius-charts.js'] : [];

    print_html_prologue($title, $langCode, [], $extraJs);
    print_title_and_help($title, $help);

    if (!empty($opts['chart'])) {
        printf('<div class="my-3 text-center" style="height:384px"><canvas data-chart-source="%s" aria-label="%s" role="img"></canvas></div>',
            htmlspecialchars($opts['chart']['src'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($opts['chart']['alt'], ENT_QUOTES, 'UTF-8'));
    }
    if (!empty($opts['body']) && is_callable($opts['body'])) {
        ($opts['body'])();
    }
    include 'include/config/logging.php';
    print_footer_and_html_epilogue();
}
