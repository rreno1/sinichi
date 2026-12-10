<?php
$pageTitle = 'Patient dashboard';
$activeVisit = $activeVisit ?? null;
$pageShell = 'shell--workspace shell--focused';
$pageSurface = 'workspace patient-home';
ob_start();
?>
<h1 id="page-title">How can we help you?</h1>
<p class="intro">Consult a doctor from wherever you are.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<section class="care home-actions" aria-label="Consultations">
    <?php if ($activeVisit): ?>
        <p class="hint">You have a consultation in progress.</p>
        <a class="primary care-action" href="<?= e(route('consultations.show', $activeVisit->id)) ?>">Resume consultation</a>
    <?php elseif ($workflowEnabled): ?>
        <a class="primary care-action" href="<?= e(route('consultations.index')) ?>">See a Doctor Now</a>
    <?php else: ?>
        <button class="primary care-action" type="button" disabled aria-describedby="ondemand-info">See a Doctor Now</button>
        <p class="hint" id="ondemand-info">Doctor matching isn’t available in this preview.</p>
    <?php endif; ?>
    <a class="my-doctor-link" href="<?= e(route('premium')) ?>" aria-label="About Premium">
        <strong>My Doctor</strong>
        <span>Premium · Coming soon</span>
    </a>
</section>
<?= view('sinichi::patients.consultation-history', ['history' => $history ?? null])->render() ?>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
