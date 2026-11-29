<?php
/* User group association editor snippet (used on mng-edit.php). */
if (strpos($_SERVER['PHP_SELF'] ?? '', '/include/management/groups.php') !== false) { header('Location: ../../index.php'); exit; }
if (!($dbSocket instanceof PDO)) { throw new InvalidArgumentException('PDO connection required'); }
require_once __DIR__ . '/read_helpers_pdo.php';
include_once __DIR__ . '/populate_selectbox.php';

$groupTerminology = $groupTerminology ?? 'Group';
$groupTerminologyPriority = $groupTerminologyPriority ?? 'GroupPriority';
$groupLabel = t('all', $groupTerminology);
$prorityLabel = t('all', $groupTerminologyPriority);

$_groups = [];
$st = $dbSocket->prepare('SELECT groupname,priority FROM ' . dalo_read_table($dbSocket, $configValues, 'CONFIG_DB_TBL_RADUSERGROUP') . ' WHERE username=? ORDER BY priority ASC');
$st->execute([$username]);
foreach ($st->fetchAll(PDO::FETCH_NUM) as $r) { if (!array_key_exists($r[0], $_groups)) { $_groups[$r[0]] = (int)$r[1]; } }

echo '<div class="container">';
open_fieldset(['title' => 'Associate with new groups']);
$options = get_groups(); array_unshift($options, '');
print_form_component(['type' => 'select', 'name' => 'groups', 'id' => 'groups', 'caption' => $groupLabel, 'options' => $options, 'tooltipText' => t('Tooltip', 'groupTooltip')]);
echo '<button class="btn btn-success" type="button" id="group-%d-add" onclick="add_group()">Add</button>';
close_fieldset();

open_fieldset(['title' => 'Already associated groups', 'hidden' => count($_groups) === 0, 'id' => 'associated_groups_fieldset']);
echo '<div id="groupsDiv">';
$counter = 0;
foreach ($_groups as $g => $p) {
    $dis = is_disabled_users_group($g);
    $p = normalize_user_group_priority($g, $p);
    printf('<div class="d-flex flex-row justify-content-center align-items-center gap-2 my-1" id="group-%d">'
        . '<div class="align-self-end"><a id="group-%d-delete" onclick="del_group(\'group-%d\')" class="mx-1" href="#" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Remove"><i class="bi bi-x-circle-fill text-danger"></i></a></div>'
        . '<div><label for="group-%d-name">%s</label><input class="form-control" type="text" value="%s" name="groups[%d][0]" id="group-%d-name"></div>'
        . '<div><label for="group-%d-priority">%s</label><input class="form-control%s" type="number" min="%d" value="%d" name="groups[%d][1]" id="group-%d-priority"%s></div></div>',
        $counter, $counter, $counter, $counter, $groupLabel, htmlspecialchars((string)$g, ENT_QUOTES, 'UTF-8'), $counter, $counter,
        $counter, $prorityLabel, $dis ? ' bg-body-secondary text-muted' : '', $dis ? DALO_DISABLED_USERS_GROUP_PRIORITY : 0, $p, $counter, $counter,
        $dis ? ' readonly title="Reserved disabled-users group; priority is locked to -1 so it is evaluated before normal groups."' : '');
    $counter++;
}
echo '</div>';
close_fieldset();
printf('<small class="mt-4 d-block">You can also manage all user-group mappings for this user <a href="mng-rad-usergroup-list-user.php?username=%s">here</a>.</small></div>', urlencode($username));

$selJs = json_encode(array_map('strval', array_keys($_groups)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$dgJs = json_encode(DALO_DISABLED_USERS_GROUP);
$dpJs = json_encode((string)DALO_DISABLED_USERS_GROUP_PRIORITY);
echo "<script>var selected_groups={$selJs},nextGroupId={$counter},disabledUsersGroupName={$dgJs},disabledUsersGroupPriority={$dpJs};"
   . "function add_group(){var s=document.getElementById('groups'),g=s.options[s.selectedIndex].text;if(g===''||selected_groups.includes(g))return;"
   . "var n=nextGroupId++,dis=(g===disabledUsersGroupName),pv=dis?disabledUsersGroupPriority:'0',lk=dis?' readonly title=\"Reserved disabled-users group; priority is locked to -1 so it is evaluated before normal groups.\"':'',pc=dis?' bg-body-secondary text-muted':'';"
   . "var d=document.createElement('div');d.id='group-'+n;d.className='d-flex flex-row justify-content-center align-items-center gap-2 my-1';"
   . "d.innerHTML='<div class=\"align-self-end\"><a id=\"group-'+n+'-delete\" onclick=\"del_group(\\'group-'+n+'\\')\" class=\"mx-1\" href=\"#\" data-bs-toggle=\"tooltip\" data-bs-placement=\"top\" data-bs-title=\"Remove\"><i class=\"bi bi-x-circle-fill text-danger\"></i></a></div>"
   . "<div><label for=\"group-'+n+'-name\">{$groupLabel}</label><input class=\"form-control\" type=\"text\" value=\"\" name=\"groups['+n+'][0]\" id=\"group-'+n+'-name\"></div>"
   . "<div><label for=\"group-'+n+'-priority\">{$prorityLabel}</label><input class=\"form-control'+pc+'\" type=\"number\" min=\"'+pv+'\" value=\"'+pv+'\" name=\"groups['+n+'][1]\" id=\"group-'+n+'-priority\"'+lk+'></div>';"
   . "d.querySelector('input[type=\"text\"]').value=g;document.getElementById('groupsDiv').appendChild(d);selected_groups.push(g);document.getElementById('associated_groups_fieldset').style.display='block';}"
   . "function del_group(id){var gn=document.getElementById(id+'-name').value,i=selected_groups.indexOf(gn);if(i>-1)selected_groups.splice(i,1);"
   . "var d=document.getElementById(id);document.getElementById('groupsDiv').removeChild(d);if(selected_groups.length==0)document.getElementById('associated_groups_fieldset').style.display='none';}</script>";
