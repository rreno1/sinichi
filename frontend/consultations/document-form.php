<?php
// $kind, $consultationId and optional $existing/$supersedes are supplied by the parent.
$existing = $existing ?? [];
$supersedes = $supersedes ?? null;
?>
<form class="fields" data-live-save="document" method="post" action="<?= e(route('consultations.clinical-document.store', $consultationId)) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="kind" value="<?= e($kind) ?>">
    <?php if ($supersedes): ?><input type="hidden" name="supersedes" value="<?= e($supersedes) ?>"><?php endif; ?>
    <?php foreach (\App\Models\ConsultationDocument::FIELDS[$kind] as $field => $label): ?>
        <label for="<?= e($kind.'-'.$field) ?>"><?= e($label) ?></label>
        <textarea id="<?= e($kind.'-'.$field) ?>" name="fields[<?= e($field) ?>]" maxlength="800" required><?= e($existing[$field] ?? '') ?></textarea>
    <?php endforeach; ?>
    <?php if ($supersedes): ?>
        <label for="amendment-reason">Reason for amendment</label>
        <textarea id="amendment-reason" name="reason" maxlength="500" required></textarea>
    <?php endif; ?>
    <?php if ($kind === 'prescription'): ?><p class="hint">One medication per draft. Use generic names and separate restricted medications as required. Fictional test content only; no dispensing.</p><?php endif; ?>
    <label for="<?= e($kind.'-password') ?>">Confirm doctor password</label>
    <input id="<?= e($kind.'-password') ?>" type="password" name="password" autocomplete="current-password" required>
    <label><input name="reviewed" type="checkbox" value="1" required> I reviewed this fictional draft. It is not a signed or valid medical document.</label>
    <button class="primary" type="submit"><?= $supersedes ? 'Save new version' : 'Save reviewed draft' ?></button>
</form>
