<?php
$pageTitle = 'Patient dashboard';
$activeVisit = $activeVisit ?? null;
$pageShell = 'shell--workspace';
$pageSurface = 'workspace';
ob_start();
?>
    <div class="workspace-heading">
        <div>
            <p class="kicker">Patient workspace</p>
            <h1 id="page-title">Dashboard</h1>
            <p class="intro">Start a consultation, resume a visit or view your medical records.</p>
        </div>
    </div>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
    <section class="care" aria-labelledby="care-title">
        <h2 class="section-title" id="care-title">Consultations</h2>
        <div class="care-options">
            <section class="care-option care-option--featured" aria-labelledby="ondemand-title">
                <span class="care-icon"><?= view('sinichi::components.icon', ['icon' => 'video'])->render() ?></span>
                <h3 id="ondemand-title"><?= $activeVisit ? 'Continue your consultation' : 'See a doctor now' ?></h3>
                <?php if ($activeVisit): ?>
                    <p id="ondemand-info">You have a consultation in progress.</p>
                    <a class="primary care-action" href="<?= e(route('consultations.show', $activeVisit->id)) ?>">Resume consultation <?= view('sinichi::components.icon', ['icon' => 'arrow'])->render() ?></a>
                <?php elseif (app(\App\Services\ConsultationWorkflow::class)->enabled()): ?>
                    <p id="ondemand-info"><?= app(\App\Services\Payments\PaidConsultations::class)->enabled() ? 'Start a private video visit using test checkout.' : 'Start a private video visit in the no-charge rehearsal.' ?></p>
                    <a class="primary care-action" href="<?= e(route('consultations.index')) ?>">See a Doctor Now</a>
                <?php else: ?>
                <p id="ondemand-info">Doctor matching isn’t available in this preview.</p>
                <button class="primary care-action" type="button" disabled aria-describedby="ondemand-info">
                    See a Doctor Now <?= view('sinichi::components.icon', ['icon' => 'arrow'])->render() ?>
                </button>
                <?php endif; ?>
            </section>
            <section class="care-option" aria-labelledby="scheduled-title">
                <span class="care-icon"><?= view('sinichi::components.icon', ['icon' => 'calendar'])->render() ?></span>
                <span class="coming-soon">Premium · Coming soon</span>
                <h3 id="scheduled-title">My Doctor</h3>
                <p id="schedule-info">Plan future visits with participating in-house doctors.</p>
                <a class="secondary care-action" href="<?= e(route('premium')) ?>">About Premium <?= view('sinichi::components.icon', ['icon' => 'arrow'])->render() ?></a>
            </section>
        </div>
    </section>
    <?= view('sinichi::patients.consultation-history', ['history' => $history ?? null])->render() ?>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
