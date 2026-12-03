<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= frontendEscape($pageTitle) ?> | Sinichi</title>
<?php require __DIR__.'/page-assets.php'; ?>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900" data-session="guest">
<a class="skip-link" href="#workspace">Skip to workspace</a>
<?php require __DIR__.'/navbar.php'; ?>
<main class="app-shell">
  <section id="welcome" class="welcome">
    <p class="eyebrow">Online consultations</p>
    <h1>Healthcare,<br>closer to home.</h1>
    <p class="welcome-copy">Connect with a scheduled doctor, manage your consultation and review your care records in one secure workspace.</p>
    <div class="welcome-features"><p><strong>01</strong> Request a consultation</p><p><strong>02</strong> Confirm your consultation fee</p><p><strong>03</strong> Join your private video room</p></div>
    <p class="preview-notice">Development prototype. Synthetic data only. Not for actual medical care or emergencies.</p>
  </section>
  <section id="workspace" class="workspace" aria-busy="true" aria-label="Sinichi workspace">
    <div id="workspace-heading" class="workspace-heading" hidden><div><p class="eyebrow">Sinichi workspace</p><h1 id="workspace-title">Your care</h1><p id="workspace-subtitle"></p></div><span class="preview-tag">Synthetic data only</span></div>
    <p id="error" role="alert" class="message message-error" hidden></p><p id="notice" role="status" class="message message-success" hidden></p><div id="content"><p role="status">Loading account…</p></div>
  </section>
</main>

