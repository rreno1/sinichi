# Free consultation preview release checklist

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
- Configure a dedicated TURN relay and test two-device media using fictional data.
- Keep clinical production gates closed.

## Before any real clinical launch

- Clinician-approved emergency handling, consent, age/guardian rules,
  credential checks, secure evidence handling, clinical document signing,
  interruptions, retention, privacy and security review.
- Test real network resilience, mobile devices, MySQL concurrency, backups,
  recovery, queue/scheduler health, monitoring and operational procedures.
- Obtain clinical, legal, security and business sign-off before enabling real
  accounts or medical records. No release flag bypass.

