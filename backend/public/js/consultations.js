(() => {
    const presence = document.querySelector('[data-availability]');
    const room = document.querySelector('[data-room-status]');
    const token = document.querySelector('input[name="_token"]')?.value;
    let busy = false;
    async function refresh() {
        if (busy || document.hidden) return;
        busy = true;
        try {
            if (presence && token) {
                const response = await fetch(presence.dataset.heartbeat, {
                    method: 'POST', headers: {'X-CSRF-TOKEN': token, 'Accept': 'application/json'},
                    credentials: 'same-origin', cache: 'no-store'
                });
                if (!response.ok) { presence.textContent = 'Connection unavailable. New requests are paused.'; return; }
                const result = await response.json();
                if (!result.online || String(result.offer ?? '') !== presence.dataset.offer) location.reload();
            }
            if (room) {
                const response = await fetch(room.dataset.statusUrl, {credentials: 'same-origin', cache: 'no-store'});
                if (!response.ok) return;
                const result = await response.json();
                // Do not discard unsaved clinical text through automatic reload.
                if (result.status !== room.dataset.roomStatus) {
                    if (document.querySelector('textarea')) {
                        room.textContent = 'Status changed. Save any draft if possible, then refresh.';
                    } else location.reload();
                }
            }
        } catch {
            if (presence) presence.textContent = 'Connection unavailable. New requests are paused.';
        } finally { busy = false; }
    }
    if (presence || room) { setInterval(refresh, 5000); }
})();
