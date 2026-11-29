<?php
require_once __DIR__ . '/library/page_engine.php';
dalo_render_log_page('replogsdaloradius.php', 'replogsdaloradius', 'daloRADIUS log file', 'CONFIG_LOG_FILE', [], ['allowed_filters' => ['QUERY', 'NOTICE', 'INSERT', 'SELECT'], 'upper' => true, 'require_config' => true]);
