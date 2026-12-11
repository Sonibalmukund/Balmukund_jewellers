<?php

return [
    'invoice_prefix' => env('BILLING_INVOICE_PREFIX', 'BJ'),
    'receipt_prefix' => env('BILLING_RECEIPT_PREFIX', 'RCP'),
    'duplicate_mobile_policy' => env('BILLING_DUPLICATE_MOBILE_POLICY', 'reject'),
    'allow_unapplied_advances' => env('BILLING_ALLOW_ADVANCES', true),
    'tax_enabled' => env('BILLING_TAX_ENABLED', false),
    'currency' => 'INR',
];
