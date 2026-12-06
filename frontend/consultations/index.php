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
    <p class="intro"><?= $isDoctor ? 'Fictional workflow rehearsal only. No clinical care or real money movement.' : 'Private video consultations. Test mode only.' ?></p>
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
        <form class="fields request-form" method="post" action="<?= e(route('consultations.request')) ?>">
            <?= csrf_field() ?>
            <div>
                <label for="concern">Fictional consultation concern</label>
                <textarea id="concern" name="concern" maxlength="1200" placeholder="Describe how you are feeling..." required></textarea>
            </div>
            <div class="fee-summary">
                <strong>Self-pay amount: ₱<?= e(number_format($fee / 100, 2)) ?></strong>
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
    <?= view('sinichi::patients.consultation-history', compact('history'))->render() ?>
<?php else: ?>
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
<?php endif; ?>
<?php if ($isDoctor): ?><section class="history panel"><h2>Earnings</h2><?php if ($paid->enabled() || ($earnings['total'] ?? 0)): ?><div class="history-list"><?php foreach (['today' => 'Today', 'week' => 'This week', 'month' => 'This month', 'total' => 'Total recorded', 'pending' => 'Pending statement review', 'reviewed' => 'Statement reviewed'] as $key => $label): ?><div class="history-item"><strong><?= e($label) ?></strong><span>₱<?= e(number_format(($earnings[$key] ?? 0) / 100, 2)) ?></span></div><?php endforeach; ?></div><p class="hint">Sandbox accounting only. Statement review is not bank settlement. No actual payout.</p><?php else: ?><p>No earnings or payouts are created in the rehearsal.</p><?php endif; ?></section><?php endif; ?>
<script defer src="<?= e(asset('js/consultations.js')) ?>"></script>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
