<?php
$pageTitle = 'Doctor applications';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace wizard';
ob_start();
?>
<h1 id="page-title"><?= e($pageTitle) ?></h1>
<p class="intro">Development test only. Use fictional information and documents.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<?php if (auth()->user()->role === 'admin'): ?><p><a class="secondary" href="<?= e(route('admin.staff')) ?>">Manage staff</a></p><?php else: ?><p><a href="<?= e(route('staff.dashboard')) ?>">Back to Operations</a></p><?php endif; ?>
<?php if (app(\App\Services\Payments\SettlementReview::class)->enabled() && app(\App\Services\OperationsAccess::class)->allows(auth()->user(), 'billing')): ?><p><a class="secondary" href="<?= e(route('admin.settlements')) ?>">Payment reconciliation</a></p><?php endif; ?>
<section class="care panel">
    <h2>Invite a doctor</h2>
    <form method="post" class="fields" action="<?= e(route('admin.doctor-invitations.store')) ?>">
        <?= csrf_field() ?>
        <label for="invite_email">Invited email address</label>
        <input type="email" name="email" id="invite_email" maxlength="254" required>
        <label for="invite_password">Confirm your password</label>
        <input type="password" name="password" id="invite_password" autocomplete="current-password" required>
        <button class="primary" type="submit">Generate invitation</button>
    </form>
</section>
<?php foreach ($applications as $application): ?>
    <section class="history-item">
        <div><h2><?= e($application->name) ?></h2><p><?= e(str_replace('_', ' ', $application->status)) ?> · <?= e($application->submitted_at) ?></p>
        <a href="<?= e(route('admin.doctors.show', $application->user_id)) ?>">Review application</a></div>
    </section>
<?php endforeach; ?>
<?php if ($applications->isEmpty()): ?><p>No applications submitted.</p><?php endif; ?>
<nav aria-label="Pages">
    <?php if ($applications->previousPageUrl()): ?><a href="<?= e($applications->previousPageUrl()) ?>">Previous</a><?php endif; ?>
    <?php if ($applications->nextPageUrl()): ?><a href="<?= e($applications->nextPageUrl()) ?>">Next</a><?php endif; ?>
</nav>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
