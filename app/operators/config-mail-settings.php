<?php
require_once __DIR__ . '/library/page_engine.php';

$charsets = ['utf-8', 'iso-8859-1', 'us-ascii', 'utf-16', 'windows-1251', 'iso-8859-15', 'iso-2022-jp', 'shift-jis', 'koi8-r', 'windows-1252', 'iso-8859-5'];
$inv = [];

dalo_render_config_page([
    'intro' => 'configmail.php', 'help' => 'configmail',
    'apply' => function ($post, &$cfg) use ($charsets, &$inv) {
        global $failureMsg, $logAction;
        $en = strtolower(trim((string)($post['CONFIG_MAIL_ENABLED'] ?? '')));
        $cfg['CONFIG_MAIL_ENABLED'] = in_array($en, ['yes', 'no'], true) ? $en : 'no';
        $sec = strtolower(trim((string)($post['CONFIG_MAIL_SMTP_SECURITY'] ?? '')));
        $cfg['CONFIG_MAIL_SMTP_SECURITY'] = in_array($sec, ['ssl', 'tls', 'none'], true) ? $sec : 'none';
        $from = trim((string)($post['CONFIG_MAIL_SMTPFROM'] ?? ''));
        if ($from !== '' && filter_var($from, FILTER_VALIDATE_EMAIL)) { $cfg['CONFIG_MAIL_SMTPFROM'] = $from; } else { $inv['CONFIG_MAIL_SMTPFROM'] = t('all', 'SMTPServerFromEmail'); $cfg['CONFIG_MAIL_ENABLED'] = 'no'; }
        $sn = trim((string)($post['CONFIG_MAIL_SMTP_SENDER_NAME'] ?? ''));
        $cfg['CONFIG_MAIL_SMTP_SENDER_NAME'] = ($sn !== '' && preg_match(SENDER_NAME_REGEX, $sn)) ? $sn : '';
        $sp = trim((string)($post['CONFIG_MAIL_SMTP_SUBJECT_PREFIX'] ?? ''));
        $cfg['CONFIG_MAIL_SMTP_SUBJECT_PREFIX'] = ($sp !== '' && preg_match(SUBJECT_PREFIX_REGEX, $sp)) ? $sp : '';
        $port = trim((string)($post['CONFIG_MAIL_SMTPPORT'] ?? ''));
        if ($port !== '' && intval($port) >= 0 && intval($port) <= 65535) { $cfg['CONFIG_MAIL_SMTPPORT'] = intval($port); } else { $inv['CONFIG_MAIL_SMTPPORT'] = t('all', 'SMTPServerPort'); $cfg['CONFIG_MAIL_ENABLED'] = 'no'; }
        $addr = trim((string)($post['CONFIG_MAIL_SMTPADDR'] ?? ''));
        if ($addr !== '' && (preg_match(HOSTNAME_REGEX, $addr) || preg_match(IP_REGEX, $addr))) { $cfg['CONFIG_MAIL_SMTPADDR'] = $addr; } else { $inv['CONFIG_MAIL_SMTPADDR'] = t('all', 'SMTPServerAddress'); $cfg['CONFIG_MAIL_ENABLED'] = 'no'; }
        $cfg['CONFIG_MAIL_SMTP_USERNAME'] = trim((string)($post['CONFIG_MAIL_SMTP_USERNAME'] ?? ''));
        $cfg['CONFIG_MAIL_SMTP_PASSWORD'] = trim((string)($post['CONFIG_MAIL_SMTP_PASSWORD'] ?? ''));
        $cs = strtolower(trim((string)($post['CONFIG_MAIL_CHARSET'] ?? '')));
        $cfg['CONFIG_MAIL_CHARSET'] = in_array($cs, $charsets, true) ? $cs : 'utf-8';
        if ($inv) { $failureMsg = 'Invalid input: [' . implode(', ', $inv) . ']'; $logAction .= "$failureMsg on page: "; return false; }
        return true;
    },
    'form' => fn($cfg) => ['tabs' => [
        ['key' => 'smtp-server-settings', 'label' => 'SMTP Server Settings', 'fieldsets' => [['title' => t('title', 'Settings'), 'fields' => [
            ['type' => 'select', 'options' => ['yes', 'no'], 'caption' => 'Enabled', 'name' => 'CONFIG_MAIL_ENABLED', 'selected_value' => isset($inv['CONFIG_MAIL_ENABLED']) ? 'no' : $cfg['CONFIG_MAIL_ENABLED'], 'tooltipText' => 'Whether email should be sent or not'],
            ['type' => 'text', 'caption' => t('all', 'SMTPServerAddress'), 'name' => 'CONFIG_MAIL_SMTPADDR', 'value' => isset($inv['CONFIG_MAIL_SMTPADDR']) ? '' : $cfg['CONFIG_MAIL_SMTPADDR'], 'tooltipText' => 'The address of your SMTP server'],
            ['type' => 'number', 'caption' => t('all', 'SMTPServerPort'), 'name' => 'CONFIG_MAIL_SMTPPORT', 'value' => isset($inv['CONFIG_MAIL_SMTPPORT']) ? '' : $cfg['CONFIG_MAIL_SMTPPORT'], 'min' => 0, 'max' => 65535, 'tooltipText' => 'The port number used by the SMTP server'],
            ['type' => 'select', 'options' => ['ssl', 'tls', 'none'], 'caption' => 'SMTP Security', 'name' => 'CONFIG_MAIL_SMTP_SECURITY', 'selected_value' => $cfg['CONFIG_MAIL_SMTP_SECURITY'], 'tooltipText' => 'Select the security protocol for the SMTP connection'],
            ['type' => 'text', 'caption' => 'SMTP Username', 'name' => 'CONFIG_MAIL_SMTP_USERNAME', 'value' => $cfg['CONFIG_MAIL_SMTP_USERNAME'], 'tooltipText' => 'The username for SMTP authentication. Leave blank to skip authentication.'],
            ['type' => 'password', 'caption' => 'SMTP Password', 'name' => 'CONFIG_MAIL_SMTP_PASSWORD', 'value' => $cfg['CONFIG_MAIL_SMTP_PASSWORD'], 'tooltipText' => 'The password for SMTP authentication. Leave blank to skip authentication.'],
        ]]]],
        ['key' => 'mail-settings', 'label' => t('button', 'MailSettings'), 'fieldsets' => [['title' => 'Other settings', 'fields' => [
            ['type' => 'email', 'caption' => t('all', 'SMTPServerFromEmail'), 'name' => 'CONFIG_MAIL_SMTPFROM', 'value' => isset($inv['CONFIG_MAIL_SMTPFROM']) ? '' : $cfg['CONFIG_MAIL_SMTPFROM'], 'tooltipText' => 'The email address that will be used as the sender of the emails'],
            ['type' => 'text', 'caption' => "Sender's name", 'name' => 'CONFIG_MAIL_SMTP_SENDER_NAME', 'value' => $cfg['CONFIG_MAIL_SMTP_SENDER_NAME'], 'pattern' => trim(SENDER_NAME_REGEX, '/'), 'title' => 'allowed letters, numbers, and spaces', 'tooltipText' => "The name associated with the sender's email address"],
            ['type' => 'text', 'caption' => 'Subject prefix', 'name' => 'CONFIG_MAIL_SMTP_SUBJECT_PREFIX', 'value' => $cfg['CONFIG_MAIL_SMTP_SUBJECT_PREFIX'], 'pattern' => trim(SUBJECT_PREFIX_REGEX, '/'), 'title' => 'allowed letters, numbers, spaces, and square brackets', 'tooltipText' => 'A prefix for the email subjects'],
            ['type' => 'select', 'options' => $charsets, 'caption' => 'Email Character Encoding', 'name' => 'CONFIG_MAIL_CHARSET', 'selected_value' => $cfg['CONFIG_MAIL_CHARSET'], 'tooltipText' => 'Character encoding for outgoing emails'],
        ]]]],
    ]],
]);
