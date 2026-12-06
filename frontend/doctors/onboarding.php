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
    <h2>1. Using Agac Telecare</h2>
    <p>Start Consulting will make you available for requests. Accept only one consultation at a time. End Consulting stops new requests. Availability controls appear when the consultation rehearsal is enabled.</p>
    <label><input type="checkbox" name="orientation" value="1" required> I understand the availability and matching workflow.</label>
    <h2>2. Patient privacy and safety</h2>
    <p>Only access assigned patients, keep records confidential, and direct emergencies to in-person care. Use a private, reliable connection.</p>
    <label><input type="checkbox" name="privacy" value="1" required> I understand these responsibilities.</label>
    <h2>3. Technical readiness</h2>
    <p>Test your camera and microphone locally. Nothing is transmitted or recorded. This is a device check, not proof of video-call quality.</p>
    <div data-device-check>
        <video class="w-full" data-preview autoplay muted playsinline hidden></video>
        <p data-device-status role="status">Not tested.</p>
        <button class="secondary" type="button" data-device-start>Test camera and microphone</button>
        <button class="secondary" type="button" data-device-stop>Stop test</button>
        <button class="secondary" type="button" data-network-test data-health-url="<?= e(url('/up')) ?>">Check server connection</button>
        <button class="secondary" type="button" data-speaker-test>Play test tone</button>
    </div>
    <p class="hint">Before real consultations, confirm that your image, audio and connection work reliably.</p>
    <h2>4. Completing consultations</h2>
    <p>Finalize clinical notes, explain recommendations and ask the patient to confirm successful completion. Disconnection alone does not trigger payment.</p>
    <label><input type="checkbox" name="completion" value="1" required> I understand the completion workflow.</label>
    <button class="primary" type="submit">Complete orientation</button>
</form>
<script defer src="<?= e(asset('js/device-check.js')) ?>"></script>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
