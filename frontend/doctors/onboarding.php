<?php
$pageTitle = 'Doctor orientation';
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
<form class="fields" method="post" action="<?= e(route('doctor.orientation.store')) ?>">
    <?= csrf_field() ?>
    <h2>Using Sinichi</h2>
    <p>Start Consulting will make you available for requests. Accept only one consultation at a time. End Consulting stops new requests. These controls are not active yet.</p>
    <label><input type="checkbox" name="orientation" value="1" required> I understand the availability and matching workflow.</label>
    <h2>Patient privacy and safety</h2>
    <p>Only access assigned patients, keep records confidential, and direct emergencies to in-person care. Use a private, reliable connection.</p>
    <label><input type="checkbox" name="privacy" value="1" required> I understand these responsibilities.</label>
    <h2>Completing consultations</h2>
    <p>Finalize clinical notes, explain recommendations and ask the patient to confirm successful completion. Disconnection alone does not trigger payment.</p>
    <label><input type="checkbox" name="completion" value="1" required> I understand the completion workflow.</label>
    <button class="primary" type="submit">Complete orientation</button>
</form>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
