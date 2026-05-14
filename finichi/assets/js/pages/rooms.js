import { logout, requireUser } from '../shared/auth.js';
import { escapeHtml, formatMoney, listFrom, request } from '../shared/api.js';
import { renderShell } from '../shared/layout.js?v=3';

const els = {
    shell: document.getElementById('shell'),
    message: document.getElementById('message'),
    roomList: document.getElementById('roomList'),
    adminPanel: document.getElementById('adminPanel'),
    roomForm: document.getElementById('roomForm'),
    roomFormTitle: document.getElementById('roomFormTitle'),
    resetRoomForm: document.getElementById('resetRoomForm'),
    roomDeleteDialog: document.getElementById('roomDeleteDialog'),
    roomDeleteForm: document.getElementById('roomDeleteForm'),
    roomDeleteMessage: document.getElementById('roomDeleteMessage'),
    closeRoomDelete: document.getElementById('closeRoomDelete'),
    cancelRoomDelete: document.getElementById('cancelRoomDelete'),
};

let adminRooms = [];
let pendingDeleteRoomId = '';

function setMessage(text, type = '') {
    els.message.textContent = text;
    els.message.className = `message ${type}`.trim();
}

function roomCard(room, canManage = false) {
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
            <div class="room-meta">
                <span class="pill warn">${formatMoney(room.price_per_night)} / night</span>
                <span class="pill">${room.capacity} guests</span>
                <span class="pill">${room.total_units} units</span>
            </div>
            ${canManage ? `
                <div class="toolbar section-space">
                    <button type="button" data-edit-room="${room.id}">Edit</button>
                    <button type="button" class="delete" data-delete-room="${room.id}">Delete</button>
                </div>
            ` : ''}
        </article>
    `;
}

function populateForm(room) {
    els.roomForm.id.value = room?.id || '';
    els.roomForm.name.value = room?.name || '';
    els.roomForm.code.value = room?.code || '';
    els.roomForm.description.value = room?.description || '';
    els.roomForm.price_per_night.value = room?.price_per_night || '';
    els.roomForm.capacity.value = room?.capacity || 1;
    els.roomForm.total_units.value = room?.total_units || 1;
    els.roomForm.is_active.value = room ? (room.is_active ? '1' : '0') : '1';
    els.roomFormTitle.textContent = room ? `Edit room #${room.id}` : 'Add room';
}

async function loadRooms(canManage) {
    const rooms = listFrom(await request(canManage ? '/admin/rooms' : '/rooms'));
    adminRooms = canManage ? rooms : [];
    els.roomList.innerHTML = rooms.length ? rooms.map((room) => roomCard(room, canManage)).join('') : '<div class="empty-state">No rooms available.</div>';
}

function openDeleteRoomDialog(room) {
    pendingDeleteRoomId = String(room.id);
    els.roomDeleteMessage.textContent = `Delete ${room.name}? This will remove it from the room inventory.`;
    els.roomDeleteDialog.showModal();
}

async function boot() {
    const user = await requireUser({ admin: true });
    if (!user) return;

    els.shell.innerHTML = renderShell({ active: 'rooms', user });
    document.getElementById('logoutAction')?.addEventListener('click', async () => {
        await logout();
        window.location.href = 'login.html';
    });

    const canManage = true;
    els.adminPanel.hidden = false;
    populateForm(null);

    await loadRooms(canManage);

    if (!canManage) return;

    els.roomForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const body = Object.fromEntries(new FormData(els.roomForm).entries());
        const id = body.id;
        body.is_active = body.is_active === '1';
        if (!body.description) body.description = null;

        try {
            const payload = await request(id ? `/admin/rooms/${id}` : '/admin/rooms', {
                method: id ? 'PATCH' : 'POST',
                body,
            });

            setMessage(payload.message || 'Room saved.', 'success');
            populateForm(null);
            await loadRooms(canManage);
        } catch (error) {
            setMessage(error.message, 'error');
        }
    });

    els.resetRoomForm.addEventListener('click', () => populateForm(null));
    els.cancelRoomDelete.addEventListener('click', () => {
        pendingDeleteRoomId = '';
        els.roomDeleteDialog.close();
    });
    els.closeRoomDelete.addEventListener('click', () => {
        pendingDeleteRoomId = '';
        els.roomDeleteDialog.close();
    });
    els.roomDeleteDialog.addEventListener('close', () => {
        pendingDeleteRoomId = '';
    });
    els.roomDeleteForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const id = pendingDeleteRoomId;

        if (!id) {
            els.roomDeleteDialog.close();
            return;
        }

        try {
            const payload = await request(`/admin/rooms/${id}`, { method: 'DELETE' });
            els.roomDeleteDialog.close();
            setMessage(payload.message || 'Room deleted.', 'success');
            await loadRooms(canManage);
        } catch (error) {
            els.roomDeleteDialog.close();
            setMessage(error.message, 'error');
        }
    });

    document.body.addEventListener('click', async (event) => {
        const target = event.target;

        if (target.matches('[data-edit-room]')) {
            const room = adminRooms.find((item) => String(item.id) === String(target.getAttribute('data-edit-room')));
            if (room) populateForm(room);
            return;
        }

        if (target.matches('[data-delete-room]')) {
            const id = target.getAttribute('data-delete-room');
            const room = adminRooms.find((item) => String(item.id) === String(id));
            if (room) openDeleteRoomDialog(room);
        }
    });
}

boot().catch((error) => setMessage(error.message, 'error'));
