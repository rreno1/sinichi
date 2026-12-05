<?php

return [
    'saved_card_rehearsal' => (bool) env('XENDIT_SAVED_CARD_REHEARSAL', false),
    'three_ds_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('XENDIT_THREE_DS_HOSTS', ''))))),
    'paid_rehearsal' => (bool) env('XENDIT_PAID_REHEARSAL', false),
    'consultation_fee_minor' => (int) env('SINICHI_CONSULTATION_FEE_MINOR', 0),
    'doctor_fee_minor' => (int) env('SINICHI_DOCTOR_FEE_MINOR', 0),
    'enabled' => (bool) env('XENDIT_ENABLED', false),
    'secret_key' => env('XENDIT_SECRET_KEY'),
    'webhook_token' => env('XENDIT_WEBHOOK_TOKEN'),
    'business_id' => env('XENDIT_BUSINESS_ID'),
    'return_origin' => env('XENDIT_RETURN_ORIGIN'),
];
