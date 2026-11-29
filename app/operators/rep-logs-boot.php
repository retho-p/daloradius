<?php
require_once __DIR__ . '/library/page_engine.php';
dalo_render_log_page('replogsboot.php', 'replogsboot', 'dmesg (boot) log file', 'CONFIG_BOOTLOG_FILE', ['/var/log/boot', '/var/log/dmesg', '/usr/local/var/log/dmesg']);
