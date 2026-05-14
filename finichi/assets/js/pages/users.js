import { logout, requireUser } from '../shared/auth.js';
import { escapeHtml, listFrom, request } from '../shared/api.js';
import { renderShell } from '../shared/layout.js?v=3';

const els = {
    shell: document.getElementById('shell'),
    message: document.getElementById('message'),
    userList: document.getElementById('userList'),
    userForm: document.getElementById('userForm'),
    userFormTitle: document.getElementById('userFormTitle'),
    resetUserForm: document.getElementById('resetUserForm'),
    userDeleteDialog: document.getElementById('userDeleteDialog'),
    userDeleteForm: document.getElementById('userDeleteForm'),
    userDeleteMessage: document.getElementById('userDeleteMessage'),
    closeUserDelete: document.getElementById('closeUserDelete'),
    cancelUserDelete: document.getElementById('cancelUserDelete'),
};

let users = [];
let pendingDeleteUserId = '';

function setMessage(text, type = '') {
    els.message.textContent = text;
    els.message.className = `message ${type}`.trim();
}

function populateForm(user) {
    els.userForm.id.value = user?.id || '';
    els.userForm.name.value = user?.name || '';
    els.userForm.email.value = user?.email || '';
    els.userForm.role.value = user?.role || 'frontdesk';
    els.userForm.password.value = '';
    els.userForm.password_confirmation.value = '';
    els.userFormTitle.textContent = user ? `Edit user #${user.id}` : 'Create user';
}

function renderUser(user) {
    return `
        <article class="card">
            <div class="section-head">
                <div>
                    <h3>${escapeHtml(user.name)}</h3>
                    <div class="muted">${escapeHtml(user.email)}</div>
                </div>
                <span class="pill">${escapeHtml(user.role)}</span>
            </div>
            <div class="toolbar">
                <button type="button" data-edit-user="${user.id}">Edit</button>
                <button type="button" class="delete" data-delete-user="${user.id}">Delete</button>
            </div>
        </article>
    `;
}

async function loadUsers() {
    users = listFrom(await request('/admin/users'));
    els.userList.innerHTML = users.length ? users.map(renderUser).join('') : '<div class="empty-state">No staff users available.</div>';
}

function openDeleteUserDialog(user) {
    pendingDeleteUserId = String(user.id);
    els.userDeleteMessage.textContent = `Delete ${user.name}? This removes their staff access.`;
    els.userDeleteDialog.showModal();
}

async function boot() {
    const user = await requireUser({ admin: true });
    if (!user) return;

    els.shell.innerHTML = renderShell({ active: 'users', user });
    document.getElementById('logoutAction')?.addEventListener('click', async () => {
        await logout();
        window.location.href = 'login.html';
    });

    populateForm(null);
    await loadUsers();

    els.userForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const body = Object.fromEntries(new FormData(els.userForm).entries());
        const id = body.id;

        if (!body.password) {
            delete body.password;
            delete body.password_confirmation;
        }

        try {
            const payload = await request(id ? `/admin/users/${id}` : '/admin/users', {
                method: id ? 'PATCH' : 'POST',
                body,
            });
            setMessage(payload.message || 'User saved.', 'success');
            populateForm(null);
            await loadUsers();
        } catch (error) {
            setMessage(error.message, 'error');
        }
    });

    els.resetUserForm.addEventListener('click', () => populateForm(null));
    els.cancelUserDelete.addEventListener('click', () => {
        pendingDeleteUserId = '';
        els.userDeleteDialog.close();
    });
    els.closeUserDelete.addEventListener('click', () => {
        pendingDeleteUserId = '';
        els.userDeleteDialog.close();
    });
    els.userDeleteDialog.addEventListener('close', () => {
        pendingDeleteUserId = '';
    });
    els.userDeleteForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const id = pendingDeleteUserId;

        if (!id) {
            els.userDeleteDialog.close();
            return;
        }

        try {
            const payload = await request(`/admin/users/${id}`, { method: 'DELETE' });
            els.userDeleteDialog.close();
            setMessage(payload.message || 'User deleted.', 'success');
            await loadUsers();
        } catch (error) {
            els.userDeleteDialog.close();
            setMessage(error.message, 'error');
        }
    });

    document.body.addEventListener('click', async (event) => {
        const target = event.target;

        if (target.matches('[data-edit-user]')) {
            const found = users.find((item) => String(item.id) === String(target.getAttribute('data-edit-user')));
            if (found) populateForm(found);
            return;
        }

        if (target.matches('[data-delete-user]')) {
            const id = target.getAttribute('data-delete-user');
            const found = users.find((item) => String(item.id) === String(id));
            if (found) openDeleteUserDialog(found);
        }
    });
}

boot().catch((error) => setMessage(error.message, 'error'));
