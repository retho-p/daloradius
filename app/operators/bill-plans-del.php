<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/plan_delete.php';
require_once __DIR__ . '/library/catalog_reads_pdo.php';

dalo_render_delete_page([
    'intro' => 'billplansdel.php', 'help' => 'billplansdel',
    'param' => 'planName', 'caption' => ['all', 'PlanName'], 'fieldset_title' => ['title', 'PlanRemoval'],
    'delete' => function ($raw) {
        global $configValues;
        $names = dalo_plan_names_from_post($raw ?? []);
        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
        [$plans, $maps] = dalo_delete_billing_plans($pdo, $configValues, $names);
        $msg = sprintf('Deleted %d plan(s) and %d profile association(s)', $plans, $maps);
        return ['success' => $msg, 'log' => "$msg on page: "];
    },
    'errorMap' => fn($e) => $e instanceof InvalidArgumentException ? 'Empty or invalid plan name(s)' : ($e instanceof DomainException ? 'Selected plan no longer exists' : 'Failed to delete plan(s) and profile associations'),
    'options' => function () {
        global $configValues;
        return dalo_catalog_read_options(dalo_catalog_read_open($configValues), $configValues, 'CONFIG_DB_TBL_DALOBILLINGPLANS', 'planName', true);
    },
]);
