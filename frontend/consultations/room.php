<?php
$pageTitle = $doctor ? 'Consultation workspace' : 'Consultation';
$videoEnabled = app(\App\Services\ConsultationVideo::class)->enabled() && in_array($row->status, ['in_room', 'ready'], true);
$videoAvailable = $videoEnabled || ($row->status === 'matched' && app(\App\Services\ConsultationVideo::class)->enabled());
$joined = $doctor ? $row->doctor_joined_at : $row->patient_joined_at;
$needsJoin = in_array($row->status, ['matched', 'in_room'], true) && ! $joined;
$pageShell = 'shell--workspace';
$pageSurface = 'workspace room-workspace';
$pageStyles = true;
ob_start();
?>
<h1 id="page-title"><?= e($pageTitle) ?></h1>
<p class="intro">Fictional rehearsal. <?= $videoAvailable ? 'Use fictional information only. No recording.' : 'Video and live medical care are not enabled.' ?></p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<p><a href="<?= e(route($doctor ? 'doctor.dashboard' : 'consultations.index')) ?>">Back to consultations</a></p>
<p class="status-pill" role="status" data-room-status="<?= e($row->status) ?>" data-status-url="<?= e(route('api.v1.consultations.status', $row->id)) ?>">Status: <?= e($row->status) ?></p>
<?php if (! $videoAvailable): ?>
<p>Reference: <?= e($row->reference) ?></p>
<p>Concern: <?= e($concern) ?></p>
<?php endif; ?>
<?php if (! $doctor && $row->status === 'awaiting_payment'): ?>
<section class="panel waiting-panel" <?= $payment?->state === 'awaiting_authorization' ? 'data-payment-watch' : '' ?> data-payment-url="<?= e(route('consultations.payment.refresh', $row->id)) ?>" data-payment-state="<?= e($payment?->state ?? '') ?>" data-checkout-available="<?= $payment?->encrypted_checkout ? 'yes' : 'no' ?>">
    <h2><?= $payment ? 'Confirming your payment' : 'Authorize consultation payment' ?></h2>
    <p>Sandbox amount: ₱<?= e(number_format($row->amount_minor / 100, 2)) ?>. No real money will move. Capture is requested only after successful completion.</p>
    <?php if ($payment?->state === 'awaiting_authorization'): ?>
        <div class="waiting-ring" aria-hidden="true"></div><p role="status" data-payment-message>Checking your payment automatically. Please do not start another payment.</p>
    <?php elseif ($payment): ?><p role="status">Payment status: <?= e(str_replace('_', ' ', $payment->state)) ?>. Contact support if the status remains uncertain.</p><?php endif; ?>
    <?php if (! $payment || ($payment->state === 'awaiting_authorization' && $payment->encrypted_checkout)): ?>
        <form method="post" class="fields" action="<?= e(route('consultations.payment.start', $row->id)) ?>"><?= csrf_field() ?><?php if ($savedCard ?? null): ?><input type="hidden" name="card_reference" value="<?= e($savedCard->reference) ?>"><fieldset><legend>Payment method</legend><label><input type="radio" name="method" value="saved" required> <?= e($savedCard->network) ?> ending <?= e($savedCard->last_four ?? '••••') ?></label><label><input type="radio" name="method" value="new" required checked> Use another card</label></fieldset><?php endif; ?><label><input type="checkbox" name="authorize" value="1" required> I authorize this sandbox amount.</label><button class="primary" type="submit"><?= $payment ? 'Continue secure checkout' : 'Authorize payment' ?></button></form>
    <?php endif; ?>
    <?php if ($payment): ?><details class="payment-help"><summary>Payment status help</summary><form method="post" action="<?= e(route('consultations.payment.refresh', $row->id)) ?>"><?= csrf_field() ?><button class="secondary" type="submit">Check payment status</button></form></details><?php endif; ?>
</section>
<?php endif; ?>
<?php if ($row->status === 'queued'): ?>
<section class="panel waiting-panel"><div class="waiting-ring" aria-hidden="true"></div><h2>Waiting for an available doctor</h2><p>We are checking availability. The request expires after five minutes if no doctor accepts.</p><p class="hint">Keep this page open. If your condition becomes an emergency, seek immediate in-person care.</p></section>
<?php endif; ?>
<?php if ($needsJoin && ! $videoAvailable): ?>
    <form method="post" action="<?= e(route('consultations.join', $row->id)) ?>"><?= csrf_field() ?>
        <label><input type="checkbox" name="consent" value="1" required> Join the fictional workspace rehearsal.</label>
        <button class="primary" type="submit">Join workspace</button>
    </form>
<?php endif; ?>
<div class="room-layout <?= $videoEnabled && $doctor ? 'room-layout--doctor' : '' ?>">
<?php if ($videoAvailable): ?>
    <section class="care panel video-panel" aria-labelledby="call-title" data-video-room data-role="<?= $doctor ? 'doctor' : 'patient' ?>"
        data-video-ready="<?= $videoEnabled ? 'yes' : 'no' ?>"
        data-connect="<?= e(route('consultations.video.connect', $row->id)) ?>"
        data-poll="<?= e(route('consultations.video.poll', $row->id)) ?>"
        data-signal="<?= e(route('consultations.video.signal', $row->id)) ?>"
        data-disconnect="<?= e(route('consultations.video.disconnect', $row->id)) ?>">
        <div class="call-heading">
            <h2 id="call-title">Video call</h2>
            <p class="call-status" role="status" aria-live="polite" data-video-status><?= $videoEnabled ? 'Ready to join.' : ($joined ? 'Waiting for the other participant…' : 'Ready when you are.') ?></p>
        </div>
        <div class="video-grid" aria-label="Call video">
            <div class="call-remote">
                <video data-remote-video autoplay playsinline aria-label="<?= $doctor ? 'Patient video' : 'Doctor video' ?>"></video>
                <div class="call-avatar" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="8" r="3.25"/><path d="M5 20v-1a7 7 0 0 1 14 0v1" stroke-linecap="round"/></svg>
                </div>
                <span class="call-name"><?= $doctor ? 'Patient' : 'Doctor' ?></span>
            </div>
            <div class="call-local" data-video-local-preview hidden>
                <video data-local-video autoplay muted playsinline aria-label="Your preview"></video>
                <span class="call-name">You</span>
                <span class="call-camera-off" data-video-camera-off hidden>Camera off</span>
            </div>
        </div>
        <div class="call-controls">
            <?php if ($needsJoin): ?>
                <form method="post" data-video-join action="<?= e(route('consultations.join', $row->id)) ?>">
                    <?= csrf_field() ?><input type="hidden" name="consent" value="1">
                    <button class="primary call-join" type="submit" aria-describedby="call-permissions">Join call</button>
                </form>
            <?php endif; ?>
            <button class="primary call-join" type="button" data-video-start aria-describedby="call-permissions" <?= $videoEnabled ? '' : 'hidden' ?>>Join call</button>
            <div class="call-active" data-video-controls hidden>
                <button class="call-control" type="button" data-video-mic aria-label="Mute microphone" disabled>
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="2.5" width="6" height="12" rx="3"/><path d="M5.5 10.5v1a6.5 6.5 0 0 0 13 0v-1M12 18v3.5m-3 0h6"/><path class="call-off-mark" d="m4 4 16 16"/></svg>
                    <span data-control-copy>Mute</span>
                </button>
                <button class="call-control" type="button" data-video-camera aria-label="Turn camera off" disabled>
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="12" height="12" rx="2"/><path d="m15 10 5-3v10l-5-3"/><path class="call-off-mark" d="m3 3 18 18"/></svg>
                    <span data-control-copy>Camera</span>
                </button>
                <button class="call-control" type="button" data-video-fullscreen aria-label="Expand video" hidden><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H3v5m13-5h5v5M3 16v5h5m13-5v5h-5"/></svg><span>Expand</span></button>
                <button class="call-control call-end" type="button" data-video-stop aria-label="End video" disabled>
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 15h4l1-3a13 13 0 0 1 8 0l1 3h4v-3c-4-4-14-4-18 0z"/></svg>
                    <span data-control-copy>End video</span>
                </button>
            </div>
            <button class="secondary call-audio" type="button" data-video-play hidden>Play call audio</button>
        </div>
        <p class="hint call-hint" id="call-permissions">By joining, you agree to enter this private call and allow camera and microphone access. Your browser will ask for permission. Ending video won’t end the consultation.</p>
    </section>
<?php endif; ?>
<div class="room-clinical" <?= $doctor && $row->status === 'in_room' ? 'data-clinical-tabs' : '' ?>>
<?php if ($videoAvailable): ?>
    <details class="call-details"><summary>Consultation details</summary>
        <p>Reference: <?= e($row->reference) ?></p>
        <p>Concern: <?= e($concern) ?></p>
    </details>
<?php endif; ?>
<?php if ($doctor && $row->status === 'in_room'): ?>
    <div class="clinical-nav" data-tab-list hidden aria-label="Clinical workspace">
        <button type="button" data-tab-target="clinical-profile">Medical profile</button>
        <button type="button" data-tab-target="clinical-notes">Notes</button>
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
        <?php foreach (\App\Models\ConsultationDocument::FIELDS as $kind => $fields): ?>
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
    <form class="fields" method="post" data-call-leave action="<?= e(route('consultations.leave', $row->id)) ?>"><?= csrf_field() ?>
        <label><input type="checkbox" name="confirm_leave" value="1" required> I understand leaving is not successful completion.</label>
        <button class="secondary" type="submit">Leave or cancel rehearsal</button>
    </form>
<?php endif; ?>
<?php if ($videoAvailable): ?>
    <p role="status" class="save-feedback" data-save-status></p>
    <script defer src="<?= e(asset('js/consultation-video.js')) ?>"></script>
<?php endif; ?>
</div></div>
<script defer src="<?= e(asset('js/consultations.js')) ?>"></script>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
