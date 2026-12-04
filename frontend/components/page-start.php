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
<body class="min-h-screen bg-slate-50 text-slate-900" data-session="pending"<?= ! empty($patientNavigation) ? ' data-patient-ui' : '' ?> data-team-preview="<?= $privateTeamPreview ? 'true' : 'false' ?>">
<a class="skip-link" href="#workspace">Skip to workspace</a>
<?php require __DIR__.'/navbar.php'; ?>
<main class="app-shell">
  <section id="workspace" class="workspace" aria-busy="true" aria-label="Sinichi workspace" tabindex="-1">
    <div id="workspace-heading" class="workspace-heading" hidden><div><p class="eyebrow">Sinichi workspace</p><h1 id="workspace-title">Your care</h1><p id="workspace-subtitle"></p></div></div>
    <p id="error" role="alert" class="message message-error" hidden></p>
    <p id="notice" role="status" class="message message-success" hidden></p>
    <p id="workspace-loading" role="status" class="workspace-loading">Checking your session…</p>
    <button id="retry-workspace" type="button" class="secondary" hidden>Retry</button>
    <div id="content" hidden></div>
  </section>
  <?php if (! empty($isGuestPage)): ?>
  <section id="welcome" class="welcome" aria-label="About Sinichi" hidden>
    <h2>Healthcare, closer to home.</h2>
    <p class="welcome-copy">Request a consultation, confirm the fee, and join a private video room.</p>
  </section>
  <?php endif; ?>
</main>
