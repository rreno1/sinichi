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
<?php foreach ($applications as $application): ?>
    <section class="empty-row">
        <div><h2><?= e($application->name) ?></h2><p><?= e($application->status) ?> · <?= e($application->submitted_at) ?></p>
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
