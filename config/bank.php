<?php

return [
    'beneficiaire' => env('BANK_BENEFICIARY', ''),
    'banque' => env('BANK_NAME', ''),
    'iban' => env('BANK_IBAN', ''),
    'bic' => env('BANK_BIC', ''),
    'email' => env('BANK_CONTACT_EMAIL', ''),
    'telephone' => env('BANK_CONTACT_PHONE', ''),
];
