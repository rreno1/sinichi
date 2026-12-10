<?php
$accountRole = $accountRole ?? 'patient';
$routePrefix = $accountRole === 'patient' ? '' : $accountRole.'.';
$pageTitle = 'Choose a new password';
ob_start();
?>
    <p class="kicker">Account recovery</p>
    <h1 id="page-title">Choose a new password</h1>
    <p class="intro">You’ll sign in again after saving your new password.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
    <form class="fields w-full" method="post" action="<?= e(route($routePrefix.'password.update')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="username" maxlength="254" value="<?= e(is_string(old('email', $email)) ? old('email', $email) : '') ?>" required <?php if ($errors->has('email')): ?> aria-invalid="true" <?php endif; ?>></div>
        <div><label for="password">New password</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="15" required aria-describedby="password-hint" <?php if ($errors->has('password')): ?> aria-invalid="true" <?php endif; ?>><p class="hint" id="password-hint">Use at least 15 characters.</p></div>
        <div><label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="15" required></div>
        <button class="primary" type="submit">Save new password</button>
    </form>
    <p class="links"><a href="<?= e(route($routePrefix.'password.request')) ?>">Request another link</a></p>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
