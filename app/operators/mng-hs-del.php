<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/hotspot_pages_pdo.php';

dalo_render_delete_page([
    'intro' => 'mnghsdel.php', 'help' => 'mnghsdel',
    'param' => 'name', 'caption' => ['all', 'HotSpotName'], 'fieldset_title' => ['title', 'HotspotRemoval'],
    'preselect' => fn($raw) => dalo_hotspot_selection($raw),
    'delete' => function ($raw) {
        global $configValues;
        $vals = dalo_hotspot_selection($raw);
        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
        $del = array_map('dalo_esc', dalo_hotspot_delete($pdo, $configValues, $vals));
        return ['selected' => $vals, 'success' => 'Deleted hotspot(s): <strong>' . implode(', ', $del) . '</strong>', 'log' => 'Successfully deleted hotspots on page: '];
    },
    'deleteError' => 'Unable to delete hotspot selection',
    'options' => function () {
        global $configValues;
        return dalo_hotspot_options(dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default'), $configValues);
    },
]);
