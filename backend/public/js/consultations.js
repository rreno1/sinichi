(() => {
    const presence = document.querySelector('[data-availability]');
    const room = document.querySelector('[data-room-status]');
    const token = document.querySelector('input[name="_token"]')?.value;
    const requestForm = document.querySelector('.request-form');
    if (requestForm) {
        const submit = requestForm.querySelector('button[type="submit"]');
        const concern = requestForm.querySelector('[name="concern"]');
        const readiness = requestForm.querySelector('[name="readiness"]');
        if (submit && concern && readiness) {
            const syncRequest = () => { submit.disabled = !concern.value.trim() || !readiness.checked; };
            requestForm.addEventListener('input', syncRequest);
            requestForm.addEventListener('change', syncRequest);
            syncRequest();
        }
    }
    const update = (element, text, kind, key) => {
        if (!element || element.textContent === text) return;
        element.textContent = text;
        if (kind) window.agacToast?.(text, kind, key);
    };
    let busy = false;
    const paymentWatch = document.querySelector('[data-payment-watch]');
    let paymentBusy = false;
    async function refreshPayment() {
        if (!paymentWatch || !token || paymentBusy || document.hidden) return;
        paymentBusy = true;
        const message = paymentWatch.querySelector('[data-payment-message]');
        try {
            const response = await fetch(paymentWatch.dataset.paymentUrl, {
                method: 'POST', headers: {'X-CSRF-TOKEN': token, 'Accept': 'application/json'},
                credentials: 'same-origin', cache: 'no-store'
            });
            if (!response.ok) throw new Error('Payment status unavailable');
            const result = await response.json();
            if (result.status !== room.dataset.roomStatus || result.payment_state !== paymentWatch.dataset.paymentState || result.checkout_available !== (paymentWatch.dataset.checkoutAvailable === 'yes')) location.reload();
            else if (message) message.textContent = 'Checking your payment automatically. Please do not start another payment.';
        } catch {
            update(message, 'Payment is not confirmed yet. We will check again. Do not start another payment.', 'warning', 'payment-status');
        } finally { paymentBusy = false; }
    }
    if (paymentWatch) { void refreshPayment(); setInterval(refreshPayment, 10000); }
    async function refresh() {
        if (busy || document.hidden) return;
        busy = true;
        try {
            if (presence && token) {
                const response = await fetch(presence.dataset.heartbeat, {
                    method: 'POST', headers: {'X-CSRF-TOKEN': token, 'Accept': 'application/json'},
                    credentials: 'same-origin', cache: 'no-store'
                });
                if (!response.ok) { update(presence, 'Connection unavailable. New requests are paused.', 'warning', 'presence'); return; }
                const result = await response.json();
                if (!result.online || String(result.offer ?? '') !== presence.dataset.offer) location.reload();
            }
            if (room) {
                const response = await fetch(room.dataset.statusUrl, {credentials: 'same-origin', cache: 'no-store', headers: {'Accept': 'application/json'}});
                if (!response.ok) return;
                const result = await response.json();
                // Do not discard unsaved clinical text through automatic reload.
                if (result.status !== room.dataset.roomStatus) {
                    const video = document.querySelector('[data-video-room]');
                    if (video && result.status === 'ready') {
                        room.dataset.roomStatus = 'ready';
                        room.textContent = 'Status: ready';
                        const completion = document.querySelector('[data-patient-complete]');
                        if (completion) completion.hidden = false;
                        video.dispatchEvent(new CustomEvent('consultation-state', {detail: 'ready'}));
                    } else if (video && ['completed', 'interrupted', 'cancelled', 'expired'].includes(result.status)) {
                        video.dispatchEvent(new CustomEvent('consultation-state', {detail: result.status}));
                        room.dataset.roomStatus = result.status;
                        if (result.status !== 'completed' && document.querySelector('[data-live-save="notes"]')) {
                            update(room, 'Consultation interrupted. Unsaved clinical text remains on this page; do not close it until the administrator advises how to proceed.', 'warning', 'room-status');
                            document.querySelectorAll('[data-live-save] button[type="submit"]').forEach(button => { button.disabled = true; });
                        } else location.reload();
                    } else if (document.querySelector('textarea')) {
                        update(room, 'Status changed. Save any draft if possible, then refresh.', 'warning', 'room-status');
                    } else location.reload();
                }
            }
        } catch {
            if (presence) update(presence, 'Connection unavailable. New requests are paused.', 'warning', 'presence');
        } finally { busy = false; }
    }
    if (presence || room) { setInterval(refresh, 5000); }
})();
