<?php
$pageTitle = 'Consultations';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace';
ob_start();
?>
<h1 id="page-title">Consultations</h1>
<p class="intro">Fictional workflow rehearsal only. No clinical care, video service, card authorization or money movement.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<?php if ($active): ?>
    <section class="care"><h2>Current request</h2><p><?= e($active->status) ?></p><a class="primary" href="<?= e(route('consultations.show', $active->id)) ?>">Open consultation workspace</a></section>
<?php endif; ?>
<?php if (auth()->user()->role === 'doctor'): ?>
    <section class="care">
        <h2>Availability</h2>
        <form method="post" action="<?= e(route('consultations.availability')) ?>">
            <?= csrf_field() ?>
            <button class="primary" type="submit" name="online" value="<?= $online ? '0' : '1' ?>"><?= $online ? 'End Consulting' : 'Start Consulting' ?></button>
        </form>
        <?php if ($online): ?>
            <p role="status" data-availability data-heartbeat="<?= e(route('consultations.heartbeat')) ?>" data-offer="<?= e($offer?->id ?? '') ?>">Available while this browser stays connected.</p>
        <?php endif; ?>
        <?php if ($offer && ! $active): ?>
            <section class="empty-row" role="alert"><div><h2>Incoming consultation request</h2><p>Reference <?= e($offer->reference) ?></p>
                <form method="post" action="<?= e(route('consultations.respond', $offer->id)) ?>"><?= csrf_field() ?>
                    <button class="primary" type="submit" name="accept" value="1">Accept</button>
                    <button class="secondary" type="submit" name="accept" value="0">Decline</button>
                </form>
            </div></section>
        <?php endif; ?>
    </section>
<?php elseif (! $active): ?>
    <section class="care"><h2>See a Doctor Now</h2>
        <p>For emergencies or severe symptoms, seek emergency care immediately. Do not wait in a consultation queue.</p>
        <form class="fields" method="post" action="<?= e(route('consultations.request')) ?>">
            <?= csrf_field() ?>
            <label for="concern">Fictional consultation concern</label><textarea id="concern" name="concern" maxlength="1200" required></textarea>
            <p>Rehearsal fee: ₱0. No card information is collected.</p>
            <?php foreach (['internet' => 'I have a stable internet connection.', 'power' => 'My device has sufficient charge or a reliable power supply.', 'privacy' => 'I am in a private, suitable environment.', 'non_emergency' => 'This is not an emergency.', 'fictional' => 'I will use fictional test information only.'] as $key => $label): ?>
                <label><input type="checkbox" name="<?= e($key) ?>" value="1" required> <?= e($label) ?></label>
            <?php endforeach; ?>
            <button class="primary" type="submit">Request rehearsal consultation</button>
        </form>
    </section>
<?php endif; ?>
<section class="history"><h2>Consultation history</h2>
    <?php foreach ($history as $item): ?>
        <p><a href="<?= e(route('consultations.show', $item->id)) ?>"><?= e($item->reference) ?></a> · <?= e($item->status) ?> · <?= e($item->requested_at) ?></p>
    <?php endforeach; ?>
    <?php if ($history->isEmpty()): ?><p>No consultations yet.</p><?php endif; ?>
    <?php if ($history->previousPageUrl()): ?><a href="<?= e($history->previousPageUrl()) ?>">Previous</a><?php endif; ?>
    <?php if ($history->nextPageUrl()): ?><a href="<?= e($history->nextPageUrl()) ?>">Next</a><?php endif; ?>
</section>
<?php if (auth()->user()->role === 'doctor'): ?><section class="history"><h2>Earnings</h2><p>No earnings or payouts are created in the rehearsal.</p></section><?php endif; ?>
<script defer src="<?= e(asset('js/consultations.js')) ?>"></script>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
