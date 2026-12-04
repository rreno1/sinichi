<?php
$pageTitle = 'Verify your email';
ob_start();
?>
    <p class="kicker">Account verification</p>
    <h1 id="page-title">Check your email</h1>
    <p class="intro" id="code-help">Enter the six-digit code sent to your email. It expires after ten minutes. Keep this browser open while you check your inbox.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
    <form class="fields w-full" method="post" action="<?= e(route(($doctor ?? false) ? 'doctor.verify.confirm' : 'verify.confirm')) ?>">
        <?= csrf_field() ?>
        <div><label for="code">Verification code</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" aria-describedby="code-help" required <?php if ($errors->has('code')): ?> aria-invalid="true" <?php endif; ?>></div>
        <button class="primary" type="submit">Verify email</button>
    </form>
    <div class="links">
        <form method="post" action="<?= e(route(($doctor ?? false) ? 'doctor.verify.resend' : 'verify.resend')) ?>">
            <?= csrf_field() ?>
            <button class="quiet" type="submit">Send a new code</button>
        </form>
        <a href="<?= e(route(($doctor ?? false) ? 'doctor.register' : 'register')) ?>">Start over</a>
    </div>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
