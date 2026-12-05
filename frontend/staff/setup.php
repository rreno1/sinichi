<?php
$pageTitle = 'Set up staff account';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace wizard';
ob_start();
?>
<h1 id="page-title">Set up staff account</h1>
<p class="intro">Enter the setup code sent to your invited email address. Choose your own password.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<form class="fields" method="post" action="<?= e(route('staff.setup')) ?>">
    <?= csrf_field() ?>
    <label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="username" required>
    <label for="setup-code">Single-use setup code</label><input id="setup-code" name="setup_code" type="password" maxlength="64" autocomplete="off" required>
    <label for="password">New password</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="15" maxlength="72" required>
    <label for="password-confirmation">Confirm password</label><input id="password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
    <button class="primary" type="submit">Activate staff account</button>
</form>
<p><a href="<?= e(route('staff.login')) ?>">Back to staff sign in</a></p>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
