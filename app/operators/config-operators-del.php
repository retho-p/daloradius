<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/operator_delete.php';

dalo_render_delete_page([
    'intro' => 'configoperatorsdel.php', 'help' => 'configoperatorsdel',
    'param' => 'operator_username', 'fieldset_title' => 'Operator Account Removal',
    'delete' => function ($raw) {
        global $configValues;
        $sel = dalo_operator_delete_selection($raw);
        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
        $deleted = array_map('dalo_esc', dalo_operator_delete($pdo, $configValues, $sel));
        return ['success' => 'Deleted operator(s): <strong>' . implode(', ', $deleted) . '</strong>', 'log' => 'Successfully deleted operator account(s) on page: '];
    },
    'errorMap' => fn($e) => ($e instanceof InvalidArgumentException || $e instanceof DomainException) ? $e->getMessage() : 'Failed to delete operator(s); no changes saved',
    'options' => function () {
        global $configValues;
        return dalo_operator_delete_options(dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default'), $configValues);
    },
    'fields' => fn($opts) => [array_merge(
        ['name' => 'operator_username[]', 'id' => 'operator_username', 'type' => 'text', 'caption' => 'Operator Username'],
        count($opts) > 0 ? ['datalist' => $opts] : ['disabled' => true]
    )],
]);
