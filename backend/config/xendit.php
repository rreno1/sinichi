<?php

return [
    'enabled' => (bool) env('XENDIT_ENABLED', false),
    'secret_key' => env('XENDIT_SECRET_KEY'),
    'webhook_token' => env('XENDIT_WEBHOOK_TOKEN'),
    'business_id' => env('XENDIT_BUSINESS_ID'),
    'return_origin' => env('XENDIT_RETURN_ORIGIN'),
];
