# Premium membership — coming soon

The self-pay MVP shows Premium on the dashboard and in the account menu.
The information page explains planned scheduled consultations with in-house
doctors. No price, launch date, subscription purchase, or public booking is
offered. The Schedule a Doctor button remains disabled for every patient.
On-demand self-pay consultations do not require a subscription.

## Internal foundation

The new tables store membership entitlement periods and unique provider
references, administrator-designated in-house doctors, published time slots,
and appointment reservations/cancellations. Scheduling is an internal service
only; it is disabled by default and requires the existing fictional local/test
consultation gates plus SINICHI_PREMIUM_REHEARSAL=true. No real membership
activation or patient booking route exists. Test-only fixtures exercise
membership periods, doctor approval and licensing, overlapping time slots,
patient conflicts, duplicate booking, cancellation ownership, and the
disabled public surface.

Times are stored in UTC. The entitlement must be active when reserving and
extend through the appointment end. An administrator cannot remove a doctor's
in-house designation while future reservations remain. The existing shared
transaction lock serializes scheduling writes. No financial or clinical
record is created by reserving a slot.

## Before launch

- Confirm commercial terms, pricing, subscription renewal and cancellation,
  and which services or consultation fees are included.
- Implement provider-verified subscription activation, expiry, refunds and
  revocation. Do not grant entitlement from a redirect or saved card alone.
- Build administrator and doctor calendar interfaces, patient booking and
  cancellation/rescheduling, timezone presentation, reminders, and no-show
  handling.
- Integrate appointment reservations with dispatch so on-demand sessions do
  not conflict with scheduled appointments; link scheduled visits to the
  existing private consultation and payment lifecycle.
- Recheck entitlement, credentials and attendance at appointment start.
- Test true concurrency, notifications, clinical safety, provider payments
  and production privacy/security controls.

The feature must remain coming soon until these requirements are complete.
