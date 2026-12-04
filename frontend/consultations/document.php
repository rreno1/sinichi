<?php
$pageTitle = 'Medical document draft';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace';
ob_start();
?>
<h1 id="page-title"><?= e(\App\Services\ConsultationWorkflow::DOCUMENTS[$draft->kind]) ?></h1>
<p class="intro">Fictional test draft — not for medical use, not signed, not a prescription or certificate.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<p>Consultation reference: <?= e($row->reference) ?></p>
<p>Document reference: <?= e($draft->document_reference ?? $draft->id) ?> · Version <?= e($draft->version) ?></p>
<p>Created: <?= e($draft->created_at) ?></p>
<?php if ($superseded): ?><p role="status">Superseded — a newer version exists. Return to the consultation for the latest draft.</p><?php endif; ?>
<?php if ($draft->supersedes_id): ?><p><a href="<?= e(route('consultations.document.show', [$row->id, $draft->supersedes_id])) ?>">View previous version</a></p><?php endif; ?>
<dl class="profile-summary">
    <?php foreach (['patient' => 'Patient', 'birth_date' => 'Birth date', 'doctor' => 'Doctor', 'license' => 'PRC license (test)', 'specialty' => 'Specialty', 'address' => 'Practice address', 'amendment_reason' => 'Amendment reason'] as $key => $label): ?>
        <?php if (filled($payload[$key] ?? null)): ?><div><dt><?= e($label) ?></dt><dd><?= e($payload[$key]) ?></dd></div><?php endif; ?>
    <?php endforeach; ?>
    <?php foreach ($labels as $key => $label): ?><div><dt><?= e($label) ?></dt><dd><?= nl2br(e($payload['fields'][$key] ?? '')) ?></dd></div><?php endforeach; ?>
</dl>
<p><a class="primary" href="<?= e(route('consultations.document.pdf', [$row->id, $draft->id])) ?>" target="_blank" rel="noopener">Open PDF</a></p>
<?php if (auth()->user()->role === 'doctor' && $row->status === 'in_room' && $draft->format === 'structured_v1' && ! $superseded): ?>
    <details><summary>Amend draft</summary>
        <?= view('sinichi::consultations.document-form', ['kind' => $draft->kind, 'consultationId' => $row->id, 'existing' => $payload['fields'], 'supersedes' => $draft->id])->render() ?>
    </details>
<?php endif; ?>
<p><a href="<?= e(route('consultations.show', $row->id)) ?>">Back to consultation</a></p>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
