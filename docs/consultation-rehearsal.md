# Patient-to-doctor consultation workflow

Main is the sole development branch. PESO and the deployed Hostinger
environment are independent and must not be modified.

## Run the fictional development rehearsal

Use a separate local/testing database, no real patient or physician information,
and a local SMTP sink. Enable SINICHI_DOCTOR_REVIEW=true and
SINICHI_CONSULTATION_REHEARSAL=true. Both must be false on deployed hosts.
Run migrations, provision verified patient and approved/onboarded doctor
accounts, then use their dashboards in separate browser profiles.

By default the consultation record uses a zero fee and payment status not_required.
For the separately gated Xendit sandbox, see paid-rehearsal.md.
This is not a fake authorization, charge, refund, settlement, or payout.
No card number is accepted. The state machine is deliberately inaccessible
outside local/testing. All draft document pages are labeled fictional and
not valid medical documents. No clinical service is offered.

The doctor availability screen polls every five seconds; 45-second presence
leases prevent stale browsers from matching. The oldest eligible queued
request is offered, with a five-minute overall queue expiry and per-doctor
decline exclusion. A short transactional lock serializes matching and
state changes. The user may have only one active request; a doctor may
have only one active assignment. Explicit participant joining opens the
workspace. Notes and document drafts are encrypted; the patient sees
draft documents after successful completion. The doctor signals readiness,
and only the assigned patient can complete. Leaving/cancellation never
completes or charges a session. Clinical completion remains independent of
payment failure; capture is permitted only by the verified payment ledger.

## Not production-ready

- Real video: choose and provision a private video provider, implement short
  lived server-issued room grants, reconnect handling, TURN/device/network
  tests, actual session presence and independent room expiry. The browser-native relay-only implementation still requires a configured
  relay and actual media testing (see video-integration.md).
- Card payments: merchant account approval, fee and settlement policy, and
  provider-backed verification of the implemented hosted checkout are needed. Xendit documents hosted manual
  capture for cards (https://docs.xendit.co/docs/authorization-and-capture-flow-manual-capture);
  confirm card acceptance (Visa, Mastercard and JCB), supported currencies,
  authorization expiry, verified webhooks, status reconciliation, and
  idempotent capture and release. Do not activate before provider-backed tests.
- Complete valid digital signatures, post-issuance corrections and clinical
  review. Structured draft PDFs, pre-completion amendments and read audits
  are implemented; new free-text draft creation is retired.
- Complete emergency triage, adult/guardian policy, clinician review,
  credential scanning/renewal, retention and key management, interruption
  review, notification delivery, payouts, and premium policies.
- Add background notifications and automatic room entry; this first UI uses
  foreground polling and explicit join. Test multi-browser behavior and
  actual MySQL concurrency. The shared DB lock is intentionally simple and
  must be load-tested before scaling.
