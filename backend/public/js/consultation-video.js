(() => {
    'use strict';
    const root = document.querySelector('[data-video-room]');
    if (!root) return;
    const csrf = document.querySelector('input[name="_token"]')?.value;
    const client = Array.from(crypto.getRandomValues(new Uint8Array(32)), n => n.toString(16).padStart(2, '0')).join('');
    const local = root.querySelector('[data-local-video]');
    const remote = root.querySelector('[data-remote-video]');
    const message = root.querySelector('[data-video-status]');
    const startButton = root.querySelector('[data-video-start]');
    const stopButton = root.querySelector('[data-video-stop]');
    const mic = root.querySelector('[data-video-mic]');
    const camera = root.querySelector('[data-video-camera]');
    const role = root.dataset.role;
    let stream, peer, iceServers, generation, timer, active = false, busy = false, sent = false;
    let failures = 0;
    let lifecycle = 0;
    const status = text => { message.textContent = text; };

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
        mic.textContent = 'Mute microphone';
        camera.textContent = 'Turn camera off';
        stopButton.disabled = true;
        startButton.disabled = false;
    }
    async function stop(notify = true, text = 'Video disconnected. You may reconnect.') {
        const wasActive = active;
        lifecycle++;
        active = false;
        clearInterval(timer);
        closeLocal();
        status(text);
        if (notify && wasActive) {
            startButton.disabled = true;
            try { await post('disconnect'); } catch { /* Lease expires if delivery fails. */ }
            finally { startButton.disabled = false; }
        }
    }
    function newPeer() {
        const pc = new RTCPeerConnection({iceServers, iceTransportPolicy: 'relay'});
        stream.getTracks().forEach(track => pc.addTrack(track, stream));
        const incoming = new MediaStream();
        remote.srcObject = incoming;
        pc.ontrack = event => {
            if (peer !== pc) return;
            if (!incoming.getTracks().some(track => track.id === event.track.id)) incoming.addTrack(event.track);
            remote.play().catch(() => status('Remote media received. Select Enable remote audio if playback is blocked.'));
        };
        pc.onconnectionstatechange = () => {
            if (peer !== pc || !active) return;
            if (pc.connectionState === 'connected') status('Private video connected.');
            else if (pc.connectionState === 'connecting') status('Connecting through the private relay…');
            else if (pc.connectionState === 'disconnected') status('Video connection interrupted. Reconnect if it does not recover.');
            else if (pc.connectionState === 'failed') {
                void stop(true, 'Video connection failed. Select Connect video to retry.');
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
            status('Waiting for the other participant to connect video.');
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
                await stop(true, 'Video session unavailable. Reconnect when both participants are ready.');
            } else status('Signaling temporarily unavailable.');
        } finally { busy = false; }
    }
    startButton.addEventListener('click', async () => {
        if (active || startButton.disabled) return;
        if (!csrf || !navigator.mediaDevices?.getUserMedia || !window.RTCPeerConnection) {
            status('This browser or connection does not support secure video.');
            return;
        }
        startButton.disabled = true;
        const cycle = ++lifecycle;
        try {
            const acquired = await navigator.mediaDevices.getUserMedia({video: {width: {ideal: 640}, height: {ideal: 360}}, audio: true});
            if (lifecycle !== cycle) { acquired.getTracks().forEach(track => track.stop()); return; }
            stream = acquired;
            local.srcObject = stream;
            active = true;
            const snapshot = await post('connect', {consent: true});
            if (!active || lifecycle !== cycle) return;
            iceServers = snapshot.iceServers;
            stopButton.disabled = false;
            mic.disabled = false;
            camera.disabled = false;
            failures = 0;
            status('Waiting for private video connection…');
            timer = setInterval(tick, 3000);
            void tick();
        } catch {
            if (lifecycle === cycle) await stop(true, 'Unable to connect. Check permissions, or wait for the previous browser lease to expire.');
        }
    });
    function toggle(kind, button, onLabel, offLabel) {
        const tracks = kind === 'audio' ? stream?.getAudioTracks() : stream?.getVideoTracks();
        if (!tracks?.length) return;
        const enabled = !tracks[0].enabled;
        tracks.forEach(track => { track.enabled = enabled; });
        button.textContent = enabled ? onLabel : offLabel;
    }
    mic.addEventListener('click', () => toggle('audio', mic, 'Mute microphone', 'Unmute microphone'));
    camera.addEventListener('click', () => toggle('video', camera, 'Turn camera off', 'Turn camera on'));
    stopButton.addEventListener('click', () => void stop());
    root.querySelector('[data-video-play]').addEventListener('click', () => remote.play().catch(() => status('Remote audio is not available yet.')));
    root.addEventListener('consultation-state', event => {
        if (event.detail === 'ready') return;
        void stop(false, 'Consultation closed.');
    });
    window.addEventListener('pagehide', () => {
        active = false;
        lifecycle++;
        clearInterval(timer);
        closeLocal();
    });

    // Saving a note or document must not reload the page and drop the call.
    const saveStatus = document.querySelector('[data-save-status]');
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
                saveStatus.textContent = 'Save or clear outstanding clinical drafts before marking ready.';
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
                if (!response.ok) throw new Error('Save failed');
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
                saveStatus.textContent = data.message;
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
            } catch {
                saveStatus.textContent = 'Save could not be confirmed. Your text remains in this form. Check the status before retrying.';
            } finally {
                fields.forEach(field => { field.disabled = false; });
                button.disabled = false;
                delete form.dataset.saving;
            }
        });
    });
})();
