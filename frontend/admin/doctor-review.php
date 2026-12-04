<?php
$pageTitle = 'Review doctor application';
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
<a href="<?= e(route('admin.doctors')) ?>">Back to applications</a>
<section class="care panel"><h2><?= e($doctor->name) ?></h2>
<p>Status: <?= e($application->status) ?></p>
<dl class="profile-summary">
    <?php foreach ($profile as $key => $value): ?>
        <div><dt><?= e(ucfirst(str_replace('_', ' ', $key))) ?></dt><dd><?= e($value) ?></dd></div>
    <?php endforeach; ?>
</dl></section><section class="care panel">
<h2>Credential evidence</h2>
<p>Test files only. Downloads have not been malware-scanned. Do not open untrusted documents outside a sandbox.</p>
<?php foreach ($documents as $document): ?>
    <p><a href="<?= e(route('admin.doctors.evidence', [$doctor, $document->id])) ?>"><?= e(\App\Services\DoctorCredentials::DOCUMENTS[$document->kind]) ?></a></p>
<?php endforeach; ?>
</section>
<?php if ($application->status === 'pending_review'): ?><section class="care panel"><h2>Verification decision</h2>
    <form class="fields" method="post" action="<?= e(route('admin.doctors.decide', $doctor)) ?>">
        <?= csrf_field() ?>
        <p>Independently check the professional license using the PRC verification service. Approval requires all checks.</p>
        <?php foreach (['license_checked' => 'License validity independently checked', 'identity_checked' => 'Identity checked', 'documents_checked' => 'Qualifications and documents checked'] as $key => $label): ?>
            <label><input type="checkbox" name="<?= e($key) ?>" value="1"> <?= e($label) ?></label>
        <?php endforeach; ?>
        <div><label for="password">Confirm administrator password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
        <button class="primary" name="decision" value="approved" type="submit">Approve</button>
        <button class="secondary danger" name="decision" value="rejected" type="submit">Reject</button>
    </form></section>
<?php endif; ?>
<h2>Decision history</h2>
<?php foreach ($decisions as $decision): ?>
    <p><?= e($decision->decision) ?> · Reviewer #<?= e($decision->reviewer_id) ?> · <?= e($decision->created_at) ?></p>
<?php endforeach; ?>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
