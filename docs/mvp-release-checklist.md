# Self-pay MVP release checklist

Scope: patient, doctor, Operations staff and administrator. Premium / My Doctor
is coming soon; no insurance. No mandatory MFA. Account activation uses
email verification codes and passwords; existing patient, doctor and staff
email recovery links are single-use. Admin recovery remains operator-managed.
Do not confuse email verification with proof of identity or MFA. Preserve
rate limits, password hashing, session revocation, CSRF, reauthentication
and least privilege. Review privileged-account risk and applicable security
requirements before real data is accepted.

## Before a fictional staging demonstration

- Passing PHP lint, formatting, dependency audit, SQLite and MySQL tests,
  Chromium journeys, and synthetic isolation on the exact release commit.
- Separate domain, database, app key, SMTP test inbox and queue/scheduler.
  Never overwrite PESO or existing production data.
- Build locked frontend assets; serve only backend/public over HTTPS.
- Configure Xendit development credentials and a dedicated TURN relay in a
  restricted test environment; test authorization, capture, cancellation,
  interrupted payments and real two-device media using fictional data.
- Keep production and live-payment gates closed.

## Before any real clinical launch

- Clinician-approved emergency handling, consent, age/guardian rules,
  credential checks, secure evidence handling, clinical document signing,
  interruptions, retention, privacy and security review.
- Confirm Xendit merchant acceptance, card schemes, actual fee/doctor share,
  real saved-card authorization and issuer 3DS validation, refunds/disputes, settlement, payout
  authorization and reconciliation. Never treat a sandbox statement as money.
- Test real network resilience, mobile devices, MySQL concurrency, backups,
  recovery, queue/scheduler health, monitoring and operational procedures.
- Obtain clinical, legal, security and business sign-off before enabling real
  accounts, medical records or payments. No release flag bypass.

