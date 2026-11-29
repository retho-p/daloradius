<?php
require_once __DIR__ . '/library/page_engine.php';
dalo_render_log_page('replogsradius.php', 'replogsradius', 'freeRADIUS log file', 'CONFIG_RADIUSLOG_FILE', ['/var/log/freeradius/radius.log', '/usr/local/var/log/radius/radius.log', '/var/log/radius/radius.log'], ['allowed_filters' => ['Auth', 'Info', 'Error']]);
