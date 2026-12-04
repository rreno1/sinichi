<?php

return [
    'synthetic_only' => (bool) env('SINICHI_SYNTHETIC_PILOT', false),
    'doctor_review' => (bool) env('SINICHI_DOCTOR_REVIEW', false),
];
