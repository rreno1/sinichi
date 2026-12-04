(() => {
    'use strict';
    // Progressive enhancements. The original forms remain usable without JavaScript.
    document.querySelectorAll('.auth-card input[type="password"][autocomplete="current-password"], .auth-card input[type="password"][autocomplete="new-password"]').forEach(input => {
        const wrap = document.createElement('div');
        wrap.className = 'password-field';
        input.before(wrap);
        wrap.append(input);
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'password-toggle';
        button.textContent = 'Show';
        button.setAttribute('aria-label', 'Show password');
        button.setAttribute('aria-pressed', 'false');
        button.addEventListener('click', () => {
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.textContent = reveal ? 'Hide' : 'Show';
            button.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
            button.setAttribute('aria-pressed', String(reveal));
        });
        wrap.append(button);
    });
    for (const form of document.querySelectorAll('[data-request-steps]')) {
        const steps = [...form.querySelectorAll('[data-request-step]')];
        const next = form.querySelector('[data-step-next]');
        const back = form.querySelector('[data-step-back]');
        const submit = form.querySelector('[data-step-submit]');
        const progress = form.querySelector('[data-step-progress]');
        let current = 0;
        const render = (index, focus = false) => {
            current = index;
            steps.forEach((step, i) => { step.hidden = i !== current; });
            next.hidden = current === steps.length - 1;
            submit.hidden = current !== steps.length - 1;
            back.hidden = current === 0;
            progress.hidden = false;
            progress.textContent = 'Step ' + (current + 1) + ' of ' + steps.length;
            if (focus) {
                const legend = steps[current].querySelector('legend');
                legend.tabIndex = -1;
                legend.focus();
            }
        };
        next.addEventListener('click', () => {
            const fields = [...steps[current].querySelectorAll('input, select, textarea')];
            if (fields.every(field => field.reportValidity())) render(current + 1, true);
        });
        back.addEventListener('click', () => render(Math.max(0, current - 1), true));
        form.addEventListener('invalid', event => {
            const index = steps.findIndex(step => step.contains(event.target));
            if (index >= 0 && steps[index].hidden) render(index);
        }, true);
        form.addEventListener('submit', event => {
            if (current !== steps.length - 1) {
                event.preventDefault();
                next.click();
            }
        });
        render(0);
    }
    document.querySelectorAll('[data-clinical-tabs]').forEach(container => {
        const list = container.querySelector('[data-tab-list]');
        if (!list) return;
        const buttons = [...list.querySelectorAll('[data-tab-target]')].filter(button => container.querySelector('#' + button.dataset.tabTarget));
        if (!buttons.length) return;
        list.hidden = false;
        list.setAttribute('role', 'tablist');
        const select = (button, focus = false) => {
            buttons.forEach(item => {
                const active = item === button;
                const panel = container.querySelector('#' + item.dataset.tabTarget);
                item.setAttribute('aria-selected', String(active));
                item.tabIndex = active ? 0 : -1;
                panel.hidden = !active;
            });
            if (focus) button.focus();
        };
        buttons.forEach((button, i) => {
            const panel = container.querySelector('#' + button.dataset.tabTarget);
            button.id = 'tab-' + button.dataset.tabTarget;
            button.setAttribute('role', 'tab');
            button.setAttribute('aria-controls', panel.id);
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', button.id);
            panel.tabIndex = 0;
            button.addEventListener('click', () => select(button));
            button.addEventListener('keydown', event => {
                let next;
                if (event.key === 'ArrowRight') next = (i + 1) % buttons.length;
                else if (event.key === 'ArrowLeft') next = (i + buttons.length - 1) % buttons.length;
                else if (event.key === 'Home') next = 0;
                else if (event.key === 'End') next = buttons.length - 1;
                else return;
                event.preventDefault();
                select(buttons[next], true);
            });
        });
        select(buttons[0]);
    });
    const incoming = document.querySelector('[data-incoming-card]');
    if (incoming && typeof HTMLDialogElement !== 'undefined' && typeof HTMLDialogElement.prototype.showModal === 'function') {
        const dialog = document.createElement('dialog');
        dialog.setAttribute('aria-labelledby', 'incoming-title');
        incoming.before(dialog);
        dialog.append(incoming);
        // Dismiss the overlay without silently accepting or declining the request.
        const later = document.createElement('button');
        later.type = 'button';
        later.className = 'quiet';
        later.textContent = 'Dismiss notification';
        later.addEventListener('click', () => dialog.close());
        incoming.append(later);
        dialog.addEventListener('close', () => {
            incoming.querySelector('button.quiet')?.remove();
            dialog.before(incoming);
            dialog.remove();
            incoming.querySelector('button')?.focus();
        });
        dialog.showModal();
    }
    document.querySelectorAll('[data-confirm-completion]').forEach(form => {
        if (typeof HTMLDialogElement === 'undefined' || typeof HTMLDialogElement.prototype.showModal !== 'function') return;
        let confirmed = false;
        const dialog = document.createElement('dialog');
        dialog.setAttribute('aria-labelledby', 'complete-title');
        const title = document.createElement('h2');
        title.id = 'complete-title';
        title.textContent = 'End your consultation?';
        const copy = document.createElement('p');
        copy.textContent = 'Confirm only if your consultation is finished and you have no remaining questions. ' + (form.dataset.paidRehearsal === '1' ? 'The authorized sandbox payment will be submitted for capture. No real money will move.' : 'This rehearsal will not charge your card.');
        const actions = document.createElement('div');
        actions.className = 'actions';
        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'secondary';
        cancel.textContent = 'Continue consultation';
        const complete = document.createElement('button');
        complete.type = 'button';
        complete.className = 'primary';
        complete.textContent = 'Confirm and end';
        actions.append(cancel, complete);
        dialog.append(title, copy, actions);
        form.after(dialog);
        cancel.addEventListener('click', () => dialog.close());
        complete.addEventListener('click', () => {
            confirmed = true;
            dialog.close();
            form.requestSubmit();
            confirmed = false;
        });
        form.addEventListener('submit', event => {
            if (!confirmed) {
                event.preventDefault();
                dialog.showModal();
                cancel.focus();
            }
        });
    });
    // Do not disable submit buttons (their name/value may be needed by PHP).
    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || form.matches('[data-live-save]')) return;
        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }
        form.dataset.submitting = 'true';
        form.setAttribute('aria-busy', 'true');
    });
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-submitting]').forEach(form => {
            delete form.dataset.submitting;
            form.removeAttribute('aria-busy');
        });
    });
})();
