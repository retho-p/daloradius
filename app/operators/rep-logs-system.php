<?php
require_once __DIR__ . '/library/page_engine.php';
dalo_render_log_page('replogssystem.php', 'replogssystem', 'syslog file', 'CONFIG_SYSLOG_FILE', ['/var/log/syslog', '/var/log/messages']);
