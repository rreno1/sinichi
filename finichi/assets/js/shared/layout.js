import { escapeHtml } from './api.js';

function roleLabel(user) {
    if (!user) return 'Finichi';
    return user.role === 'admin' ? 'Admin' : 'Front Desk';
}

export function renderShell({ active = 'dashboard', user = null } = {}) {
    const pages = [
        ['dashboard', 'Dashboard', 'index.html'],
        ['rooms', 'Rooms', 'rooms.html', 'admin'],
        ['booking', 'Booking', 'booking.html'],
        ['bookings', 'Reservations', 'bookings.html'],
        ['users', 'Users', 'users.html', 'admin'],
    ];

    const items = pages.map(([key, label, href, role]) => {
        const hidden = role === 'admin' && user?.role !== 'admin';
        return `
            <a class="menu ${key === active ? 'active' : ''}" href="${href}" data-page="${key}"${hidden ? ' hidden' : ''}>${escapeHtml(label)}</a>
        `;
    }).join('');

    return `
        <div class="shell-main">
            <h2>Hotel Booking<br><span class="muted">${escapeHtml(roleLabel(user))}</span></h2>
            <div class="nav">
                ${items}
            </div>
        </div>
        ${user ? '<button class="logout" id="logoutAction" type="button">Sign Out</button>' : ''}
    `;
}
