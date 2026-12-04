<?php
$pageTitle = 'Patient dashboard';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace';
ob_start();
?>
    <div class="workspace-heading">
        <div>
            <p class="kicker">Patient workspace</p>
            <h1 id="page-title">Dashboard</h1>
            <p class="intro">Start a consultation or find a record of a past visit.</p>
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
                <h3 id="ondemand-title">On demand</h3>
                <?php if (app(\App\Services\ConsultationWorkflow::class)->enabled()): ?>
                    <p id="ondemand-info"><?= app(\App\Services\Payments\PaidConsultations::class)->enabled() ? 'Fictional sandbox checkout only.' : 'Fictional no-charge rehearsal only.' ?></p>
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
                <h3 id="scheduled-title">By appointment <span class="status-pill">Premium</span></h3>
                <p id="schedule-info">Coming soon · Premium members will be able to schedule consultations with participating in-house doctors.</p>
                <button class="secondary care-action" type="button" disabled aria-describedby="schedule-info">
                    Schedule a Doctor <?= view('sinichi::components.icon', ['icon' => 'arrow'])->render() ?>
                </button>
                <a href="<?= e(route('premium')) ?>">About Premium</a>
            </section>
        </div>
    </section>
    <section class="history" aria-labelledby="history-title">
        <h2 class="section-title" id="history-title">Consultation History</h2>
        <?php foreach ($history ?? [] as $visit): ?>
            <div class="history-item">
                <div>
                    <h3><?= e($visit->doctor_name ?? 'Consultation request') ?></h3>
                    <p><?= e($visit->requested_at) ?> · <?= e(str_replace('_', ' ', $visit->status)) ?></p>
                    <a href="<?= e(route('consultations.show', $visit->id)) ?>"><?= $visit->status === 'completed' ? 'View billing and document drafts' : 'View consultation' ?></a>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (($history ?? collect())->isNotEmpty()): ?>
            <p><a href="<?= e(route('consultations.index')) ?>">View all consultations</a></p>
        <?php else: ?>
        <div class="empty-state">
            <span class="care-icon"><?= view('sinichi::components.icon', ['icon' => 'history'])->render() ?></span>
            <div>
                <h3>No consultations yet</h3>
                <p>Visit summaries and documents will appear here after your consultations.</p>
            </div>
        </div>
        <?php endif; ?>
    </section>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
