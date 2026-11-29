<?php
/* User contact/business/portal information fieldset snippet. */
if (strpos($_SERVER['PHP_SELF'] ?? '', '/include/management/userinfo.php') !== false) { header('Location: ../../index.php'); exit; }

$_biz = [];
foreach ([['department', 'Department'], ['company', 'Company'], ['workphone', 'WorkPhone'], ['homephone', 'HomePhone'],
          ['mobilephone', 'MobilePhone'], ['address', 'Address'], ['city', 'City'], ['state', 'State'], ['country', 'Country'], ['zip', 'Zip']] as $_p) {
    $_biz[] = ['id' => $_p[0], 'name' => $_p[0], 'caption' => t('ContactInfo', $_p[1]), 'type' => 'text', 'value' => ${'ui_' . $_p[0]} ?? ''];
}
$_uiSections = [
    t('title', 'ContactInfo') => [
        ['id' => 'firstname', 'name' => 'firstname', 'caption' => t('ContactInfo', 'FirstName'), 'type' => 'text', 'value' => $ui_firstname ?? ''],
        ['id' => 'lastname', 'name' => 'lastname', 'caption' => t('ContactInfo', 'LastName'), 'type' => 'text', 'value' => $ui_lastname ?? ''],
        ['id' => 'email', 'name' => 'email', 'caption' => t('ContactInfo', 'Email'), 'type' => 'text', 'value' => $ui_email ?? ''],
        ['id' => 'copycontact', 'name' => 'copycontact', 'caption' => 'Copy contact information to billing', 'type' => 'checkbox', 'onclick' => 'copyUserBillInfo(this)'],
    ],
    t('title', 'BusinessInfo') => $_biz,
    'Other' => [
        ['id' => 'portalLoginPassword', 'name' => 'portalLoginPassword', 'caption' => t('ContactInfo', 'PortalLoginPassword'), 'type' => 'password', 'value' => '', 'minlength' => 1, 'maxlength' => null, 'tooltipText' => t('Tooltip', 'portalPasswordKeepTooltip')],
        ['type' => 'select', 'name' => 'changeUserInfo', 'caption' => t('ContactInfo', 'EnableUserUpdate'), 'options' => ['0' => 'no', '1' => 'yes'], 'integer_value' => true, 'selected_value' => ((int)($ui_changeuserinfo ?? 0) === 1) ? '1' : '0'],
        ['type' => 'select', 'name' => 'enableUserPortalLogin', 'caption' => t('ContactInfo', 'EnablePortalLogin'), 'options' => ['0' => 'no', '1' => 'yes'], 'integer_value' => true, 'selected_value' => ((int)($ui_enableUserPortalLogin ?? 0) === 1) ? '1' : '0'],
        ['type' => 'textarea', 'id' => 'notes', 'name' => 'notes', 'caption' => t('ContactInfo', 'Notes'), 'content' => $ui_notes ?? ''],
        ['name' => 'creationdate', 'caption' => t('all', 'CreationDate'), 'type' => 'datetime-local', 'disabled' => true, 'value' => $ui_creationdate ?? ''],
        ['name' => 'creationby', 'caption' => t('all', 'CreationBy'), 'type' => 'text', 'disabled' => true, 'value' => $ui_creationby ?? ''],
        ['name' => 'updatedate', 'caption' => t('all', 'UpdateDate'), 'type' => 'datetime-local', 'disabled' => true, 'value' => $ui_updatedate ?? ''],
        ['name' => 'updateby', 'caption' => t('all', 'UpdateBy'), 'type' => 'text', 'disabled' => true, 'value' => $ui_updateby ?? ''],
    ],
];
foreach ($_uiSections as $_t => $_fields) {
    open_fieldset(['title' => $_t]);
    foreach ($_fields as $_f) { print_form_component($_f); }
    close_fieldset();
}
unset($_biz, $_p, $_uiSections, $_t, $_fields, $_f);
