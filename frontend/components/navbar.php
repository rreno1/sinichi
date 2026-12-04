<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
<header class="app-header">
  <div class="header-inner">
    <a href="/" class="brand" aria-label="Sinichi home"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span><span>sinichi<span class="brand-dot">.</span><small>TELEHEALTH</small></span></a>
    <span class="preview-tag"><?= $privateTeamPreview ? 'Team preview' : 'Development preview' ?></span>
    <div class="header-actions"><span id="role-label" class="role-label" hidden></span><button id="account" class="secondary" hidden>Account</button><button id="logout" class="secondary" hidden>Sign out</button></div>
  </div>
</header>
