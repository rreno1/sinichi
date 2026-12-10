<?php
$accountRole = $accountRole ?? 'patient';
$routePrefix = $accountRole === 'patient' ? '' : $accountRole.'.';
$pageTitle = 'Forgot password';
ob_start();
?>
    <p class="kicker">Account recovery</p>
    <h1 id="page-title">Reset your password</h1>
    <p class="intro">Enter your account email and check your inbox for the reset link.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
    <form class="fields w-full" method="post" action="<?= e(route($routePrefix.'password.email')) ?>">
        <?= csrf_field() ?>
        <div><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" maxlength="254" value="<?= e(is_string(old('email')) ? old('email') : '') ?>" required <?php if ($errors->has('email')): ?> aria-invalid="true" <?php endif; ?>></div>
        <button class="primary" type="submit">Send reset link</button>
    </form>
    <p class="links"><a href="<?= e(route($routePrefix.'login')) ?>">Back to sign in</a></p>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
