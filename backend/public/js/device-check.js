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
