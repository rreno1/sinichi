<?php
return [
    // Private, operator-controlled coturn REST credentials. Never expose the shared secret.
    'turn_url'=>env('VIDEO_TURN_URL'),
    'turn_secret'=>env('VIDEO_TURN_SECRET'),
];
