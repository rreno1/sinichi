<?php
$pageTitle = 'Professional credentials';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace wizard';
ob_start();
?>
<h1 id="page-title"><?= e($pageTitle) ?></h1>
<p class="intro">Development test only. Use fictional information and documents.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<form class="fields w-full" method="post" enctype="multipart/form-data" action="<?= e(route('doctor.credentials.store')) ?>">
    <?= csrf_field() ?>
    <p>Enter your professional information and attach each required document as a PDF, at most 1 MB each.</p>
    <?php foreach (['license_number' => ['PRC license number', 'text'], 'license_expires_on' => ['License expiry date', 'date'], 'specialty' => ['Specialty or general practice', 'text'], 'practice_address' => ['Professional address', 'text'], 'phone' => ['Contact number', 'tel'], 'years_practicing' => ['Years in practice', 'number']] as $key => [$label, $type]): ?>
        <div><label for="<?= e($key) ?>"><?= e($label) ?></label><input id="<?= e($key) ?>" name="<?= e($key) ?>" type="<?= e($type) ?>" required></div>
    <?php endforeach; ?>
    <?php foreach ($documents as $kind => $label): ?>
        <div><label for="evidence_<?= e($kind) ?>"><?= e($label) ?></label><input type="file" id="evidence_<?= e($kind) ?>" name="evidence_<?= e($kind) ?>" accept=".pdf,application/pdf" <?= in_array($kind, $required, true) ? 'required' : '' ?>></div>
    <?php endforeach; ?>
    <label><input type="checkbox" name="attestation" value="1" required> I confirm this application is accurate and contains fictional test evidence only.</label>
    <button class="primary" type="submit">Submit for review</button>
</form>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
