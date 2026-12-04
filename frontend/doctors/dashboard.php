<?php
$pageTitle = 'Doctor application';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace';
ob_start();
?>
    <div class="workspace-heading">
        <div>
            <p class="kicker">Doctor workspace</p>
            <h1 id="page-title">Doctor application</h1>
            <p class="intro">Your email is verified. Professional verification is required before you can consult.</p>
        </div>
    </div>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
    <section class="care" aria-labelledby="application-title">
        <h2 class="section-title" id="application-title">Application status</h2>
        <div class="empty-row">
            <div>
                <?php $reviewEnabled = config('pilot.doctor_review') && app()->environment('local', 'testing') && ! config('pilot.synthetic_only'); ?>
                <?php if ($application->status === 'pending_review'): ?>
                    <h3>Awaiting professional verification</h3>
                    <p>Target review time: 12–24 hours after submission. We will email you when the status changes.</p>
                <?php elseif ($application->status === 'approved'): ?>
                    <h3>Application approved</h3>
                    <?php if ($application->onboarded_at): ?>
                        <p>Orientation completed. Live consulting is not yet enabled.</p>
                    <?php elseif ($reviewEnabled && $application->license_expires_on >= now()->toDateString()): ?>
                        <a class="primary" href="<?= e(route('doctor.orientation')) ?>">Start orientation</a>
                    <?php else: ?>
                        <p>Contact the administrator for further instructions.</p>
                    <?php endif; ?>
                <?php elseif ($application->status === 'rejected'): ?>
                    <h3>Application not approved</h3>
                    <p>Contact the administrator for assistance.</p>
                <?php else: ?>
                    <h3>Professional verification required</h3>
                    <?php if ($reviewEnabled): ?>
                        <p>Development test only. Submit fictional evidence, never real credentials.</p>
                        <a class="primary" href="<?= e(route('doctor.credentials')) ?>">Submit credentials</a>
                    <?php else: ?>
                        <p>Credential submission is not enabled in this environment.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <section class="history" aria-labelledby="availability-title">
        <h2 class="section-title" id="availability-title">Consulting</h2>
        <?php if (app(\App\Services\ConsultationWorkflow::class)->enabled() && app(\App\Services\ConsultationWorkflow::class)->eligible(auth()->user())): ?>
            <a class="primary" href="<?= e(route('consultations.index')) ?>">Open consulting rehearsal</a>
        <?php else: ?>
            <p>Consultation access is locked until professional approval, onboarding and provider readiness.</p>
            <button class="primary" type="button" disabled>Start Consulting</button>
        <?php endif; ?>
    </section>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
