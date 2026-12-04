<?php
$isDoctor = auth()->user()->role === 'doctor';
$paid = app(\App\Services\Payments\PaidConsultations::class);
$fee = $paid->enabled() ? $paid->fee() : 0;
$pageTitle = $isDoctor ? 'Doctor dashboard' : 'Consultations';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace';
ob_start();
?>
<div class="workspace-heading"><div>
    <p class="kicker"><?= $isDoctor ? 'Doctor workspace' : 'Patient workspace' ?></p>
    <h1 id="page-title"><?= $isDoctor ? 'Dashboard' : 'Consultations' ?></h1>
    <p class="intro">Fictional workflow rehearsal only. No clinical care or real money movement.</p>
</div></div>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<?php if ($isDoctor): ?>
    <section class="care panel">
        <div class="workspace-heading"><div>
            <h2>Availability</h2>
            <p class="status-pill" data-state="<?= $online ? 'online' : 'offline' ?>"><?= $active ? 'In consultation' : ($online ? 'Available' : ($wantsConsulting ? 'Connection paused' : 'Offline')) ?></p>
        </div>
        <div class="actions">
            <?php if (! $online): ?><form method="post" action="<?= e(route('consultations.availability')) ?>"><?= csrf_field() ?><button class="primary" type="submit" name="online" value="1"><?= $wantsConsulting ? 'Resume Consulting' : 'Start Consulting' ?></button></form><?php endif; ?>
            <?php if ($online || $wantsConsulting): ?><form method="post" action="<?= e(route('consultations.availability')) ?>"><?= csrf_field() ?><button class="secondary" type="submit" name="online" value="0">End Consulting</button></form><?php endif; ?>
        </div></div>
        <?php if ($online): ?>
            <p role="status" data-availability data-heartbeat="<?= e(route('consultations.heartbeat')) ?>" data-offer="<?= e($offer?->id ?? '') ?>">Available while this browser stays connected.</p>
        <?php else: ?><p class="hint">Start consulting to receive requests. Ending availability does not end an active consultation.</p><?php endif; ?>
        <?php if ($offer && ! $active): ?>
            <section class="panel incoming-card" data-incoming-card aria-labelledby="incoming-title">
                <p class="kicker">New request</p><h2 id="incoming-title">Incoming consultation request</h2>
                <p>Reference <?= e($offer->reference) ?></p><p>Accept to enter the consultation workspace, or decline to pass this request to another doctor.</p>
                <form class="actions" method="post" action="<?= e(route('consultations.respond', $offer->id)) ?>"><?= csrf_field() ?>
                    <button class="primary" type="submit" name="accept" value="1">Accept</button>
                    <button class="secondary" type="submit" name="accept" value="0">Decline</button>
                </form>
            </section>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php if ($active): ?>
    <section class="care panel"><h2>Current consultation</h2><p class="status-pill"><?= e(str_replace('_', ' ', $active->status)) ?></p><p><a class="primary" href="<?= e(route('consultations.show', $active->id)) ?>">Open consultation workspace</a></p></section>
<?php elseif (! $isDoctor): ?>
    <section class="care panel"><h2>See a Doctor Now</h2>
        <p class="notice notice--caution">For emergencies or severe symptoms, seek emergency care immediately. Do not wait in a consultation queue.</p>
        <form class="fields" data-request-steps method="post" action="<?= e(route('consultations.request')) ?>">
            <?= csrf_field() ?>
            <p class="step-progress" data-step-progress hidden></p>
            <fieldset class="request-step" data-request-step><legend>1. Reason for consultation</legend>
                <label for="concern">Fictional consultation concern</label><textarea id="concern" name="concern" maxlength="1200" required></textarea>
            </fieldset>
            <fieldset class="request-step" data-request-step><legend>2. Prepare for your consultation</legend>
                <div class="fields">
                <?php foreach (['internet' => 'I have a stable internet connection.', 'power' => 'My device has sufficient charge or a reliable power supply.', 'privacy' => 'I am in a private, suitable environment.', 'non_emergency' => 'This is not an emergency.', 'fictional' => 'I will use fictional test information only.'] as $key => $label): ?>
                    <label><input type="checkbox" name="<?= e($key) ?>" value="1" required> <?= e($label) ?></label>
                <?php endforeach; ?>
                </div>
            </fieldset>
            <fieldset class="request-step" data-request-step><legend>3. Review and request</legend>
                <div class="notice"><strong>Rehearsal fee: ₱<?= e(number_format($fee / 100, 2)) ?></strong>
                <?php if ($fee): ?><p>Test mode only. Authorize the displayed amount on Xendit's secure checkout before joining the queue. Use test cards only.</p><?php else: ?><p>No card information is collected. No money will be charged.</p><?php endif; ?></div>
                <p>PhilHealth deduction: ₱0.00 — no verified coverage is available. Self-pay amount: ₱<?= e(number_format($fee / 100, 2)) ?>.</p>
                <input type="hidden" name="accepted_fee" value="<?= e($fee) ?>">
            </fieldset>
            <div class="actions"><button class="secondary" type="button" data-step-back hidden>Back</button><button class="primary" type="button" data-step-next hidden>Continue</button><button class="primary" type="submit" data-step-submit>Request rehearsal consultation</button></div>
        </form>
    </section>
<?php endif; ?>
<section class="history"><h2>Consultation history</h2>
    <div class="history-list">
    <?php foreach ($history as $item): ?>
        <article class="history-item"><div><strong>Consultation</strong><p><?= e($item->requested_at) ?></p><p>Ref: <?= e($item->reference) ?></p></div><span class="status-pill" data-state="<?= e($item->status) ?>"><?= e(str_replace('_', ' ', $item->status)) ?></span><a class="secondary" href="<?= e(route('consultations.show', $item->id)) ?>">View record</a></article>
    <?php endforeach; ?>
    <?php if ($history->isEmpty()): ?><div class="empty-state"><h3>No consultations yet</h3><p>Completed visits and document drafts will appear here.</p></div><?php endif; ?>
    </div>
    <div class="actions"><?php if ($history->previousPageUrl()): ?><a class="secondary" href="<?= e($history->previousPageUrl()) ?>">Previous</a><?php endif; ?>
    <?php if ($history->nextPageUrl()): ?><a class="secondary" href="<?= e($history->nextPageUrl()) ?>">Next</a><?php endif; ?></div>
</section>
<?php if ($isDoctor): ?><section class="history panel"><h2>Earnings</h2><?php if ($paid->enabled() || ($earnings['total'] ?? 0)): ?><div class="history-list"><?php foreach (['today' => 'Today', 'week' => 'This week', 'month' => 'This month', 'total' => 'Total recorded', 'pending' => 'Pending statement review', 'reviewed' => 'Statement reviewed'] as $key => $label): ?><div class="history-item"><strong><?= e($label) ?></strong><span>₱<?= e(number_format(($earnings[$key] ?? 0) / 100, 2)) ?></span></div><?php endforeach; ?></div><p class="hint">Sandbox accounting only. Statement review is not bank settlement. No actual payout.</p><?php else: ?><p>No earnings or payouts are created in the rehearsal.</p><?php endif; ?></section><?php endif; ?>
<script defer src="<?= e(asset('js/consultations.js')) ?>"></script>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
