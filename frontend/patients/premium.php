<?php
$pageTitle = 'Premium membership';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace wizard';
ob_start();
?>
<p class="kicker">Coming soon</p>
<h1 id="page-title">agac telecare Premium</h1>
<p class="intro">My Doctor: a future membership option for patients who prefer a more consistent care experience.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<section class="panel">
    <span class="status-pill">Coming soon</span>
    <h2>My Doctor</h2>
    <p>Premium is being developed to support scheduled consultations with participating in-house doctors and appointment management.</p>
    <p>Membership pricing, included benefits and launch timing have not been announced. No subscription is available for purchase yet.</p>
    <div class="actions">
        <a class="primary" href="<?= e(route('dashboard')) ?>">Back to dashboard</a>
    </div>
</section>
<p class="hint">Regular on-demand consultations will remain available without a Premium membership when the service launches.</p>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
