<?php
$pageTitle = 'Operations dashboard';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace';
ob_start();
?>
<p class="kicker">Sinichi Operations</p>
<h1 id="page-title">Dashboard</h1>
<p class="intro">Manage the work assigned to your staff account. Fictional development records only.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<?php if ($verification): ?>
<section class="panel">
    <h2>Doctor verification</h2>
    <p><strong><?= e($pending) ?></strong> pending applications</p>
    <p>Review credentials, record decisions and invite doctors.</p>
    <a class="primary" href="<?= e(route('admin.doctors')) ?>">Open verification queue</a>
</section>
<?php endif; ?>
<?php if (! $verification): ?><p class="notice">No active verification tasks are assigned to this account.</p><?php endif; ?>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
