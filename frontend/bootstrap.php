<?php

// Presentation only. Laravel authorizes every protected request.
$apiOrigin = rtrim(getenv('SINICHI_API_URL') ?: 'https://api.sinichi.test', '/');
if (! preg_match('~^https?://[a-zA-Z0-9.-]+(?::[0-9]+)?$~D', $apiOrigin)) {
    http_response_code(500);
    exit('Invalid API origin.');
}
if (getenv('SINICHI_ENV') === 'production') {
    http_response_code(503);
    exit('Sinichi is not enabled for live use.');
}
$privateTeamPreview = getenv('SINICHI_TEAM_PREVIEW') === '1';
$scriptNonce = base64_encode(random_bytes(24));
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(self), microphone=(self), geolocation=()');
header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'self'; script-src 'nonce-".$scriptNonce."'; style-src 'self'; img-src 'self' blob: data:; media-src 'self' blob:; connect-src 'self' ".$apiOrigin."; object-src 'none'; frame-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");

function frontendEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
