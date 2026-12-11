(() => {
    'use strict';
    const root = document.querySelector('[data-video-room]');
    if (!root) return;
    const csrf = document.querySelector('input[name="_token"]')?.value;
    const client = Array.from(crypto.getRandomValues(new Uint8Array(32)), n => n.toString(16).padStart(2, '0')).join('');
    const local = root.querySelector('[data-local-video]');
    const remote = root.querySelector('[data-remote-video]');
    const message = root.querySelector('[data-video-status]');
    const notify = (message, kind, key) => window.agacToast?.(message, kind, key);
    const startButton = root.querySelector('[data-video-start]');
    const stopButton = root.querySelector('[data-video-stop]');
    const mic = root.querySelector('[data-video-mic]');
    const camera = root.querySelector('[data-video-camera]');
    const role = root.dataset.role;
    const joinForm = root.querySelector('[data-video-join]');
    const controls = root.querySelector('[data-video-controls]');
    const localPreview = root.querySelector('[data-video-local-preview]');
    const cameraOff = root.querySelector('[data-video-camera-off]');
    const playAudio = root.querySelector('[data-video-play]');
    const expand = root.querySelector('[data-video-fullscreen]');
    const videoGrid = root.querySelector('.video-grid');
    if (expand && videoGrid && document.fullscreenEnabled && typeof videoGrid.requestFullscreen === 'function') {
        expand.hidden = false;
        // Expand the video only; exiting fullscreen restores the original room.
        expand.addEventListener('click', async () => {
            try {
                if (document.fullscreenElement === videoGrid) await document.exitFullscreen();
                else await videoGrid.requestFullscreen();
            } catch {
                message.textContent = 'Full-screen video is unavailable on this device.';
                notify(message.textContent, 'warning', 'video');
            }
        });
    }
    const ready = root.dataset.videoReady === 'yes';
    const intentKey = 'agac-call-intent:' + location.pathname;
    const intentTtl = 5 * 60 * 1000;
    // Remember the explicit tap only through this room's same-tab redirect/wait.
    // This is presentation state only; both join and connect still validate consent.
    if (joinForm) joinForm.addEventListener('submit', () => {
        try { sessionStorage.setItem(intentKey, String(Date.now())); } catch { /* Manual join remains available. */ }
    });
    document.querySelector('[data-call-leave]')?.addEventListener('submit', clearIntent);
    function clearIntent() {
        try { sessionStorage.removeItem(intentKey); } catch { /* No persisted intent. */ }
    }
    function consumeIntent() {
        try {
            const age = Date.now() - Number(sessionStorage.getItem(intentKey));
            clearIntent();
            return age >= 0 && age < intentTtl;
        } catch { return false; }
    }
    let stream, peer, iceServers, generation, timer, active = false, busy = false, sent = false;
    let failures = 0;
    let lifecycle = 0;
    const status = (text, state = 'idle') => {
        if (message.textContent !== text) {
            message.textContent = text;
            if (/unavailable|interrupt|denied|couldn’t|does not support|isn’t available|failed/i.test(text)) notify(text, 'warning', 'video');
            else if (state === 'connected') notify(text, 'success', 'video');
        }
        root.dataset.callState = state;
    };
    function setControl(button, disabledTrack, label, copy) {
        button.toggleAttribute('data-off', disabledTrack);
        button.setAttribute('aria-label', label);
        button.querySelector('[data-control-copy]').textContent = copy;
    }

    async function post(endpoint, data = {}) {
        const response = await fetch(root.dataset[endpoint], {
            method: 'POST', credentials: 'same-origin', cache: 'no-store',
            headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf},
            body: JSON.stringify({client, ...data}), signal: AbortSignal.timeout(12000)
        });
        if (!response.ok) {
            const error = new Error('Video request failed');
            error.code = response.status;
            throw error;
        }
        return response.status === 204 ? null : response.json();
    }
    function closePeer() {
        if (peer) {
            peer.onconnectionstatechange = null;
            peer.ontrack = null;
            peer.close();
        }
        peer = undefined;
        remote.srcObject = null;
        root.removeAttribute('data-remote-visible');
        playAudio.hidden = true;
        sent = false;
    }
    function closeLocal() {
        closePeer();
        stream?.getTracks().forEach(track => track.stop());
        stream = undefined;
        local.srcObject = null;
        iceServers = undefined;
        generation = undefined;
        mic.disabled = true;
        camera.disabled = true;
        setControl(mic, false, 'Mute microphone', 'Mute');
        setControl(camera, false, 'Turn camera off', 'Camera');
        stopButton.disabled = true;
        controls.hidden = true;
        localPreview.hidden = true;
        cameraOff.hidden = true;
        startButton.hidden = !ready;
        startButton.disabled = false;
    }
    async function stop(notify = true, text = 'Video ended. You can rejoin the call.') {
        const wasActive = active;
        lifecycle++;
        active = false;
        clearInterval(timer);
        const focusReturn = controls.contains(document.activeElement);
        closeLocal();
        status(text);
        if (ready) startButton.textContent = 'Rejoin call';
        if (notify && wasActive) {
            startButton.disabled = true;
            try { await post('disconnect'); } catch { /* Lease expires if delivery fails. */ }
            finally { startButton.disabled = false; }
        }
        if (ready && focusReturn && !startButton.hidden && document.activeElement === document.body) startButton.focus();
    }
    function newPeer() {
        const pc = new RTCPeerConnection({iceServers, iceTransportPolicy: 'relay'});
        stream.getTracks().forEach(track => pc.addTrack(track, stream));
        const incoming = new MediaStream();
        remote.srcObject = incoming;
        pc.ontrack = event => {
            if (peer !== pc) return;
            if (!incoming.getTracks().some(track => track.id === event.track.id)) incoming.addTrack(event.track);
            if (event.track.kind === 'video') {
                const showLiveVideo = () => {
                    if (peer === pc) root.setAttribute('data-remote-visible', '');
                };
                if (event.track.muted) event.track.addEventListener('unmute', showLiveVideo, {once: true});
                else showLiveVideo();
            }
            remote.play().then(() => {
                if (peer === pc) playAudio.hidden = true;
            }).catch(() => {
                if (peer === pc) playAudio.hidden = false;
            });
        };
        pc.onconnectionstatechange = () => {
            if (peer !== pc || !active) return;
            if (pc.connectionState === 'connected') status('Connected', 'connected');
            else if (pc.connectionState === 'connecting') status('Connecting…', 'pending');
            else if (pc.connectionState === 'disconnected') status('Connection interrupted. Rejoin if it doesn’t recover.', 'pending');
            else if (pc.connectionState === 'failed') {
                void stop(true, 'Couldn’t connect. Tap Rejoin call to try again.');
            }
        };
        return pc;
    }
    async function gather(pc) {
        if (pc.iceGatheringState !== 'complete') {
            await new Promise((resolve, reject) => {
                const timeout = setTimeout(() => { cleanup(); reject(new Error('Relay gathering timed out')); }, 18000);
                function cleanup() { clearTimeout(timeout); pc.removeEventListener('icegatheringstatechange', check); }
                function check() { if (pc.iceGatheringState === 'complete') { cleanup(); resolve(); } }
                pc.addEventListener('icegatheringstatechange', check);
                check();
            });
        }
        const sdp = pc.localDescription?.sdp;
        if (!sdp || !/^a=candidate:.*\btyp relay\b/m.test(sdp)) throw new Error('Private relay unavailable');
        return sdp;
    }
    async function reconcile(snapshot, cycle) {
        if (!active || lifecycle !== cycle) return;
        if (generation !== snapshot.generation) {
            closePeer();
            generation = snapshot.generation;
        }
        if (!snapshot.peerPresent) {
            closePeer();
            status('Waiting for the other participant…', 'pending');
            return;
        }
        if (!peer) peer = newPeer();
        const pc = peer;
        if (role === 'patient' && !sent) {
            await pc.setLocalDescription(await pc.createOffer());
            const sdp = await gather(pc);
            if (!active || lifecycle !== cycle || peer !== pc) return;
            await post('signal', {generation, kind: 'offer', sdp});
            sent = true;
        } else if (role === 'doctor' && !sent && snapshot.remote?.type === 'offer') {
            await pc.setRemoteDescription(snapshot.remote);
            await pc.setLocalDescription(await pc.createAnswer());
            const sdp = await gather(pc);
            if (!active || lifecycle !== cycle || peer !== pc) return;
            await post('signal', {generation, kind: 'answer', sdp});
            sent = true;
        }
        if (role === 'patient' && sent && snapshot.remote?.type === 'answer' && !pc.remoteDescription) {
            await pc.setRemoteDescription(snapshot.remote);
        }
    }
    async function tick() {
        if (busy || !active) return;
        busy = true;
        const cycle = lifecycle;
        try {
            const snapshot = await post('poll');
            await reconcile(snapshot, cycle);
            failures = 0;
        } catch (error) {
            if (!active || lifecycle !== cycle) return;
            if ([401, 403, 404, 409, 422].includes(error.code) || !error.code || ++failures >= 3) {
                await stop(true, 'Call unavailable. Tap Rejoin call when you’re both ready.');
            } else status('Connection interrupted. Trying again…', 'pending');
        } finally { busy = false; }
    }
    startButton.addEventListener('click', async () => {
        if (!ready || active || startButton.disabled) return;
        if (!csrf || !navigator.mediaDevices?.getUserMedia || !window.RTCPeerConnection) {
            status('This browser or connection does not support secure video.');
            return;
        }
        startButton.disabled = true;
        startButton.textContent = 'Joining…';
        status('Allow your camera and microphone to join.', 'pending');
        const cycle = ++lifecycle;
        try {
            const acquired = await navigator.mediaDevices.getUserMedia({video: {width: {ideal: 640}, height: {ideal: 360}}, audio: true});
            if (lifecycle !== cycle) { acquired.getTracks().forEach(track => track.stop()); return; }
            stream = acquired;
            local.srcObject = stream;
            localPreview.hidden = false;
            active = true;
            const snapshot = await post('connect', {consent: true});
            if (!active || lifecycle !== cycle) return;
            iceServers = snapshot.iceServers;
            stopButton.disabled = false;
            mic.disabled = false;
            camera.disabled = false;
            const focusControls = document.activeElement === startButton;
            startButton.hidden = true;
            controls.hidden = false;
            if (focusControls) mic.focus();
            failures = 0;
            status('Waiting for the other participant…', 'pending');
            timer = setInterval(tick, 3000);
            void tick();
        } catch (error) {
            if (lifecycle === cycle) {
                const permission = ['NotAllowedError', 'SecurityError'].includes(error.name);
                const device = ['NotFoundError', 'NotReadableError'].includes(error.name);
                await stop(true, permission ? 'Camera or microphone permission was denied. Check your browser settings and rejoin.'
                    : device ? 'Camera or microphone unavailable. Check your devices and rejoin.'
                    : 'Couldn’t connect. Tap Rejoin call to try again.');
            }
        }
    });
    if (ready && !joinForm && consumeIntent()) {
        // Do not activate media in a background tab.
        if (!document.hidden) startButton.click();
        else document.addEventListener('visibilitychange', function startOnFocus() {
            if (document.hidden) return;
            document.removeEventListener('visibilitychange', startOnFocus);
            if (root.dataset.callState !== 'closed') startButton.click();
        });
    }
    function toggle(kind, button, onLabel, offLabel, onCopy, offCopy) {
        const tracks = kind === 'audio' ? stream?.getAudioTracks() : stream?.getVideoTracks();
        if (!tracks?.length) return;
        const enabled = !tracks[0].enabled;
        tracks.forEach(track => { track.enabled = enabled; });
        setControl(button, !enabled, enabled ? onLabel : offLabel, enabled ? onCopy : offCopy);
        if (kind === 'video') cameraOff.hidden = enabled;
    }
    mic.addEventListener('click', () => toggle('audio', mic, 'Mute microphone', 'Unmute microphone', 'Mute', 'Unmute'));
    camera.addEventListener('click', () => toggle('video', camera, 'Turn camera off', 'Turn camera on', 'Camera', 'Camera off'));
    stopButton.addEventListener('click', () => void stop());
    playAudio.addEventListener('click', () => remote.play().then(() => { playAudio.hidden = true; })
        .catch(() => status('Audio isn’t available yet. Try again when connected.', 'pending')));
    root.addEventListener('consultation-state', event => {
        if (event.detail === 'ready') return;
        clearIntent();
        void stop(false, 'Consultation closed.');
        root.dataset.callState = 'closed';
        startButton.hidden = true;
        joinForm?.setAttribute('hidden', '');
    });
    window.addEventListener('pagehide', () => {
        active = false;
        lifecycle++;
        clearInterval(timer);
        closeLocal();
    });

    // Saving a note or document must not reload the page and drop the call.
    const saveStatus = document.querySelector('[data-save-status]');
    const saveFeedback = (text, kind) => {
        if (window.agacToast) {
            saveStatus.textContent = '';
            notify(text, kind, 'clinical-save');
        } else saveStatus.textContent = text;
    };
    const dirty = new Set();
    const forms = [...document.querySelectorAll('[data-live-save]')];
    forms.forEach(form => {
        if (form.dataset.liveSave !== 'ready') form.addEventListener('input', event => {
            if (event.target.matches('textarea, select, input:not([type="password"]):not([type="checkbox"]):not([type="hidden"])')) dirty.add(form);
        });
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const kind = form.dataset.liveSave;
            if (kind === 'ready' && dirty.size) {
                saveFeedback('Save or clear outstanding clinical drafts before marking ready.', 'warning');
                return;
            }
            if (forms.some(item => item.dataset.saving === 'true')) return;
            form.dataset.saving = 'true';
            const button = form.querySelector('button[type="submit"]');
            const payload = new FormData(form);
            const fields = [...form.querySelectorAll('textarea, select, input')];
            fields.forEach(field => { field.disabled = true; });
            button.disabled = true;
            try {
                const response = await fetch(form.action, {
                    method: 'POST', body: payload, credentials: 'same-origin', cache: 'no-store',
                    headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
                    signal: AbortSignal.timeout(12000)
                });
                if (!response.ok) {
                    const error = new Error('Save failed');
                    error.status = response.status;
                    throw error;
                }
                const data = await response.json();
                if (kind === 'notes') form.querySelector('[name="revision"]').value = String(data.revision);
                if (kind === 'document') {
                    const url = new URL(data.url, location.origin);
                    if (url.origin !== location.origin) throw new Error('Invalid document link');
                    const link = document.createElement('a');
                    link.href = url.href;
                    link.target = '_blank';
                    link.rel = 'noopener';
                    link.textContent = data.label;
                    const p = document.createElement('p');
                    p.append(link);
                    document.querySelector('[data-document-list]')?.append(p);
                    form.reset();
                    form.querySelectorAll('input[type="text"][autocomplete="current-password"]').forEach(input => { input.type = 'password'; });
                }
                dirty.delete(form);
                saveFeedback(data.message, 'success');
                if (kind === 'document') form.closest('details')?.removeAttribute('open');
                if (kind === 'ready') {
                    forms.forEach(item => { item.hidden = true; });
                    document.querySelector('[data-tab-target="clinical-completion"]')?.click();
                    const readyMessage = document.querySelector('[data-ready-message]');
                    if (readyMessage) readyMessage.hidden = false;
                    const room = document.querySelector('[data-room-status]');
                    room.dataset.roomStatus = 'ready';
                    room.textContent = 'Status: ready. Waiting for patient confirmation.';
                }
            } catch (error) {
                const invalid = {
                    notes: 'Check that Assessment and Plan are filled in and each field is within its character limit.',
                    document: 'Check the required fields, confirm review, and enter your current password.',
                    ready: 'Confirm that you reviewed the draft before marking the consultation ready.'
                };
                const messages = {
                    401: 'Your session ended. Your text is still here. Sign in again before retrying.',
                    403: 'This account can’t perform that action. Your text is still here.',
                    404: 'This action is no longer available. Check the consultation status.',
                    409: 'The consultation or draft changed. Your text is still here. Check the latest status before retrying.',
                    419: 'Your session expired. Your text is still here. Sign in again before retrying.',
                    422: invalid[kind],
                    429: 'Too many attempts. Your text is still here. Wait before retrying.',
                    503: 'Saving is temporarily unavailable. Your text is still here. Check the status before retrying.'
                };
                saveFeedback(messages[error.status] ?? 'Save could not be confirmed. Your text remains in this form. Check the status before retrying.', error.status === 409 ? 'warning' : 'error');
            } finally {
                fields.forEach(field => { field.disabled = false; });
                button.disabled = false;
                delete form.dataset.saving;
            }
        });
    });
})();
