<?php

return [
    'synthetic_only' => (bool) env('SINICHI_SYNTHETIC_PILOT', false),
    'consultation_rehearsal' => (bool) env('SINICHI_CONSULTATION_REHEARSAL', false),
    'doctor_review' => (bool) env('SINICHI_DOCTOR_REVIEW', false),
];
