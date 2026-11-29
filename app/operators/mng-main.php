<?php
require_once dirname(__DIR__) . '/common/includes/landing_page.php';
dalo_render_landing('mngmain.php', '', ['chart' => ['src' => 'library/graphs/total_users.php', 'alt' => 'Total Users']]);
