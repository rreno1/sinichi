<?php
$pageTitle = 'Consultation workspace';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace';
ob_start();
?>
<h1 id="page-title">Consultation workspace</h1>
<p class="intro">Fictional rehearsal. Video and live medical care are not enabled.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<p><a href="<?= e(route('consultations.index')) ?>">Back to consultations</a></p>
<p role="status" data-room-status="<?= e($row->status) ?>" data-status-url="<?= e(route('consultations.status', $row->id)) ?>">Status: <?= e($row->status) ?></p>
<p>Reference: <?= e($row->reference) ?></p>
<p>Concern: <?= e($concern) ?></p>
<?php if ($row->status === 'queued'): ?><p>Waiting for an available doctor. The request expires after five minutes.</p><?php endif; ?>
<?php if (in_array($row->status, ['matched','in_room'], true) && ! ($doctor ? $row->doctor_joined_at : $row->patient_joined_at)): ?>
    <form method="post" action="<?= e(route('consultations.join', $row->id)) ?>"><?= csrf_field() ?>
        <label><input type="checkbox" name="consent" value="1" required> Join the fictional workspace rehearsal.</label>
        <button class="primary" type="submit">Join workspace</button>
    </form>
<?php endif; ?>
<?php if ($doctor && $profile): ?>
    <section class="care"><h2>Saved patient profile</h2><dl class="profile-summary">
    <?php foreach ($profile as $key => $value): ?>
        <div><dt><?= e(str_replace('_', ' ', $key)) ?></dt><dd><?= e($value ?? 'Not provided') ?></dd></div>
    <?php endforeach; ?>
    </dl></section>
<?php endif; ?>
<?php if ($doctor && $row->status === 'in_room'): ?>
    <section class="care"><h2>SOAP clinical notes</h2>
        <form class="fields" method="post" action="<?= e(route('consultations.notes', $row->id)) ?>"><?= csrf_field() ?>
            <input type="hidden" name="revision" value="<?= e($revision) ?>">
            <?php foreach (['subjective','objective','assessment','plan'] as $key): ?>
                <label for="<?= e($key) ?>"><?= e(ucfirst($key)) ?></label><textarea id="<?= e($key) ?>" name="<?= e($key) ?>" maxlength="1500" <?= in_array($key,['assessment','plan'],true) ? 'required' : '' ?>><?= e($notes[$key] ?? '') ?></textarea>
            <?php endforeach; ?>
            <button class="primary" type="submit">Save clinical draft</button>
        </form>
    </section>
    <section class="care"><h2>Medical document drafts</h2>
        <form class="fields" method="post" action="<?= e(route('consultations.document', $row->id)) ?>"><?= csrf_field() ?>
            <label for="kind">Document type</label><select id="kind" name="kind"><?php foreach (\App\Services\ConsultationWorkflow::DOCUMENTS as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select>
            <label for="body">Fictional draft content</label><textarea id="body" name="body" maxlength="4000" required></textarea>
            <button class="primary" type="submit">Save document draft</button>
        </form>
    </section>
    <section class="care"><h2>Completion</h2>
        <p>Explain your findings and recommendations, ask if the patient has further questions, then ask them to confirm End Consultation.</p>
        <form method="post" action="<?= e(route('consultations.ready', $row->id)) ?>"><?= csrf_field() ?>
            <label><input type="checkbox" name="reviewed" value="1" required> I reviewed the saved notes and drafts.</label>
            <button class="primary" type="submit">Ready for completion</button>
        </form>
    </section>
<?php elseif (! $doctor && $row->status === 'ready'): ?>
    <form class="fields" method="post" action="<?= e(route('consultations.complete', $row->id)) ?>"><?= csrf_field() ?>
        <label><input type="checkbox" name="confirm_completion" value="1" required> I confirm that the fictional rehearsal is complete. No payment will be made.</label>
        <button class="primary" type="submit">End Consultation</button>
    </form>
<?php elseif ($doctor && $row->status === 'ready'): ?><p>Waiting for the patient to confirm completion.</p><?php endif; ?>
<?php if ($documents->isNotEmpty()): ?><section class="history"><h2>Document drafts — not valid medical documents</h2>
    <?php foreach ($documents as $document): ?><p><a target="_blank" rel="noopener" href="<?= e(route('consultations.document.show', [$row->id, $document->id])) ?>"><?= e(\App\Services\ConsultationWorkflow::DOCUMENTS[$document->kind]) ?></a></p><?php endforeach; ?>
</section><?php endif; ?>
<?php if ($row->status === 'completed'): ?><p>Billing: ₱0. No charge or payout occurred.</p><?php endif; ?>
<?php if (in_array($row->status, \App\Services\ConsultationWorkflow::ACTIVE, true)): ?>
    <form class="fields" method="post" action="<?= e(route('consultations.leave', $row->id)) ?>"><?= csrf_field() ?>
        <label><input type="checkbox" name="confirm_leave" value="1" required> I understand leaving is not successful completion.</label>
        <button class="secondary" type="submit">Leave or cancel rehearsal</button>
    </form>
<?php endif; ?>
<script defer src="<?= e(asset('js/consultations.js')) ?>"></script>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
