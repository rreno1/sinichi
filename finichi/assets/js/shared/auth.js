import { request } from './api.js';
import { clearToken, getToken, setToken } from './session.js';

export async function currentUser() {
    if (!getToken()) {
        return null;
    }

    try {
        const payload = await request('/me');
        return payload.data;
    } catch (error) {
        clearToken();
        return null;
    }
}

export async function login(data) {
    const payload = await request('/login', {
        method: 'POST',
        auth: false,
        body: data,
    });

    setToken(payload.data.token);
    return payload.data.user;
}

export async function logout() {
    try {
        await request('/logout', { method: 'POST' });
    } finally {
        clearToken();
    }
}

export async function requireUser({ admin = false, redirect = 'login.html' } = {}) {
    const user = await currentUser();

    if (!user) {
        window.location.href = redirect;
        return null;
    }

    if (admin && user.role !== 'admin') {
        window.location.href = 'index.html';
        return null;
    }

    return user;
}
