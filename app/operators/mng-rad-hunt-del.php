<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/huntgroup_pages_pdo.php';

dalo_render_delete_page([
    'intro' => 'mngradhuntdel.php', 'help' => 'mngradhuntdel',
    'param' => 'item', 'assoc_options' => true, 'fieldset_title' => ['title', 'HGInfo'],
    'caption' => fn() => sprintf('%s:%s (%s)', t('all', 'HgIPHost'), t('all', 'HgPortId'), t('all', 'HgGroupName')),
    'preselect' => fn($raw) => array_map(fn($id) => 'huntgroup-' . $id, dalo_hunt_selection($raw)),
    'delete' => function ($raw) {
        global $configValues;
        $ids = dalo_hunt_selection($raw);
        $pdo = dalo_pdo_connect($configValues, $_SESSION['location_name'] ?? 'default');
        $del = dalo_hunt_delete($pdo, $configValues, $ids);
        return ['selected' => array_map(fn($id) => 'huntgroup-' . $id, $ids), 'success' => sprintf('Deleted %d huntgroup(s)', $del), 'log' => 'Deleted Huntgroup selection on page: '];
    },
    'deleteError' => 'Unable to delete Huntgroup selection',
    'options' => fn() => dalo_hunt_options(dalo_pdo_connect($GLOBALS['configValues'], $_SESSION['location_name'] ?? 'default'), $GLOBALS['configValues']),
]);
