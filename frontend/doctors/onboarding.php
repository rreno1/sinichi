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
    <h2>1. Using Sinichi</h2>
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
<script nonce="<?= e(request()->attributes->get('scriptNonce')) ?>">
(() => {
    const root = document.querySelector('[data-device-check]');
    if (!root) return;
    const preview = root.querySelector('[data-preview]');
    const status = root.querySelector('[data-device-status]');
    const feedback = (text, kind) => {
        status.textContent = text;
        window.agacToast?.(text, kind, 'device-check');
    };
    let stream;
    let audio;
    let generation = 0;
    function stop() {
        generation++;
        stream?.getTracks().forEach(track => track.stop());
        stream = undefined;
        preview.srcObject = null;
        preview.hidden = true;
        status.textContent = 'Camera and microphone stopped.';
    }
    root.querySelector('[data-device-start]').addEventListener('click', async () => {
        stop();
        const attempt = generation;
        if (!navigator.mediaDevices?.getUserMedia) {
            feedback('Camera and microphone require a supported browser and secure connection.', 'error');
            return;
        }
        try {
            const next = await navigator.mediaDevices.getUserMedia({video: true, audio: true});
            if (attempt !== generation) { next.getTracks().forEach(track => track.stop()); return; }
            stream = next;
            preview.srcObject = stream;
            preview.hidden = false;
            feedback('Camera and microphone access granted. Confirm that the image is visible; use the speaker test separately.', 'success');
        } catch {
            feedback('Device access unavailable. Check permissions and connected devices.', 'error');
        }
    });
    root.querySelector('[data-device-stop]').addEventListener('click', stop);
    root.querySelector('[data-network-test]').addEventListener('click', async event => {
        const started = performance.now();
        try {
            const result = await fetch(event.currentTarget.dataset.healthUrl, {cache: 'no-store', signal: AbortSignal.timeout(5000)});
            if (!result.ok) throw Error();
            feedback('Server reachable (' + Math.round(performance.now() - started) + ' ms round trip). This does not measure video bandwidth.', 'success');
        } catch { feedback('Server connection check failed.', 'error'); }
    });
    root.querySelector('[data-speaker-test]').addEventListener('click', async () => {
        try {
            audio ??= new AudioContext();
            await audio.resume();
            const tone = audio.createOscillator();
            const gain = audio.createGain();
            gain.gain.value = 0.04;
            tone.frequency.value = 440;
            tone.connect(gain).connect(audio.destination);
            tone.start();
            tone.stop(audio.currentTime + 0.5);
            feedback('Test tone played. Confirm that you heard it.', 'success');
        } catch { feedback('Speaker test unavailable.', 'error'); }
    });
    window.addEventListener('pagehide', stop);
})();
</script>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
