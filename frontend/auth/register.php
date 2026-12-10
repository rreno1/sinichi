<?php
$pageTitle = ($doctor ?? false) ? 'Doctor registration' : 'Create an account';
ob_start();
?>
    <p class="kicker">Account setup</p>
    <h1 id="page-title"><?= e(($doctor ?? false) ? 'Create your doctor account' : 'Create your account') ?></h1>
    <p class="intro"><?= e(($doctor ?? false) ? 'Use the private invitation from the administrator. We’ll confirm your email before professional verification.' : 'Your care starts here. Create an account and we’ll send a code to confirm your email.') ?></p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
    <form class="fields w-full" method="post" action="<?= e(route(($doctor ?? false) ? 'doctor.register' : 'register')) ?>">
        <?= csrf_field() ?>
        <?php if ($doctor ?? false): ?>
            <div><label for="invitation_token">Invitation code</label><input id="invitation_token" name="invitation_token" type="password" autocomplete="off" minlength="64" maxlength="64" required></div>
        <?php endif; ?>
        <div><label for="name">Full name</label><input id="name" name="name" autocomplete="name" maxlength="120" value="<?= e(is_string(old('name')) ? old('name') : '') ?>" required <?php if ($errors->has('name')): ?> aria-invalid="true" <?php endif; ?>></div>
        <div><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" maxlength="254" value="<?= e(is_string(old('email')) ? old('email') : '') ?>" required <?php if ($errors->has('email')): ?> aria-invalid="true" <?php endif; ?>></div>
        <div><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="15" required aria-describedby="password-hint" <?php if ($errors->has('password')): ?> aria-invalid="true" <?php endif; ?>><p class="hint" id="password-hint">Use at least 15 characters. A short phrase works well.</p></div>
        <div><label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="15" required></div>
        <button class="primary" type="submit">Send verification code</button>
    </form>
    <p class="links">Already have an account? <a href="<?= e(route(($doctor ?? false) ? 'doctor.login' : 'login')) ?>">Sign in</a></p>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
