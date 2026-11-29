<?php
/* Dynamic RADIUS attribute selector fieldset snippet. */
if (strpos($_SERVER['PHP_SELF'] ?? '', '/include/management/attributes.php') !== false) { header('Location: ../../index.php'); exit; }
include_once __DIR__ . '/populate_selectbox.php';

$attributes = (strtolower($configValues['CONFIG_IFACE_AUTO_COMPLETE'] ?? '') === 'yes')
    ? array_values(array_filter(get_attributes(), fn($v) => $v !== null && $v !== '')) : [];
$attributes = dalo_filter_cleartext_password_attributes($attributes);

open_fieldset(['title' => t('title', 'Attributes')]);
print_form_component(['type' => 'select', 'name' => 'attrSpecMethod', 'caption' => 'Attribute Specification Method',
    'options' => ['attr-from-dict' => 'Select attributes from dictionary', 'custom-attr' => 'Insert a custom attribute'],
    'onchange' => 'switchAttrSpecMethod()']);
close_fieldset();

open_fieldset(['title' => t('title', 'Attributes') . ' (from dictionary)', 'id' => 'attr-from-dict-fieldset']);
echo '<div class="mb-1"><label for="dictVendors0" class="form-label mb-1">Vendor</label><div class="input-group mb-3">'
   . '<select class="form-select" name="dictVendors0" id="dictVendors0" onchange="getAttributesList(this,\'dictAttributesDatabase\')" disabled><option value=""></option></select>'
   . '<span class="input-group-text"><button class="btn btn-link btn-sm" type="button" onclick="getVendorsList(\'dictVendors0\')" data-bs-toggle="tooltip" data-bs-placement="left" data-bs-title="Reload"><i class="bi bi-arrow-clockwise"></i></button></span>'
   . '<select class="form-select" id="dictAttributesDatabase" name="dictAttributesDatabase" disabled><option value="">Select Attribute...</option></select></div></div>';
print_form_component(['name' => 'addAttributesVendor', 'value' => 'Add Attribute', 'type' => 'button', 'onclick' => 'parseAttribute(1)', 'large' => true, 'icon' => 'plus-circle-fill', 'class' => 'btn-secondary']);
close_fieldset();

open_fieldset(['title' => t('title', 'Attributes') . ' (custom)', 'id' => 'custom-attr-fieldset']);
print_form_component(['name' => 'dictAttributesCustom', 'caption' => 'Custom Attribute', 'type' => 'text', 'datalist' => $attributes]);
print_form_component(['name' => 'addAttributesCustom', 'value' => 'Add Attribute', 'type' => 'button', 'onclick' => 'parseAttribute(2)', 'large' => true, 'icon' => 'plus-circle-fill', 'class' => 'btn-secondary']);
close_fieldset();

print_form_component(['name' => 'divCounter', 'value' => '0', 'type' => 'hidden']);
echo '<div id="divContainer"></div><script>'
   . 'function switchAttrSpecMethod(){var s=document.getElementById("attrSpecMethod");for(var i=0;i<s.length;i++){var d=s.value!=s[i].value,f=document.getElementById(s[i].value+"-fieldset");f.disabled=d;f.style.display=d?"none":"block";}}'
   . 'window.addEventListener("load",function(){switchAttrSpecMethod();getVendorsList("dictVendors0");});</script>';
