<?php
/* Hotspot contact information fieldset snippet. */
if (strpos($_SERVER['PHP_SELF'] ?? '', '/include/management/contactinfo.php') !== false) { header('Location: ../../index.php'); exit; }

open_fieldset(['title' => t('title', 'ContactInfo')]);
foreach ([
    ['ownername', 'OwnerName'], ['emailowner', 'OwnerEmail'], ['managername', 'ManagerName'], ['emailmanager', 'ManagerEmail'],
    ['company', 'Company'], ['address', 'Address', 'textarea'], ['phone1', 'Phone1'], ['phone2', 'Phone2'],
    ['hotspot_type', 'HotspotType'], ['companywebsite', 'CompanyWebsite'], ['companyemail', 'CompanyEmail'],
    ['companyphone', 'CompanyPhone'], ['companycontact', 'CompanyContact'],
] as $_c) {
    $_v = ${$_c[0]} ?? '';
    print_form_component(($_c[2] ?? 'text') === 'textarea'
        ? ['name' => $_c[0], 'caption' => t('ContactInfo', $_c[1]), 'type' => 'textarea', 'content' => $_v]
        : ['name' => $_c[0], 'caption' => t('ContactInfo', $_c[1]), 'type' => 'text', 'value' => $_v]);
}
close_fieldset();
open_fieldset(['title' => 'Other']);
foreach ([['creationdate', 'CreationDate'], ['creationby', 'CreationBy'], ['updatedate', 'UpdateDate'], ['updateby', 'UpdateBy']] as $_a) {
    print_form_component(['name' => $_a[0], 'caption' => t('all', $_a[1]), 'type' => 'text', 'disabled' => true, 'value' => ${$_a[0]} ?? '']);
}
close_fieldset();
unset($_c, $_v, $_a);
