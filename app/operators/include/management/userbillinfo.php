<?php
/* User billing information fieldset snippet. */
if (strpos($_SERVER['PHP_SELF'] ?? '', '/include/management/userbillinfo.php') !== false) { header('Location: ../../index.php'); exit; }

$_biSections = [
    'Billing Information' => [
        ['planname', 'ContactInfo', 'PlanName', true], ['contactperson', 'ContactInfo', 'ContactPerson'],
        ['company', 'ContactInfo', 'Company'], ['email', 'ContactInfo', 'Email'], ['phone', 'ContactInfo', 'Phone'],
        ['address', 'ContactInfo', 'Address'], ['city', 'ContactInfo', 'City'], ['state', 'ContactInfo', 'State'],
        ['country', 'ContactInfo', 'Country'], ['zip', 'ContactInfo', 'Zip'],
        ['postalinvoice', 'all', 'PostalInvoice'], ['faxinvoice', 'all', 'FaxInvoice'], ['emailinvoice', 'all', 'EmailInvoice'],
    ],
    'Payment Details' => [
        ['paymentmethod', 'ContactInfo', 'PaymentMethod'], ['cash', 'ContactInfo', 'Cash'],
        ['creditcardname', 'ContactInfo', 'CreditCardName'], ['creditcardnumber', 'ContactInfo', 'CreditCardNumber'],
        ['creditcardverification', 'ContactInfo', 'CreditCardVerificationNumber'],
        ['type' => 'select', 'name' => 'bi_creditcardtype', 'caption' => t('ContactInfo', 'CreditCardType'), 'selected_value' => $bi_creditcardtype ?? '', 'options' => ['Other', 'VISA', 'MasterCard', 'Diners']],
        ['creditcardexp', 'ContactInfo', 'CreditCardExpiration'],
    ],
    'Promotion Details' => [
        ['type' => 'select', 'name' => 'bi_lead', 'caption' => t('all', 'Lead'), 'selected_value' => $bi_lead ?? '', 'options' => ['Internet', 'Friend Referral', 'News Medium', 'Advertisment']],
        ['coupon', 'all', 'Coupon'], ['ordertaker', 'all', 'OrderTaker'],
    ],
    'Other' => [
        ['type' => 'textarea', 'name' => 'bi_notes', 'caption' => t('ContactInfo', 'Notes'), 'content' => $bi_notes ?? ''],
        ['type' => 'select', 'name' => 'bi_changeuserbillinfo', 'caption' => t('ContactInfo', 'EnableUserUpdate'), 'options' => ['0' => 'no', '1' => 'yes'], 'integer_value' => true, 'selected_value' => ((int)($bi_changeuserbillinfo ?? 0) === 1) ? '1' : '0'],
        ['billstatus', 'all', 'BillStatus', true], ['lastbill', 'all', 'LastBill', true], ['nextbill', 'all', 'NextBill', true],
        ['billdue', 'all', 'BillDue'], ['nextinvoicedue', 'all', 'NextInvoiceDue'],
        ['type' => 'datetime-local', 'name' => 'bi_creationdate', 'caption' => t('all', 'CreationDate'), 'disabled' => true, 'value' => $bi_creationdate ?? ''],
        ['type' => 'text', 'name' => 'bi_creationby', 'caption' => t('all', 'CreationBy'), 'disabled' => true, 'value' => $bi_creationby ?? ''],
        ['type' => 'datetime-local', 'name' => 'bi_updatedate', 'caption' => t('all', 'UpdateDate'), 'disabled' => true, 'value' => $bi_updatedate ?? ''],
        ['type' => 'text', 'name' => 'bi_updateby', 'caption' => t('all', 'UpdateBy'), 'disabled' => true, 'value' => $bi_updateby ?? ''],
    ],
];
foreach ($_biSections as $_t => $_items) {
    open_fieldset(['title' => $_t]);
    foreach ($_items as $_it) {
        print_form_component(isset($_it['type']) ? $_it : [
            'type' => 'text', 'name' => 'bi_' . $_it[0], 'caption' => t($_it[1], $_it[2]),
            'value' => ${'bi_' . $_it[0]} ?? '', 'disabled' => !empty($_it[3]),
        ]);
    }
    close_fieldset();
}
unset($_biSections, $_t, $_items, $_it);
