<?php
require_once __DIR__ . '/library/page_engine.php';
require_once __DIR__ . '/library/profile_delete.php';

$pdoProf = null;
$profTables = [];
$reqProfile = is_string($_GET['profile_name'] ?? null) ? trim($_GET['profile_name']) : '';
$reqAttrToken = '';

dalo_render_delete_page([
    'intro' => 'mngradprofilesdel.php', 'help' => 'mngradprofilesdel',
    'param' => 'profile_names', 'fieldset_title' => ['title', 'ProfileInfo'], 'allow_empty_options' => true,
    'delete' => function ($raw, $post) {
        global $configValues;
        $pdo = dalo_pdo_connect($configValues);
        if (array_key_exists('profile_names', $post) && array_key_exists('profile__id__table', $post)) {
            throw new InvalidArgumentException('Ambiguous profile selection');
        }
        if (array_key_exists('profile_names', $post)) {
            $names = dalo_profile_delete_names($post['profile_names']);
            $choice = $post['profile_delete_assoc'] ?? '';
            if (!is_string($choice) || !in_array($choice, ['', 'no', 'yes'], true)) { throw new InvalidArgumentException('Invalid mode'); }
            $mapsOnly = $choice === 'yes';
            $cnt = dalo_profile_delete_groups($pdo, $configValues, $names, $mapsOnly);
            $msg = $mapsOnly ? sprintf('Removed all user mappings for %d profile(s)', $cnt)
                             : sprintf('Completely removed attributes and user mappings for %d profile(s)', $cnt);
            return ['success' => $msg, 'log' => "$msg on page: "];
        }
        if (array_key_exists('profile__id__table', $post)) {
            $cnt = dalo_profile_delete_attributes($pdo, $configValues, dalo_profile_delete_items($post['profile__id__table'], $configValues));
            $msg = sprintf('%d profile(s) have been deleted/modified', $cnt);
            return ['success' => $msg, 'log' => "$msg on page: "];
        }
        throw new InvalidArgumentException('No profile selected');
    },
    'deleteError' => 'Invalid or stale profile selection; no changes were saved',
    'options' => function () use (&$pdoProf, &$profTables, &$reqProfile, &$reqAttrToken) {
        global $configValues;
        $pdoProf = dalo_pdo_connect($configValues);
        $profTables = dalo_profile_delete_tables($configValues);
        $valid = dalo_profile_delete_list($pdoProf, $profTables);
        if (!in_array($reqProfile, $valid, true)) { $reqProfile = ''; }
        $id = $_GET['id'] ?? null; $tbl = $_GET['tablename'] ?? null;
        if ($reqProfile !== '' && is_string($id) && ctype_digit($id) && (int)$id > 0 && is_string($tbl) &&
            in_array($tbl, [$configValues['CONFIG_DB_TBL_RADGROUPCHECK'], $configValues['CONFIG_DB_TBL_RADGROUPREPLY']], true)) {
            $reqAttrToken = sprintf('%s__%d__%s', $reqProfile, (int)$id, $tbl);
        }
        return $valid;
    },
    'fields' => function ($validProfiles) use (&$pdoProf, &$profTables, &$reqProfile, &$reqAttrToken) {
        global $configValues;
        if ($reqAttrToken !== '' || $reqProfile === '') {
            $opts = [];
            foreach (['CONFIG_DB_TBL_RADGROUPCHECK', 'CONFIG_DB_TBL_RADGROUPREPLY'] as $k) {
                foreach ($pdoProf->query("SELECT id,groupname,attribute FROM {$profTables[$k]} ORDER BY id")->fetchAll(PDO::FETCH_NUM) as [$id, $p, $a]) {
                    $tv = $configValues[$k];
                    $opts[sprintf('%s__%s__%s', $p, $id, $tv)] = sprintf('%s, %s (%s)', $p, $a, $tv);
                }
            }
            return [['name' => 'profile__id__table[]', 'id' => 'profile__id__table', 'type' => 'select', 'caption' => 'Profile, attribute (attribute type)', 'options' => $opts, 'multiple' => true, 'size' => 5, 'selected_value' => $reqAttrToken]];
        }
        return [
            ['name' => 'profile_names[]', 'id' => 'profile_names', 'type' => 'select', 'caption' => 'Profile Name', 'options' => $validProfiles, 'selected_value' => $reqProfile, 'multiple' => true, 'size' => 5],
            ['name' => 'profile_delete_assoc', 'type' => 'select', 'caption' => 'Only remove user mappings for this profile(s)', 'options' => ['', 'yes', 'no']],
        ];
    },
]);
