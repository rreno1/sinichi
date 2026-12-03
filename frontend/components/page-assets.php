<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
<?php
$stylesheet = __DIR__.'/../assets/css/output.css';
$cssVersion = is_file($stylesheet) ? substr(hash_file('sha256', $stylesheet), 0, 12) : 'unbuilt';
?>
<link rel="stylesheet" href="/assets/css/output.css?v=<?= frontendEscape($cssVersion) ?>">
