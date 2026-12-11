<?php

return [
    'owner_acceptance' => (bool) env('SINICHI_OWNER_ACCEPTANCE', false),
    'owner_free' => (bool) env('SINICHI_OWNER_FREE', false),
    'owner_app_sign_in' => (bool) env('SINICHI_OWNER_APP_SIGN_IN', true),
    'owner_database' => env('SINICHI_OWNER_TEST_DATABASE'),
    'owner_password_hash' => env('SINICHI_OWNER_PASSWORD_HASH'),
    'owner_email_recipients' => env('SINICHI_OWNER_EMAIL_RECIPIENTS', ''),
    'synthetic_only' => (bool) env('SINICHI_SYNTHETIC_PILOT', false),
    'consultation_rehearsal' => (bool) env('SINICHI_CONSULTATION_REHEARSAL', false),
    'video_sandbox' => (bool) env('SINICHI_VIDEO_SANDBOX', false),
    'video_sandbox_password_hash' => env('SINICHI_VIDEO_SANDBOX_PASSWORD_HASH'),
    'doctor_review' => (bool) env('SINICHI_DOCTOR_REVIEW', false),
];
