import { logout, requireUser } from '../shared/auth.js';
import { escapeHtml, formatLabel, formatMoney, formatStay, listFrom, request } from '../shared/api.js?v=4';
import { renderShell } from '../shared/layout.js?v=3';

const els = {
    shell: document.getElementById('shell'),
    message: document.getElementById('message'),
    bookingList: document.getElementById('bookingList'),
    bookingDialog: document.getElementById('bookingDialog'),
    bookingDialogTitle: document.getElementById('bookingDialogTitle'),
    bookingDialogSubtitle: document.getElementById('bookingDialogSubtitle'),
    bookingDialogBody: document.getElementById('bookingDialogBody'),
    closeBookingDialog: document.getElementById('closeBookingDialog'),
    paymentDialog: document.getElementById('paymentDialog'),
    paymentForm: document.getElementById('paymentForm'),
    paymentId: document.getElementById('paymentId'),
    paymentMethod: document.getElementById('paymentMethod'),
    paymentDialogTitle: document.getElementById('paymentDialogTitle'),
    paymentDialogSubtitle: document.getElementById('paymentDialogSubtitle'),
    closePaymentDialog: document.getElementById('closePaymentDialog'),
    bookingConfirmDialog: document.getElementById('bookingConfirmDialog'),
    bookingConfirmForm: document.getElementById('bookingConfirmForm'),
    bookingConfirmTitle: document.getElementById('bookingConfirmTitle'),
    bookingConfirmMessage: document.getElementById('bookingConfirmMessage'),
    cancelBookingConfirm: document.getElementById('cancelBookingConfirm'),
    cancelBookingAction: document.getElementById('cancelBookingAction'),
    confirmBookingAction: document.getElementById('confirmBookingAction'),
};

let bookings = [];
let pendingBookingAction = null;

function setMessage(text, type = '') {
    els.message.textContent = text;
    els.message.className = `message ${type}`.trim();
}

function stayDates(booking) {
    return formatStay(booking.check_in_date, booking.check_out_date);
}

function statusBadge(status) {
    const className = status === 'checked_in'
        ? 'status-available'
        : ['checked_out', 'cancelled'].includes(status)
            ? 'status-unavailable'
            : '';

    return `<span class="status-badge ${className}">${escapeHtml(formatLabel(status || 'reserved'))}</span>`;
}

function actionButtons(booking) {
    const buttons = [`<button type="button" class="secondary" data-view-booking="${booking.id}">View</button>`];
    const paymentStatus = booking.payment?.status || 'pending';

    if (booking.payment?.id && paymentStatus !== 'paid') {
        buttons.unshift(`<button type="button" data-pay-booking="${booking.id}">Pay</button>`);
    }

    if (booking.status === 'reserved') {
        buttons.unshift(`<button type="button" data-checkin-booking="${booking.id}">Check in</button>`);
    }

    if (booking.status === 'checked_in') {
        buttons.unshift(`<button type="button" data-checkout-booking="${booking.id}">Check out</button>`);
    }

    return buttons.join('');
}

function renderRow(booking) {
    return `
        <tr>
            <td><strong>${escapeHtml(booking.guest_name)}</strong><br><span class="muted">${escapeHtml(booking.guest_email)}</span></td>
            <td>
                <div>${escapeHtml(booking.room?.name || 'Room')}</div>
                <div class="muted">${escapeHtml(booking.reference_code || '-')}</div>
            </td>
            <td><div>${escapeHtml(stayDates(booking))}</div><div class="muted">${booking.guests_count} guests - ${formatMoney(booking.total_amount)}</div></td>
            <td>${statusBadge(booking.status)}</td>
            <td><div>${escapeHtml(formatLabel(booking.payment?.status || 'pending'))}</div><div class="muted">${escapeHtml(formatLabel(booking.payment?.method || '-'))}</div></td>
            <td>
                <div class="toolbar">
                    ${actionButtons(booking)}
                </div>
            </td>
        </tr>
    `;
}

function detailItem(label, value) {
    return `
        <div class="detail-item">
            <span>${escapeHtml(label)}</span>
            <strong>${escapeHtml(value || '-')}</strong>
        </div>
    `;
}

function showBookingDetails(booking) {
    els.bookingDialogTitle.textContent = booking.guest_name || 'Booking details';
    els.bookingDialogSubtitle.textContent = `${booking.room?.name || 'Room'} - ${stayDates(booking)}`;
    els.bookingDialogBody.innerHTML = [
        detailItem('Guest email', booking.guest_email),
        detailItem('Guest phone', booking.guest_phone),
        detailItem('Booking reference', booking.reference_code),
        detailItem('Status', formatLabel(booking.status)),
        detailItem('Room', booking.room?.name || 'Room'),
        detailItem('Stay', stayDates(booking)),
        detailItem('Guests', String(booking.guests_count || '-')),
        detailItem('Total amount', formatMoney(booking.total_amount)),
        detailItem('Payment status', formatLabel(booking.payment?.status || 'pending')),
        detailItem('Payment method', formatLabel(booking.payment?.method || '-')),
        detailItem('Payment reference', booking.payment?.reference_number || '-'),
        detailItem('Special requests', booking.special_requests || '-'),
    ].join('');
    els.bookingDialog.showModal();
}

function showPaymentDialog(booking) {
    els.paymentId.value = booking.payment?.id || '';
    els.paymentMethod.value = booking.payment?.method || 'cash';
    els.paymentDialogTitle.textContent = `Pay ${booking.guest_name || 'booking'}`;
    els.paymentDialogSubtitle.textContent = `${booking.reference_code || 'Booking'} - ${formatMoney(booking.payment?.amount || booking.total_amount)}`;
    els.paymentDialog.showModal();
}

function showBookingConfirmDialog({ title, message, requestPath, successMessage, confirmLabel }) {
    pendingBookingAction = { requestPath, successMessage };
    els.bookingConfirmTitle.textContent = title;
    els.bookingConfirmMessage.textContent = message;
    els.confirmBookingAction.textContent = confirmLabel || 'Confirm';
    els.bookingConfirmDialog.showModal();
}

async function loadBookings() {
    bookings = listFrom(await request('/bookings'));
    els.bookingList.innerHTML = bookings.length
        ? bookings.map(renderRow).join('')
        : '<tr><td colspan="6"><div class="empty-state">No reservations available.</div></td></tr>';
}

async function boot() {
    const user = await requireUser();
    if (!user) return;

    els.shell.innerHTML = renderShell({ active: 'bookings', user });
    document.getElementById('logoutAction')?.addEventListener('click', async () => {
        await logout();
        window.location.href = 'login.html';
    });

    await loadBookings();

    els.closeBookingDialog.addEventListener('click', () => {
        els.bookingDialog.close();
    });

    els.closePaymentDialog.addEventListener('click', () => {
        els.paymentDialog.close();
    });
    els.cancelBookingConfirm.addEventListener('click', () => {
        pendingBookingAction = null;
        els.bookingConfirmDialog.close();
    });
    els.cancelBookingAction.addEventListener('click', () => {
        pendingBookingAction = null;
        els.bookingConfirmDialog.close();
    });
    els.bookingConfirmDialog.addEventListener('close', () => {
        pendingBookingAction = null;
    });

    els.paymentForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const paymentId = els.paymentId.value;

        try {
            const payload = await request(`/payments/${paymentId}`, {
                method: 'PATCH',
                body: {
                    status: 'paid',
                    method: els.paymentMethod.value,
                },
            });

            els.paymentDialog.close();
            setMessage(payload.message || 'Payment marked as paid.', 'success');
            await loadBookings();
        } catch (error) {
            setMessage(error.message, 'error');
        }
    });
    els.bookingConfirmForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (!pendingBookingAction) {
            els.bookingConfirmDialog.close();
            return;
        }

        const action = pendingBookingAction;

        try {
            const payload = await request(action.requestPath, { method: 'POST' });
            els.bookingConfirmDialog.close();
            setMessage(payload.message || action.successMessage, 'success');
            await loadBookings();
        } catch (error) {
            els.bookingConfirmDialog.close();
            setMessage(error.message, 'error');
        }
    });

    document.body.addEventListener('click', async (event) => {
        const target = event.target;

        if (target.matches('[data-checkin-booking]')) {
            const id = target.getAttribute('data-checkin-booking');
            const booking = bookings.find((item) => String(item.id) === String(id));
            if (booking) {
                showBookingConfirmDialog({
                    title: 'Confirm check-in',
                    message: `Check in ${booking.guest_name}? This will mark the stay as active.`,
                    requestPath: `/bookings/${id}/check-in`,
                    successMessage: 'Guest checked in.',
                    confirmLabel: 'Check in',
                });
            }
            return;
        }

        if (target.matches('[data-checkout-booking]')) {
            const id = target.getAttribute('data-checkout-booking');
            const booking = bookings.find((item) => String(item.id) === String(id));
            if (booking) {
                showBookingConfirmDialog({
                    title: 'Confirm check-out',
                    message: `Check out ${booking.guest_name}? This will close the active stay.`,
                    requestPath: `/bookings/${id}/check-out`,
                    successMessage: 'Guest checked out.',
                    confirmLabel: 'Check out',
                });
            }
            return;
        }

        if (target.matches('[data-view-booking]')) {
            const id = target.getAttribute('data-view-booking');
            const booking = bookings.find((item) => String(item.id) === String(id));
            if (booking) showBookingDetails(booking);
            return;
        }

        if (target.matches('[data-pay-booking]')) {
            const id = target.getAttribute('data-pay-booking');
            const booking = bookings.find((item) => String(item.id) === String(id));
            if (booking) showPaymentDialog(booking);
        }
    });
}

boot().catch((error) => setMessage(error.message, 'error'));
