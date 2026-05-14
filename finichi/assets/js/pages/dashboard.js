import { logout, requireUser } from '../shared/auth.js';
import { escapeHtml, formatLabel, formatMoney, formatStay, listFrom, request } from '../shared/api.js?v=4';
import { renderShell } from '../shared/layout.js?v=3';

const els = {
    shell: document.getElementById('shell'),
    message: document.getElementById('message'),
    dashboardStats: document.getElementById('dashboardStats'),
    roomList: document.getElementById('roomList'),
    bookingList: document.getElementById('bookingList'),
};

function setMessage(text, type = '') {
    els.message.textContent = text;
    els.message.className = `message ${type}`.trim();
}

function metricCard(label, value, detail) {
    return `
        <div class="dashboard-card">
            <span>${escapeHtml(label)}</span>
            <strong>${escapeHtml(String(value))}</strong>
            <p class="muted">${escapeHtml(detail)}</p>
        </div>
    `;
}

function roomCard(room) {
    return `
        <article class="card">
            <div class="section-head">
                <div>
                    <h3>${escapeHtml(room.name)}</h3>
                    <div class="muted">${escapeHtml(room.code)}</div>
                </div>
                <span class="status-badge ${room.is_active ? 'status-available' : 'status-unavailable'}">${room.is_active ? 'Active' : 'Inactive'}</span>
            </div>
            <p class="muted">${escapeHtml(room.description || 'No description.')}</p>
            <div class="toolbar">
                <span class="pill warn">${formatMoney(room.price_per_night)} / night</span>
                <span class="pill">${room.capacity} guests</span>
                <span class="pill">${room.total_units} units</span>
            </div>
        </article>
    `;
}

function bookingCard(booking) {
    return `
        <article class="card">
            <div class="section-head">
                <div>
                    <h3>${escapeHtml(booking.guest_name)}</h3>
                    <div class="muted">${escapeHtml(booking.room?.name || 'Room')}</div>
                </div>
                <span class="status-badge ${booking.status === 'checked_in' ? 'status-available' : booking.status === 'cancelled' ? 'status-unavailable' : ''}">${escapeHtml(formatLabel(booking.status))}</span>
            </div>
            <p class="muted">${escapeHtml(formatStay(booking.check_in_date, booking.check_out_date))}</p>
            <p class="muted">${booking.guests_count} guests - ${formatMoney(booking.total_amount)}</p>
        </article>
    `;
}

async function boot() {
    const user = await requireUser();
    if (!user) return;

    els.shell.innerHTML = renderShell({ active: 'dashboard', user });
    document.getElementById('logoutAction')?.addEventListener('click', async () => {
        await logout();
        window.location.href = 'login.html';
    });

    const [roomsPayload, bookingsPayload] = await Promise.all([
        request('/rooms'),
        request('/bookings'),
    ]);

    const rooms = listFrom(roomsPayload);
    const bookings = listFrom(bookingsPayload);
    const stats = [
        metricCard('Rooms', rooms.length, 'Active room inventory.'),
        metricCard('Reservations', bookings.length, 'Manual reservation records.'),
        metricCard('Check-ins', bookings.filter((item) => item.status === 'checked_in').length, 'Guests on property.'),
    ];

    if (user.role === 'admin') {
        const users = listFrom(await request('/admin/users'));
        stats.push(metricCard('Users', users.length, 'Admin-managed staff accounts.'));
    }

    els.dashboardStats.innerHTML = stats.join('');
    els.roomList.innerHTML = rooms.length ? rooms.slice(0, 4).map(roomCard).join('') : '<div class="empty-state">No rooms available.</div>';
    els.bookingList.innerHTML = bookings.length ? bookings.slice(0, 4).map(bookingCard).join('') : '<div class="empty-state">No reservations available.</div>';
}

boot().catch((error) => setMessage(error.message, 'error'));
