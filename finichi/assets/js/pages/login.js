import { currentUser, login } from '../shared/auth.js';

const form = document.getElementById('loginForm');
const message = document.getElementById('message');

function setMessage(text, type = '') {
    message.textContent = text;
    message.className = `message ${type}`.trim();
}

async function boot() {
    const user = await currentUser();
    if (user) {
        window.location.href = 'index.html';
        return;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const body = Object.fromEntries(new FormData(form).entries());

        try {
            await login(body);
            window.location.href = 'index.html';
        } catch (error) {
            setMessage(error.message, 'error');
        }
    });
}

boot().catch((error) => setMessage(error.message, 'error'));
