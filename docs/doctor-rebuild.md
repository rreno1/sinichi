# Doctor rebuild — account foundation

This is the first implementation slice of the patient-to-doctor journey. It
does not enable consultations or collect real medical credentials.

- The trusted server operator runs `php artisan doctor:invite doctor@example.test`
  in backend. Privately share the displayed registration URL and invitation
  code with the intended physician. The code is email-bound, hashed at rest,
  expires after 24 hours and is consumed transactionally with verified account
  creation. Do not paste it into tickets or logs.
- The physician registers at /doctor/register, verifies a six-digit email
  code, and signs in at /doctor/login. Existing patient routes stay separate.
- The physician lands in a credentials-required workspace with consulting
  disabled. No professional approval is implied by email verification.
- The registration routes are disabled in the synthetic-only pilot. Use a
  separate development database and a local SMTP mailbox for tests.
- This initial slice deliberately verifies the email before collecting any
  professional evidence. The next slice must add secure credential submission,
  authenticated administrator review, official PRC verification, status-change
  notifications, expiry/suspension checks, role-specific email recovery, and guided
  onboarding. The 12–24 hour review target starts only after evidence is
  submitted. The operator command is not an administrator portal.
- Do not enable Start Consulting until approval, onboarding, reliable presence,
  atomic dispatch and emergency routing are implemented. Do not enable patient
  matching until processor-confirmed authorization and safe cancellation are
  implemented. Keep clinical completion (patient confirmation after doctor
  readiness), call disconnection, capture and payout separate.
- No actual video, payment, premium or scheduling integration in
  this initial change. Do not deploy to the production Hostinger account.

## Credential review development slice

Set SINICHI_DOCTOR_REVIEW=true only in a dedicated local or testing
environment with fictional data. The routes reject production and the
synthetic patient pilot. A trusted operator must provision a verified admin
account through the database/console; there is no public admin signup.
Review at /admin/login and /admin/doctors. Doctor invites still use the
existing artisan command.

Doctor applicants submit professional information and five required PDFs
(diploma, PRC card, registration certificate, ID, CV), with optional
good-standing and specialty evidence. Files are capped at 1 MB each, MIME
and extension checked, encrypted in the database, and downloaded only by
authorized reviewers. A keyed license digest prevents duplicate submissions.
Review decisions require password reauthentication and explicit independent
verification attestations for approval. This is not automated PRC verification.
Email notifications contain no credentials or decision details.

Approval unlocks a basic orientation acknowledgement, never consulting.
The 12–24 hour target is operational, not automatic approval. Before using
real evidence: implement malware scanning and quarantine,
review read-access audit logs, retention/deletion, backup/key management,
resubmission and suspension, credential renewal, production mail and review
policy. The orientation still needs actual media tests and payout setup.
Accounts use email verification and password sign-in without required MFA.
Review the residual privileged-account security risk before release.
