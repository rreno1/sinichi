<?php
require_once __DIR__.'/../bootstrap.php';
$pageTitle = 'Account access';
$isGuestPage = true;
require __DIR__.'/../components/page-start.php';
?>

<template id="auth-template">
  <h1 class="auth-title" data-title>Sign in</h1>
  <p class="section-description"><?= $privateTeamPreview ? 'Use the test account shared with your team.' : 'Access your patient or staff workspace.' ?></p>
  <form data-form="auth">
    <?php if (! $privateTeamPreview): ?><label data-register hidden>Full name<input name="name" maxlength="150" autocomplete="name" disabled></label><?php endif; ?>
    <label>Email<input name="email" type="email" required maxlength="254" autocomplete="email"></label>
    <label>Password<input name="password" type="password" required maxlength="255" autocomplete="current-password"></label>
    <?php if (! $privateTeamPreview): ?><label data-register hidden>Confirm password<input name="password_confirmation" type="password" disabled autocomplete="new-password"></label><?php endif; ?>
    <button data-submit>Sign in</button>
  </form>
  <div class="auth-actions">
    <?php if (! $privateTeamPreview): ?>
      <button class="secondary" data-switch>Create a patient account</button>
      <button class="secondary" data-forgot>Forgot password?</button>
    <?php endif; ?>
    <button class="secondary" data-activate>Activate staff account</button>
  </div>
</template>

<template id="activation-template"><h2>Activate staff account</h2><p class="mb-4 text-sm text-slate-600">Use the invitation provided by your administrator. Your role is assigned by the administrator.</p><form><label>Work email<input name="email" type="email" required maxlength="254" autocomplete="email"></label><label>Activation code<input name="code" required minlength="64" maxlength="64" autocomplete="off" spellcheck="false"></label><label>New password<input name="password" type="password" required minlength="12" maxlength="255" autocomplete="new-password"></label><label>Confirm password<input name="password_confirmation" type="password" required minlength="12" maxlength="255" autocomplete="new-password"></label><button>Activate account</button></form><button class="secondary mt-4" data-back>Back to sign in</button></template>

<?php if (! $privateTeamPreview): ?>
<template id="forgot-template"><h2>Reset your password</h2><form><label>Account email<input name="email" type="email" required autocomplete="email"></label><button>Send reset link</button></form><button class="secondary mt-4" data-back>Back to sign in</button></template>

<template id="reset-template"><h2>Choose a new password</h2><form><label>New password<input name="password" type="password" required minlength="12" maxlength="255" autocomplete="new-password"></label><label>Confirm password<input name="password_confirmation" type="password" required minlength="12" maxlength="255" autocomplete="new-password"></label><button>Reset password</button></form><button class="secondary mt-4" data-back>Back to sign in</button></template>

<?php endif; ?>

<template id="account-template"><h2>Account security</h2><form><label>Current password<input name="current_password" type="password" required autocomplete="current-password"></label><label>New password<input name="password" type="password" required minlength="12" maxlength="255" autocomplete="new-password"></label><label>Confirm password<input name="password_confirmation" type="password" required minlength="12" maxlength="255" autocomplete="new-password"></label><button>Change password</button></form><button class="secondary mt-4" data-back>Back to workspace</button></template>
<?php require __DIR__.'/../components/footer.php'; ?>

<script nonce="<?= frontendEscape($scriptNonce) ?>">
const API_ORIGIN = <?= json_encode($apiOrigin, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const pageRole = 'guest';
const rolePaths = {patient:'/patients/dashboard.php',doctor:'/doctors/dashboard.php',csr:'/csr/dashboard.php',admin:'/admin/dashboard.php'};
<?php require __DIR__.'/../components/scripts/shared-api.php'; ?>
<?php require __DIR__.'/../components/scripts/shared-dom.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-auth.php'; ?>
<?php require __DIR__.'/../components/scripts/pages-account-security.php'; ?>
const {renderAccountSecurity: renderPageSecurity} = module_pages_account_security;
async function renderRoleWorkspace() { throw new Error('Unexpected workspace.'); }
<?php require __DIR__.'/../components/scripts/workspace.php'; ?>
</script>
</body>
</html>
