<?php
$pageTitle = $isDoctor ? 'Doctor dashboard' : 'Consultations';
$pageShell = 'shell--workspace shell--focused';
$pageSurface = $isDoctor ? 'workspace doctor-home' : 'workspace request-workspace';
ob_start();
?>
<?php if (! $isDoctor): ?><a class="back-link" href="<?= e(route('dashboard')) ?>">‹ Back to home</a><?php endif; ?>
<h1 id="page-title"><?= $isDoctor ? 'Doctor Dashboard' : 'See a Doctor Now' ?></h1>
<p class="hint rehearsal-copy">Fictional test mode only. No real medical care or money movement.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<?php if ($isDoctor): ?>
    <section class="care availability-section" aria-label="Consultation availability">
        <div class="availability-heading"><div>
            <p class="status-pill" data-state="<?= $online ? 'online' : 'offline' ?>"><?= $active ? 'In consultation' : ($online ? 'Available' : ($wantsConsulting ? 'Connection paused' : 'You are offline')) ?></p>
        </div>
        <?php if (! $online && ! $active): ?><p class="hint">Start consulting when you are ready.</p><?php endif; ?>
        <div class="actions availability-actions">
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
    <section class="care request-section" aria-label="Consultation request">
        <p class="notice notice--caution">For emergencies or severe symptoms, seek emergency care immediately. Do not wait in a consultation queue.</p>
        <form class="fields request-form" method="post" action="<?= e(route('consultations.request')) ?>">
            <?= csrf_field() ?>
            <div>
                <label for="concern">What is your medical concern? <span class="hint">(fictional test information only)</span></label>
                <textarea id="concern" name="concern" maxlength="1200" placeholder="Describe how you are feeling..." required></textarea>
            </div>
            <div class="fee-summary">
                <div class="fee-line"><span>Consultation fee</span><strong>₱<?= e(number_format($fee / 100, 2)) ?></strong></div>
                <input type="hidden" name="accepted_fee" value="<?= e($fee) ?>">
                <?php if ($fee): ?>
                    <p class="hint">Test cards only. Payment is authorized now and captured only after successful completion.</p>
                <?php else: ?><p class="hint">No card information is collected. No money will be charged.</p><?php endif; ?>
            </div>
            <?php if ($fee): ?>
                <fieldset class="payment-choice request-step"><legend>Payment method</legend>
                    <?php if ($savedCard ?? null): ?>
                        <input type="hidden" name="card_reference" value="<?= e($savedCard->reference) ?>">
                        <label><input type="radio" name="method" value="saved" required checked> <?= e($savedCard->network) ?> ending <?= e($savedCard->last_four ?? '••••') ?></label>
                        <label><input type="radio" name="method" value="new" required> Use another card</label>
                    <?php else: ?>
                        <input type="hidden" name="method" value="new">
                        <p>Visa or Mastercard · secure Xendit checkout</p>
                    <?php endif; ?>
                </fieldset>
            <?php endif; ?>
            <label class="readiness-confirm"><input type="checkbox" name="readiness" value="1" required> <span>I confirm this is not an emergency, I have a stable internet connection, sufficient battery or power, and a private space. I will use fictional test information only.</span></label>
            <div class="actions">
                <?php if ($fee): ?><button class="primary" type="submit" name="authorize" value="1">Authorize &amp; Find a Doctor</button>
                <?php else: ?><button class="primary" type="submit">Find a Doctor</button><?php endif; ?>
            </div>
        </form>
    </section>
<?php endif; ?>
<?php if (! $isDoctor): ?>
    <?php if ($history && $history->total() > 0): ?><?= view('sinichi::patients.consultation-history', compact('history'))->render() ?><?php endif; ?>
<?php else: ?>
<section class="earnings-summary" aria-label="Earnings">
    <div class="fee-line"><span>Today's earnings</span><strong>₱<?= e(number_format(($earnings['today'] ?? 0) / 100, 2)) ?></strong></div>
    <details class="earnings-details"><summary>View earnings details</summary>
    <?php if ($paidEnabled || ($earnings['total'] ?? 0)): ?>
        <?php foreach (['week' => 'This week', 'month' => 'This month', 'total' => 'Total recorded', 'pending' => 'Pending statement review', 'reviewed' => 'Statement reviewed'] as $key => $label): ?>
            <div class="fee-line"><span><?= e($label) ?></span><strong>₱<?= e(number_format(($earnings[$key] ?? 0) / 100, 2)) ?></strong></div>
        <?php endforeach; ?>
        <p class="hint">Sandbox accounting only. Statement review is not bank settlement. No actual payout.</p>
    <?php else: ?><p class="hint">No earnings or payouts are created in the rehearsal.</p><?php endif; ?>
    </details>
</section>
<section class="history"><h2>Consultation History</h2>
    <div class="history-list">
    <?php foreach ($history as $item): ?>
        <article class="history-item"><div><strong>Consultation</strong><p><?= e($item->requested_at) ?></p><p>Ref: <?= e($item->reference) ?></p></div><span class="status-pill" data-state="<?= e($item->status) ?>"><?= e(str_replace('_', ' ', $item->status)) ?></span><a class="secondary" href="<?= e(route('consultations.show', $item->id)) ?>">View record</a></article>
    <?php endforeach; ?>
    <?php if ($history->isEmpty()): ?><div class="empty-state"><p>No consultation records yet.</p></div><?php endif; ?>
    </div>
    <div class="actions"><?php if ($history->previousPageUrl()): ?><a class="secondary" href="<?= e($history->previousPageUrl()) ?>">Previous</a><?php endif; ?>
    <?php if ($history->nextPageUrl()): ?><a class="secondary" href="<?= e($history->nextPageUrl()) ?>">Next</a><?php endif; ?></div>
</section>
<?php endif; ?>
<script defer src="<?= e(asset('js/consultations.js')) ?>"></script>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
