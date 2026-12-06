<?php
$pageTitle = 'Payment method';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace wizard';
ob_start();
?>
<p class="kicker">Payment preferences · Optional</p>
<h1 id="page-title">Save a card for faster care</h1>
<p class="intro">Save a supported debit or credit card so you don’t have to enter the details each time. Supported networks: <?= e(implode(', ', $cardNetworks)) ?>.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
$state = $preference->state ?? 'not_started';
?>
<div class="card-preview" aria-hidden="true"><strong>Sinichi</strong><span>•••• &nbsp; •••• &nbsp; •••• &nbsp; ••••</span><small><?= e(implode(' / ', $cardNetworks)) ?></small></div>
<section class="care panel">
    <h2>Secure card setup</h2><ul class="benefits"><?php foreach (["Faster checkout when you need prompt medical advice", "No consultation charge for saving a card", "Confirm every consultation payment"] as $benefit): ?><li><?= view('sinichi::components.icon', ['icon' => 'check'])->render() ?><?= e($benefit) ?></li><?php endforeach; ?></ul>
    <p>Your card details are entered on Xendit's secure page, not stored by Sinichi. Saving a card does not charge a consultation fee. Your bank may request verification or place a temporary verification hold.</p>
    <p>We will still ask you to confirm the price and authorize payment for each consultation. You may skip this step and add or remove a card later.</p>
    <p class="notice notice--caution">For a medical emergency, seek emergency care immediately instead of waiting for online payment or a doctor.</p>
    <?php if (! $available): ?>
        <p>Card linking is not available in this environment yet.</p>
    <?php elseif ($state === 'saved'): ?>
        <p role="status">Saved <?= e($preference->network) ?> <?= $preference->last_four ? 'ending in '.e($preference->last_four) : '' ?>.</p>
    <?php elseif ($state === 'pending'): ?>
        <p role="status">Waiting for secure card verification. Returning from checkout alone does not confirm a card.</p>
        <form method="post" action="<?= e(route('payment-methods.refresh')) ?>"><?= csrf_field() ?><button class="primary" type="submit">Check card status</button></form>
    <?php elseif ($state === 'creating'): ?>
        <p role="status">Card setup needs reconciliation. Contact support before starting another setup.</p>
    <?php elseif ($state === 'unsupported'): ?>
        <p role="status">This card network is not supported. Remove the linked card before adding a supported card.</p>
    <?php elseif ($state === 'removing'): ?>
        <p role="status">Card removal is awaiting provider confirmation.</p>
        <form method="post" action="<?= e(route('payment-methods.refresh')) ?>"><?= csrf_field() ?><button class="secondary" type="submit">Check removal status</button></form>
    <?php endif; ?>
    <?php if ($available && in_array($state, ['not_started','expired','removed','pending'], true)): ?>
        <p class="hint">Development test mode. Use Xendit test cards only.</p>
        <form class="fields" method="post" action="<?= e(route('payment-methods.start')) ?>">
            <?= csrf_field() ?>
            <label><input type="checkbox" name="consent" value="1" required> I agree to securely save a card with Xendit for future payments that I authorize.</label>
            <button class="primary" type="submit"><?= $state === 'pending' ? 'Continue card setup' : 'Add card' ?></button>
        </form>
    <?php endif; ?>
    <?php if ($available && in_array($state, ['saved','unsupported'], true)): ?>
        <form class="fields" method="post" action="<?= e(route('payment-methods.remove')) ?>">
            <?= csrf_field() ?>
            <label><input type="checkbox" name="confirm_remove" value="1" required> Remove this saved card from future payments.</label>
            <button class="secondary" type="submit">Remove card</button>
        </form>
    <?php endif; ?>
</section>
<form method="post" action="<?= e(route('payment-methods.skip')) ?>">
    <?= csrf_field() ?>
    <button class="secondary" type="submit"><?= $state === 'saved' ? 'Continue to dashboard' : 'Skip for now / return to dashboard' ?></button>
</form>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
