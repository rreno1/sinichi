<?php
$pageTitle = 'Manage staff';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace wizard';
ob_start();
?>
<p class="kicker">Administrator only</p>
<h1 id="page-title">Manage staff</h1>
<p class="intro">Invite individual Operations accounts and control their access. No shared logins.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<p><a href="<?= e(route('admin.doctors')) ?>">Back to administration</a></p>
<section class="panel">
<h2>Invite staff member</h2>
<form method="post" class="fields" action="<?= e(route('admin.staff.invite')) ?>">
    <?= csrf_field() ?>
    <label for="name">Full name</label><input name="name" id="name" maxlength="100" required>
    <label for="email">Work email</label><input name="email" id="email" type="email" maxlength="254" required>
    <label><input type="checkbox" name="verification" value="1"> Doctor verification and invitations</label>
    <label><input type="checkbox" name="billing" value="1"> Billing and statement review</label>
    <label for="admin-password">Confirm administrator password</label><input name="password" id="admin-password" type="password" autocomplete="current-password" required>
    <button class="primary" type="submit">Send setup invitation</button>
</form>
<p class="hint">Re-enter a pending invitee's information to send a replacement setup code.</p>
</section>
<?php foreach ($accounts as $account): ?>
<section class="panel">
    <h2><?= e($account->name) ?></h2>
    <p><?= e($account->email) ?> · <?= e($account->state) ?></p>
    <form method="post" class="fields" action="<?= e(route('admin.staff.update', $account->user_id)) ?>">
        <?= csrf_field() ?>
        <label><input type="checkbox" name="verification" value="1" <?= $account->verification ? 'checked' : '' ?>> Doctor verification and invitations</label>
        <label><input type="checkbox" name="billing" value="1" <?= $account->billing ? 'checked' : '' ?>> Billing and statement review</label>
        <label for="password-<?= e($account->user_id) ?>">Confirm administrator password</label><input id="password-<?= e($account->user_id) ?>" type="password" name="password" autocomplete="current-password" required>
        <?php if ($account->email_verified_at): ?><button class="primary" name="enabled" value="1" type="submit">Save active permissions</button><?php endif; ?>
        <button class="secondary danger" name="enabled" value="0" type="submit">Disable access</button>
    </form>
</section>
<?php endforeach; ?>
<?php if ($accounts->isEmpty()): ?><p class="empty-state">No staff accounts yet.</p><?php endif; ?>
<nav aria-label="Pages"><?php if ($accounts->previousPageUrl()): ?><a href="<?= e($accounts->previousPageUrl()) ?>">Previous</a><?php endif; ?><?php if ($accounts->nextPageUrl()): ?><a href="<?= e($accounts->nextPageUrl()) ?>">Next</a><?php endif; ?></nav>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
