<?php

return [
    'enabled' => (bool) env('SINICHI_VIDEO_ENABLED', false),
    'turn_urls' => env('SINICHI_TURN_URLS', ''),
    'turnix_token' => env('SINICHI_TURNIX_TOKEN', ''),
    'turnix_region' => env('SINICHI_TURNIX_REGION', ''),
    'turn_secret' => env('SINICHI_TURN_SECRET', ''),
];
