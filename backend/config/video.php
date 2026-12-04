<?php

return [
    'enabled' => (bool) env('SINICHI_VIDEO_ENABLED', false),
    'turn_urls' => env('SINICHI_TURN_URLS', ''),
    'turn_secret' => env('SINICHI_TURN_SECRET', ''),
];
