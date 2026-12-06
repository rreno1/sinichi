<?php

return [
    'synthetic_only' => (bool) env('SINICHI_SYNTHETIC_PILOT', false),
    'consultation_rehearsal' => (bool) env('SINICHI_CONSULTATION_REHEARSAL', false),
    'video_sandbox' => (bool) env('SINICHI_VIDEO_SANDBOX', false),
    'video_sandbox_password_hash' => env('SINICHI_VIDEO_SANDBOX_PASSWORD_HASH'),
    'payment_sandbox' => (bool) env('SINICHI_PAYMENT_SANDBOX', false),
    'payment_sandbox_password_hash' => env('SINICHI_PAYMENT_SANDBOX_PASSWORD_HASH'),
    'doctor_review' => (bool) env('SINICHI_DOCTOR_REVIEW', false),
];
