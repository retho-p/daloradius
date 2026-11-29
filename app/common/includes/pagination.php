<?php
if (strpos($_SERVER['PHP_SELF'] ?? '', '/common/includes/pagination.php') !== false) {
    http_response_code(404);
    exit;
}

$rowsPerPage = $configValues['CONFIG_IFACE_TABLES_LISTING'];
if (isset($numrows)) {
    $maxPage = ceil($numrows / $rowsPerPage);
}
$reqPage = isset($_REQUEST['page']) ? intval($_REQUEST['page']) : 0;
$pageNum = ($reqPage > 0 && isset($maxPage) && $reqPage <= $maxPage) ? $reqPage : 1;
$offset = ($pageNum - 1) * $rowsPerPage;

if (!function_exists('printLinks')) {
    function printLinks($links, $drawNumberLinks) {
        if ($drawNumberLinks) {
            echo '<div class="d-flex flex-row justify-content-center">' . $links . '</div>';
        }
    }

    function dalo_page_href($page, $orderBy, $orderType, $r1 = '', $r2 = '', $r3 = '') {
        return htmlspecialchars(
            sprintf('?page=%s&orderBy=%s&orderType=%s%s%s%s', $page, $orderBy, $orderType, $r1, $r2, $r3),
            ENT_QUOTES, 'UTF-8', false
        );
    }

    function setupLinks_str($pageNum, $maxPage, $orderBy, $orderType, $r1 = '', $r2 = '', $r3 = '') {
        $dis = '<li class="page-item disabled"><span class="page-link">%s</span></li>';
        $lnk = '<li class="page-item"><a class="page-link" href="%s">%s</a></li>';
        $ic = [
            'prev'  => '<i class="bi bi-caret-left-fill"></i>',
            'first' => '<i class="bi bi-rewind-fill"></i>',
            'next'  => '<i class="bi bi-caret-right-fill"></i>',
            'last'  => '<i class="bi bi-skip-forward-fill"></i>',
        ];
        $prev  = $pageNum > 1 ? sprintf($lnk, dalo_page_href($pageNum - 1, $orderBy, $orderType, $r1, $r2, $r3), $ic['prev']) : sprintf($dis, $ic['prev']);
        $first = $pageNum > 1 ? sprintf($lnk, dalo_page_href(1, $orderBy, $orderType, $r1, $r2, $r3), $ic['first']) : sprintf($dis, $ic['first']);
        $next  = $pageNum < $maxPage ? sprintf($lnk, dalo_page_href($pageNum + 1, $orderBy, $orderType, $r1, $r2, $r3), $ic['next']) : sprintf($dis, $ic['next']);
        $last  = $pageNum < $maxPage ? sprintf($lnk, dalo_page_href($maxPage, $orderBy, $orderType, $r1, $r2, $r3), $ic['last']) : sprintf($dis, $ic['last']);
        $curr  = sprintf('<li class="page-item active" aria-current="page"><span class="page-link">%s</span></li>', $pageNum);
        return '<nav><ul class="pagination pagination-sm">' . $first . $prev . $curr . $next . $last . '</ul></nav>';
    }

    function setupLinks($pageNum, $maxPage, $orderBy, $orderType, $r1 = '', $r2 = '', $r3 = '') {
        echo setupLinks_str($pageNum, $maxPage, $orderBy, $orderType, $r1, $r2, $r3);
    }

    function get_link_href($partial_query_string, $pageNum = '', $orderBy = '', $orderType = 'asc') {
        $href = sprintf('?orderType=%s', $orderType);
        if (!empty($orderBy)) { $href .= sprintf('&orderBy=%s', $orderBy); }
        if (is_numeric($pageNum)) { $href .= sprintf('&page=%d', $pageNum); }
        if (!empty($partial_query_string)) { $href .= $partial_query_string; }
        return $href;
    }

    function print_link($aPageNum, $pageNum, $orderBy, $orderType, $r1 = '', $r2 = '', $r3 = '') {
        if ($aPageNum != $pageNum) {
            return sprintf('<li class="page-item"><a class="page-link" href="%s">%s</a></li>',
                dalo_page_href($aPageNum, $orderBy, $orderType, $r1, $r2, $r3), $aPageNum);
        }
        return sprintf('<li class="page-item active" aria-current="page"><span class="page-link">%s</span></li>', $aPageNum);
    }

    function print_page_numbering($params) {
        return setupNumbering(
            $params['num_rows'], $params['rows_per_page'], $params['page_num'],
            $params['order_by'], $params['order_type'], $params['partial_query_string'] ?? ''
        );
    }

    function setupNumbering_str($numrows, $rowsPerPage, $pageNum, $orderBy, $orderType, $r1 = '', $r2 = '', $r3 = '') {
        $hellip = '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
        $numofpages = ceil($numrows / $rowsPerPage);
        if (empty($pageNum)) { $pageNum = 1; }
        $result = '<nav><ul class="pagination pagination-sm m-0">';
        if ($numofpages <= 20) {
            for ($i = 1; $i <= $numofpages; $i++) {
                $result .= print_link($i, $pageNum, $orderBy, $orderType, $r1, $r2, $r3);
            }
            return $result . '</ul></nav>';
        }
        $result .= print_link(1, $pageNum, $orderBy, $orderType, $r1, $r2, $r3);
        if ($pageNum >= 1 && $pageNum <= 3) {
            for ($j = 2; $j <= 4; $j++) { $result .= print_link($j, $pageNum, $orderBy, $orderType, $r1, $r2, $r3); }
            $result .= $hellip;
        } elseif ($pageNum <= $numofpages && $pageNum >= ($numofpages - 2)) {
            $result .= $hellip;
            for ($j = $numofpages - 3; $j <= $numofpages - 1; $j++) { $result .= print_link($j, $pageNum, $orderBy, $orderType, $r1, $r2, $r3); }
        } else {
            $result .= $hellip;
            for ($j = $pageNum - 2; $j <= $pageNum + 2; $j++) { $result .= print_link($j, $pageNum, $orderBy, $orderType, $r1, $r2, $r3); }
            $result .= $hellip;
        }
        return $result . print_link($numofpages, $pageNum, $orderBy, $orderType, $r1, $r2, $r3) . '</ul></nav>';
    }

    function setupNumbering($numrows, $rowsPerPage, $pageNum, $orderBy, $orderType, $r1 = '', $r2 = '', $r3 = '') {
        echo setupNumbering_str($numrows, $rowsPerPage, $pageNum, $orderBy, $orderType, $r1, $r2, $r3);
    }
}
