<?php
/* Operator identity & contact information fieldset snippet. */
if (strpos($_SERVER['PHP_SELF'] ?? '', '/include/management/operatorinfo.php') !== false) { header('Location: ../../index.php'); exit; }
include_once __DIR__ . '/operator_identity.php';

$operator_auth_source = operator_normalize_auth_source($operator_auth_source ?? 'local') ?? 'local';
$operator_external_id = operator_normalize_external_id($operator_external_id ?? null);

$input_descriptors1 = [
    ['name' => 'auth_source', 'caption' => 'Authentication Source', 'type' => 'select', 'options' => operator_auth_source_options(), 'selected_value' => $operator_auth_source, 'onchange' => 'operatorAuthSourceChanged(this)'],
    ['name' => 'external_id', 'caption' => 'External ID (optional)', 'type' => 'text', 'value' => $operator_external_id],
];
if (isset($current_auth_source)) {
    $input_descriptors1[] = ['name' => 'confirm_auth_source_change', 'caption' => 'Confirm authentication source conversion', 'type' => 'checkbox', 'value' => '1'];
}
foreach (['firstname' => 'Firstname', 'lastname' => 'Lastname', 'title' => 'Title', 'department' => 'Department', 'company' => 'Company',
          'phone1' => 'Phone1', 'phone2' => 'Phone2', 'email1' => 'Email1', 'email2' => 'Email2', 'messenger1' => 'Messenger1', 'messenger2' => 'Messenger2'] as $_k => $_lbl) {
    $input_descriptors1[] = ['name' => $_k, 'caption' => 'Operator ' . $_lbl, 'type' => 'text', 'value' => ${'operator_' . $_k} ?? ''];
}
$input_descriptors1[] = ['name' => 'notes', 'caption' => 'Operator Notes', 'type' => 'textarea', 'content' => $operator_notes ?? ($notes ?? '')];
$input_descriptors1[] = ['name' => 'operator_lastlogin', 'caption' => 'Operator Last Login', 'disabled' => true, 'type' => 'text', 'value' => $operator_lastlogin ?? ''];
foreach ([['creationdate', 'CreationDate'], ['creationby', 'CreationBy'], ['updatedate', 'UpdateDate'], ['updateby', 'UpdateBy']] as $_a) {
    $input_descriptors1[] = ['name' => $_a[0], 'caption' => t('all', $_a[1]), 'disabled' => true, 'type' => 'text', 'value' => ${'operator_' . $_a[0]} ?? ''];
}
echo '<fieldset><h302>Operator Details</h302><ul>';
foreach ($input_descriptors1 as $_d) { print_form_component($_d); }
echo '</ul></fieldset>';
unset($_k, $_lbl, $_a, $_d);
