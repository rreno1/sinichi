<?php
$pageTitle = 'Consultation workspace';
$videoEnabled = app(\App\Services\ConsultationVideo::class)->enabled() && in_array($row->status, ['in_room', 'ready'], true);
$pageShell = 'shell--workspace';
$pageSurface = 'workspace room-workspace';
$pageStyles = true;
ob_start();
?>
<h1 id="page-title">Consultation workspace</h1>
<p class="intro">Fictional rehearsal. <?= $videoEnabled ? 'Private video testing is available; no real medical care.' : 'Video and live medical care are not enabled.' ?></p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<p><a href="<?= e(route($doctor ? 'doctor.dashboard' : 'consultations.index')) ?>">Back to consultations</a></p>
<p class="status-pill" role="status" data-room-status="<?= e($row->status) ?>" data-status-url="<?= e(route('consultations.status', $row->id)) ?>">Status: <?= e($row->status) ?></p>
<p>Reference: <?= e($row->reference) ?></p>
<p>Concern: <?= e($concern) ?></p>
<?php if (! $doctor && $row->status === 'awaiting_payment'): ?>
<section class="panel"><h2>Authorize consultation payment</h2><p>Sandbox amount: ₱<?= e(number_format($row->amount_minor / 100, 2)) ?>. No real money will move. Authorize on Xendit using test cards; capture is requested only after successful completion.</p>
    <?php if (! $payment || $payment->state === 'awaiting_authorization'): ?>
        <form method="post" class="fields" action="<?= e(route('consultations.payment.start', $row->id)) ?>"><?= csrf_field() ?><?php if ($savedCard ?? null): ?><fieldset><legend>Payment method</legend><label><input type="radio" name="method" value="saved" required> <?= e($savedCard->network) ?> ending <?= e($savedCard->last_four ?? '••••') ?></label><label><input type="radio" name="method" value="new" required checked> Use another card</label></fieldset><?php endif; ?><label><input type="checkbox" name="authorize" value="1" required> I authorize this sandbox amount.</label><button class="primary" type="submit"><?= $payment ? 'Continue secure checkout' : 'Authorize payment' ?></button></form>
    <?php endif; ?>
    <?php if ($payment): ?><p>Payment status: <?= e(str_replace('_', ' ', $payment->state)) ?></p><form method="post" action="<?= e(route('consultations.payment.refresh', $row->id)) ?>"><?= csrf_field() ?><button class="secondary" type="submit">Check payment status</button></form><?php endif; ?>
</section>
<?php endif; ?>
<?php if ($row->status === 'queued'): ?>
<section class="panel waiting-panel"><div class="waiting-ring" aria-hidden="true"></div><h2>Waiting for an available doctor</h2><p>We are checking availability. The request expires after five minutes if no doctor accepts.</p><p class="hint">Keep this page open. If your condition becomes an emergency, seek immediate in-person care.</p></section>
<?php endif; ?>
<?php if (in_array($row->status, ['matched','in_room'], true) && ! ($doctor ? $row->doctor_joined_at : $row->patient_joined_at)): ?>
    <form method="post" action="<?= e(route('consultations.join', $row->id)) ?>"><?= csrf_field() ?>
        <label><input type="checkbox" name="consent" value="1" required> Join the fictional workspace rehearsal.</label>
        <button class="primary" type="submit">Join workspace</button>
    </form>
<?php endif; ?>
<div class="room-layout <?= $videoEnabled && $doctor ? 'room-layout--doctor' : '' ?>">
<?php if ($videoEnabled): ?>
    <section class="care panel video-panel" data-video-room data-role="<?= $doctor ? 'doctor' : 'patient' ?>"
        data-connect="<?= e(route('consultations.video.connect', $row->id)) ?>"
        data-poll="<?= e(route('consultations.video.poll', $row->id)) ?>"
        data-signal="<?= e(route('consultations.video.signal', $row->id)) ?>"
        data-disconnect="<?= e(route('consultations.video.disconnect', $row->id)) ?>">
        <h2>Private video call</h2>
        <p role="status" data-video-status>Join when ready. Camera and microphone require your permission.</p>
        <div class="video-grid">
            <div><p>Other participant</p><video data-remote-video autoplay playsinline class="w-full"></video></div>
            <div><p>Your preview</p><video data-local-video autoplay muted playsinline class="w-full"></video></div>
        </div>
        <div class="form-actions">
            <button class="primary" type="button" data-video-start>Connect video</button>
            <button class="secondary" type="button" data-video-mic disabled>Mute microphone</button>
            <button class="secondary" type="button" data-video-camera disabled>Turn camera off</button>
            <button class="secondary" type="button" data-video-play>Enable remote audio</button>
            <button class="secondary" type="button" data-video-stop disabled>Disconnect video</button>
        </div>
        <p class="hint">No recording. Disconnecting video does not complete the consultation or charge a payment. Reconnect if the connection is interrupted.</p>
    </section>
<?php endif; ?>
<div class="room-clinical" <?= $doctor && $row->status === 'in_room' ? 'data-clinical-tabs' : '' ?>>
<?php if ($doctor && $row->status === 'in_room'): ?>
    <div class="clinical-nav" data-tab-list hidden aria-label="Clinical workspace">
        <button type="button" data-tab-target="clinical-notes">Notes</button>
        <button type="button" data-tab-target="clinical-profile">Profile</button>
        <button type="button" data-tab-target="clinical-documents">Documents</button>
        <button type="button" data-tab-target="clinical-completion">Finish</button>
    </div>
<?php endif; ?>
<?php if ($doctor && $profile): ?>
    <section class="care panel" id="clinical-profile" data-tab-panel><h2>Saved patient profile</h2><dl class="profile-summary">
    <?php foreach ($profile as $key => $value): ?>
        <div><dt><?= e(str_replace('_', ' ', $key)) ?></dt><dd><?= e($value ?? 'Not provided') ?></dd></div>
    <?php endforeach; ?>
    </dl></section>
<?php endif; ?>
<?php if ($doctor && $row->status === 'in_room'): ?>
    <section class="care panel" id="clinical-notes" data-tab-panel><h2>SOAP clinical notes</h2>
        <form class="fields" data-live-save="notes" method="post" action="<?= e(route('consultations.notes', $row->id)) ?>"><?= csrf_field() ?>
            <input type="hidden" name="revision" value="<?= e($revision) ?>">
            <?php foreach (['subjective','objective','assessment','plan'] as $key): ?>
                <label for="<?= e($key) ?>"><?= e(ucfirst($key)) ?></label><textarea id="<?= e($key) ?>" name="<?= e($key) ?>" maxlength="1500" <?= in_array($key,['assessment','plan'],true) ? 'required' : '' ?>><?= e($notes[$key] ?? '') ?></textarea>
            <?php endforeach; ?>
            <button class="primary" type="submit">Save clinical draft</button>
        </form>
    </section>
    <section class="care panel" id="clinical-documents" data-tab-panel><h2>Medical document drafts</h2>
        <p>Choose a document type and complete the appropriate clinical fields. All documents are fictional test drafts.</p>
        <?php foreach (\App\Services\ClinicalDocuments::FIELDS as $kind => $fields): ?>
            <details class="clinical-document-form">
                <summary><?= e(\App\Services\ConsultationWorkflow::DOCUMENTS[$kind]) ?></summary>
                <?= view('sinichi::consultations.document-form', ['kind' => $kind, 'consultationId' => $row->id])->render() ?>
            </details>
        <?php endforeach; ?>
    </section>
    <section class="care panel" id="clinical-completion" data-tab-panel><h2>Completion</h2>
        <p data-ready-message hidden>Ready for completion. Waiting for the patient to confirm.</p>
        <p>Explain your findings and recommendations, ask if the patient has further questions, then ask them to confirm End Consultation.</p>
        <form data-live-save="ready" method="post" action="<?= e(route('consultations.ready', $row->id)) ?>"><?= csrf_field() ?>
            <label><input type="checkbox" name="reviewed" value="1" required> I reviewed the saved notes and drafts.</label>
            <button class="primary" type="submit">Ready for completion</button>
        </form>
    </section>
<?php elseif (! $doctor && ($row->status === 'ready' || $videoEnabled)): ?>
    <form data-confirm-completion data-paid-rehearsal="<?= $row->amount_minor ? '1' : '0' ?>" data-patient-complete <?= $row->status !== 'ready' ? 'hidden' : '' ?> class="fields" method="post" action="<?= e(route('consultations.complete', $row->id)) ?>"><?= csrf_field() ?>
        <label><input type="checkbox" name="confirm_completion" value="1" required> I confirm that the fictional rehearsal is complete. <?= $row->amount_minor ? 'The authorized sandbox payment will be submitted for capture.' : 'No payment will be made.' ?></label>
        <button class="primary" type="submit">End Consultation</button>
    </form>
<?php elseif ($doctor && $row->status === 'ready'): ?><p>Waiting for the patient to confirm completion.</p><?php endif; ?>
<?php if ($documents->isNotEmpty() || ($videoEnabled && $doctor)): ?><section class="history panel" data-document-list><h2>Document drafts — not valid medical documents</h2>
    <?php foreach ($documents as $document): ?><p><a target="_blank" rel="noopener" href="<?= e(route('consultations.document.show', [$row->id, $document->id])) ?>"><?= e(\App\Services\ConsultationWorkflow::DOCUMENTS[$document->kind]) ?> · v<?= e($document->version) ?></a> · <a target="_blank" rel="noopener" href="<?= e(route('consultations.document.pdf', [$row->id, $document->id])) ?>">Open PDF</a></p><?php endforeach; ?>
</section><?php endif; ?>
<?php if ($row->status === 'completed'): ?><section class="panel"><h2>Billing</h2><?php if ($row->amount_minor): ?><p>Sandbox billing: ₱<?= e(number_format($row->amount_minor / 100, 2)) ?> · <?= e(str_replace('_', ' ', $row->payment_status)) ?></p><p>Self-pay consultation. No real money or payout.</p><?php else: ?><p>Billing: ₱0. No charge or payout occurred.</p><?php endif; ?></section><?php endif; ?>
<?php if (in_array($row->status, \App\Services\ConsultationWorkflow::ACTIVE, true)): ?>
    <form class="fields" method="post" action="<?= e(route('consultations.leave', $row->id)) ?>"><?= csrf_field() ?>
        <label><input type="checkbox" name="confirm_leave" value="1" required> I understand leaving is not successful completion.</label>
        <button class="secondary" type="submit">Leave or cancel rehearsal</button>
    </form>
<?php endif; ?>
<?php if ($videoEnabled): ?>
    <p role="status" class="save-feedback" data-save-status></p>
    <script defer src="<?= e(asset('js/consultation-video.js')) ?>"></script>
<?php endif; ?>
</div></div>
<script defer src="<?= e(asset('js/consultations.js')) ?>"></script>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
