<?php
$pageTitle = 'Operations dashboard';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace';
ob_start();
?>
<h1 id="page-title">Operations dashboard</h1>
<p class="intro">Manage the work assigned to your staff account. Fictional development records only.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<div class="operations-grid">
<?php if ($verification): ?>
<section class="panel">
    <h2>Doctor verification</h2>
    <p class="operations-count"><strong><?= e($pending) ?></strong> <span>pending applications</span></p>
    <p>Review credentials, record decisions and invite doctors.</p>
    <a class="primary" href="<?= e(route('admin.doctors')) ?>">Open verification queue</a>
</section>
<?php endif; ?>
<?php if ($billing): ?>
<section class="panel">
    <h2>Billing and transactions</h2>
    <p class="operations-count"><strong><?= e($payments) ?></strong> <span>payment records for review</span></p>
    <p><strong><?= e($reviews) ?></strong> earnings pending statement review</p>
    <a class="primary" href="<?= e(route('admin.settlements')) ?>">Open payment reconciliation</a>
</section>
<?php elseif (app(\App\Services\OperationsAccess::class)->allows(auth()->user(), 'billing')): ?>
<p class="notice">The billing rehearsal is currently disabled.</p>
<?php endif; ?>
</div>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
