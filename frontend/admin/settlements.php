<?php
$pageTitle = 'Payment reconciliation';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace';
ob_start();
?>
<p class="kicker">Operations · Sandbox</p>
<h1 id="page-title">Payment reconciliation</h1>
<p class="intro">Review test payment records and compare captured amounts with an external sandbox statement. Review is not proof of bank settlement and never transfers funds.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<p><a href="<?= e(route(auth()->user()->role === 'staff' ? 'staff.dashboard' : 'admin.doctors')) ?>">Back to dashboard</a></p>
<?php foreach ($payments as $payment): ?>
<section class="panel">
    <h2>Payment <?= e($payment->reference) ?></h2>
    <p class="status-pill"><?= e(str_replace('_', ' ', $payment->state)) ?></p>
    <p>Consultation: <?= e(str_replace('_', ' ', $payment->consultation_status)) ?></p>
    <p>Test gross amount: ₱<?= e(number_format($payment->amount_minor / 100, 2)) ?> · Doctor allocation: ₱<?= e(number_format(($payment->doctor_minor ?? 0) / 100, 2)) ?></p>
    <p>Last reconciliation: <?= e($payment->last_checked_at ?? 'Not checked') ?></p>
    <?php if ($payment->state === 'creating'): ?><p class="notice notice--caution">Session creation requires manual investigation. Do not retry blindly.</p><?php endif; ?>
    <?php if ($payment->earning_state === 'sandbox_pending_settlement'): ?>
        <details><summary>Record sandbox statement review</summary>
        <form class="fields" method="post" action="<?= e(route('admin.settlements.review', $payment->consultation_id)) ?>"><?= csrf_field() ?>
            <label for="ref-<?= e($payment->consultation_id) ?>">Statement reference (test only)</label><input id="ref-<?= e($payment->consultation_id) ?>" name="reference" maxlength="100" required>
            <label for="amount-<?= e($payment->consultation_id) ?>">Observed gross amount in centavos</label><input id="amount-<?= e($payment->consultation_id) ?>" type="number" name="observed_minor" min="1" max="10000000" required>
            <label for="pw-<?= e($payment->consultation_id) ?>">Confirm your password</label><input id="pw-<?= e($payment->consultation_id) ?>" type="password" name="password" autocomplete="current-password" required>
            <label><input type="checkbox" name="confirmed" value="1" required> I checked the external fictional statement. This does not verify bank settlement or issue a payout.</label>
            <button class="primary" type="submit">Record review</button>
        </form></details>
    <?php elseif ($payment->reviewed_at): ?><p>Sandbox statement reviewed <?= e($payment->reviewed_at) ?>. No payout.</p><?php endif; ?>
</section>
<?php endforeach; ?>
<?php if ($payments->isEmpty()): ?><div class="empty-state"><h3>No payment records</h3><p>Sandbox payments will appear here when configured.</p></div><?php endif; ?>
<div class="actions"><?php if ($payments->previousPageUrl()): ?><a class="secondary" href="<?= e($payments->previousPageUrl()) ?>">Previous</a><?php endif; ?><?php if ($payments->nextPageUrl()): ?><a class="secondary" href="<?= e($payments->nextPageUrl()) ?>">Next</a><?php endif; ?></div>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
