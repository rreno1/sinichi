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
  notifications, expiry/suspension checks, doctor MFA and recovery, and guided
  onboarding. The 12–24 hour review target starts only after evidence is
  submitted. The operator command is not an administrator portal.
- Do not enable Start Consulting until approval, onboarding, reliable presence,
  atomic dispatch and emergency routing are implemented. Do not enable patient
  matching until processor-confirmed authorization and safe cancellation are
  implemented. Keep clinical completion (patient confirmation after doctor
  readiness), call disconnection, capture and payout separate.
- No actual video, payment, PhilHealth, premium or scheduling integration in
  this change. Do not deploy to the production Hostinger account.
