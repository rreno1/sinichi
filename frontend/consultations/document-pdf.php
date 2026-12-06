<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Agac Telecare test document</title>
<style>
@page { margin: 38pt 42pt; }
body { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; color: #18352b; line-height: 1.45; overflow-wrap: break-word; }
h1 { font-size: 19pt; margin: 12pt 0; }
h2 { font-size: 11pt; margin: 12pt 0 3pt; color: #075a46; page-break-after: avoid; }
p { margin: 0 0 6pt; }
.warning { border: 2px solid #9f2d2d; background: #fff3f3; color: #9f2d2d; padding: 10pt; font-weight: bold; }
.meta { border-bottom: 1px solid #a9c5bc; padding-bottom: 12pt; }
.brand { font-size: 17pt; font-weight: bold; color: #075a46; }
.footer { margin-top: 20pt; padding-top: 8pt; border-top: 1px solid #a9c5bc; font-size: 9pt; }
</style></head>
<body>
<div class="brand">Agac Telecare</div>
<p class="warning">FICTIONAL TEST DRAFT — NOT VALID FOR MEDICAL USE OR DISPENSING. UNSIGNED.</p>
<h1><?= e(\App\Services\ConsultationWorkflow::DOCUMENTS[$draft->kind]) ?></h1>
<div class="meta">
    <p>Document: <?= e($draft->document_reference ?? $draft->id) ?> · Version <?= e($draft->version) ?></p>
    <p>Consultation: <?= e($row->reference) ?></p>
    <p>Created: <?= e($draft->created_at) ?></p>
    <?php if ($superseded): ?><p class="warning">SUPERSEDED — a newer version exists.</p><?php endif; ?>
    <?php foreach (['patient' => 'Patient', 'birth_date' => 'Birth date', 'doctor' => 'Doctor', 'license' => 'PRC license (test)', 'specialty' => 'Specialty', 'address' => 'Practice address', 'amendment_reason' => 'Amendment reason'] as $key => $label): ?>
        <?php if (filled($payload[$key] ?? null)): ?><p><?= e($label) ?>: <?= e($payload[$key]) ?></p><?php endif; ?>
    <?php endforeach; ?>
</div>
<?php foreach ($labels as $key => $label): ?>
    <h2><?= e($label) ?></h2>
    <p><?= nl2br(e($payload['fields'][$key] ?? '')) ?></p>
<?php endforeach; ?>
<p class="footer">Confidential test data. This draft has no valid physician digital signature. It must not be submitted to a pharmacy, employer, insurer or other institution as a real clinical document.</p>
</body></html>
