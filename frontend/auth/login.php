<?php
$pageTitle = 'Sign in';
ob_start();
?>
    <p class="kicker">Welcome back</p>
    <h1 id="page-title"><?= e(($doctor ?? false) ? 'Doctor sign in' : 'Sign in to agac telecare') ?></h1>
    <p class="intro">Use your verified email address to access your <?= e(($doctor ?? false) ? 'doctor' : 'patient') ?> account.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
    <form class="fields w-full" method="post" action="<?= e(route(($doctor ?? false) ? 'doctor.login' : 'login')) ?>">
        <?= csrf_field() ?>
        <div><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="username" maxlength="254" value="<?= e(is_string(old('email')) ? old('email') : '') ?>" required <?php if ($errors->has('email')): ?> aria-invalid="true" <?php endif; ?>></div>
        <div><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
        <button class="primary" type="submit">Sign in</button>
    </form>
    <?php if ($doctor ?? false): ?>
        <p class="links"><a href="<?= e(route('doctor.password.request')) ?>">Forgot password?</a> Contact the administrator for registration.</p>
    <?php elseif (! config('pilot.synthetic_only')): ?>
    <p class="links"><a href="<?= e(route('password.request')) ?>">Forgot password?</a> <a href="<?= e(route('register')) ?>">Create an account</a></p>
    <?php endif; ?>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
