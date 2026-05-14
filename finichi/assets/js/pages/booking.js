import { logout, requireUser } from '../shared/auth.js';
import { escapeHtml, formatMoney, listFrom, request } from '../shared/api.js';
import { renderShell } from '../shared/layout.js?v=3';

const els = {
    shell: document.getElementById('shell'),
    message: document.getElementById('message'),
    form: document.getElementById('bookingForm'),
    roomSelect: document.getElementById('bookingRoom'),
    preview: document.getElementById('bookingPreview'),
};

let rooms = [];

function setMessage(text, type = '') {
    els.message.textContent = text;
    els.message.className = `message ${type}`.trim();
}

function roomOption(room) {
    return `<option value="${room.id}">${escapeHtml(room.name)} - ${formatMoney(room.price_per_night)}</option>`;
}

function selectedRoom() {
    return rooms.find((room) => String(room.id) === String(els.roomSelect.value));
}

function renderPreview() {
    const room = selectedRoom();
    const checkIn = els.form.check_in_date.value;
    const checkOut = els.form.check_out_date.value;
    const guests = Number(els.form.guests_count.value || 1);

    if (!room) {
        els.preview.innerHTML = '<div class="card"><strong>Select a room</strong><p class="muted">Choose a room and dates to see the summary.</p></div>';
        return;
    }

    let nights = 0;
    if (checkIn && checkOut) {
        const start = new Date(`${checkIn}T00:00:00`);
        const end = new Date(`${checkOut}T00:00:00`);
        nights = Math.max(0, Math.ceil((end - start) / 86400000));
    }

    const total = nights > 0 ? nights * Number(room.price_per_night) : Number(room.price_per_night);

    els.preview.innerHTML = `
        <div class="card">
            <strong>${escapeHtml(room.name)}</strong>
            <p class="muted">${escapeHtml(room.description || 'No description.')}</p>
            <div class="toolbar">
                <span class="pill warn">${formatMoney(room.price_per_night)} / night</span>
                <span class="pill">${room.capacity} guests</span>
                <span class="pill">${room.total_units} units</span>
            </div>
        </div>
        <div class="card">
            <strong>Summary</strong>
            <p class="muted">${checkIn || 'Choose dates'} to ${checkOut || 'choose dates'} - ${guests} guests - ${nights || 1} night(s)</p>
            <div class="total-amount">${formatMoney(total)}</div>
            <div class="muted">Manual payment only.</div>
        </div>
    `;
}

async function boot() {
    const user = await requireUser();
    if (!user) return;

    els.shell.innerHTML = renderShell({ active: 'booking', user });
    document.getElementById('logoutAction')?.addEventListener('click', async () => {
        await logout();
        window.location.href = 'login.html';
    });

    rooms = listFrom(await request('/rooms'));
    els.roomSelect.innerHTML = rooms.length ? rooms.map(roomOption).join('') : '<option value="">No rooms available</option>';

    const roomId = new URLSearchParams(window.location.search).get('room');
    if (roomId) els.roomSelect.value = roomId;

    renderPreview();
    ['change', 'input'].forEach((eventName) => els.form.addEventListener(eventName, renderPreview));

    els.form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const body = Object.fromEntries(new FormData(els.form).entries());

        try {
            const payload = await request('/bookings', {
                method: 'POST',
                body,
            });

            setMessage(payload.message || 'Booking created.', 'success');
            els.form.reset();
            els.form.guests_count.value = '1';
            renderPreview();
            window.location.href = 'bookings.html';
        } catch (error) {
            setMessage(error.message, 'error');
        }
    });
}

boot().catch((error) => setMessage(error.message, 'error'));
