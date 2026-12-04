const account = document.querySelector('[data-account-menu]');

if (account) {
    const toggle = account.querySelector('summary');

    document.addEventListener('pointerdown', (event) => {
        if (account.open && !account.contains(event.target)) account.open = false;
    });

    document.addEventListener('focusin', (event) => {
        if (account.open && !account.contains(event.target)) account.open = false;
    });

    account.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !account.open) return;
        event.preventDefault();
        account.open = false;
        toggle.focus();
    });

    window.addEventListener('pagehide', () => {
        account.open = false;
    });
}
