# Agac Telecare: isolated Xendit payment sandbox

This is for fictional accounts and Xendit Test Mode only. It is **not** the
existing synthetic preview, and it is not a switch to enable payments in
production. Never reuse the existing Sinichi host, database or keys, or any
PESO resources.

## Before opening the test site

- Use a separately approved HTTPS hostname, application directory, fresh
  MySQL database/user and fresh Laravel APP_KEY. Serve only backend/public;
  keep the sibling frontend and private configuration outside the docroot.
- Use a web server that preserves the real HTTPS scheme and Basic
  Authorization header for PHP. Do not trust forwarded headers from
  arbitrary clients or log Authorization or x-callback-token. Static assets
  must contain no private data. Test the protection from a second browser.
- Generate a unique random tester password with at least 32 random bytes.
  Store its lowercase SHA-256 hex digest in the private environment; do not
  reuse a password, use a human-chosen phrase, or share it in chat. The Basic
  Auth username is agac-uat. Testers still need separate fictional app accounts
  with the correct roles. Restrict tester access further at the edge where
  feasible without obstructing the authenticated provider callback.
- Use an isolated queue worker and run the scheduler every minute for
  reconciliation. MAIL_MAILER=array prevents real mail; use approved,
  pre-provisioned fictional users. Media and Premium stay off. Use no real
  identity, health, financial or card information.

Set these values privately after provisioning. Replace all example values.
Leave the gate off in every other environment. Do not relabel any deployed
environment as local or testing.

```dotenv
APP_ENV=staging
APP_DEBUG=false
APP_URL=https://payments-sandbox.example.test
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
MAIL_MAILER=array
SINICHI_SYNTHETIC_PILOT=false
SINICHI_PAYMENT_SANDBOX=true
SINICHI_PAYMENT_SANDBOX_PASSWORD_HASH=
SINICHI_DOCTOR_REVIEW=true
SINICHI_CONSULTATION_REHEARSAL=true
SINICHI_VIDEO_ENABLED=false
SINICHI_PREMIUM_REHEARSAL=false
XENDIT_ENABLED=false
XENDIT_RETURN_ORIGIN=https://payments-sandbox.example.test
XENDIT_BUSINESS_ID=
XENDIT_WEBHOOK_TOKEN=
XENDIT_SECRET_KEY=
XENDIT_PAID_REHEARSAL=false
XENDIT_SAVED_CARD_REHEARSAL=false
```

## Acceptance gates

1. Outside the test browser, verify the app returns 401 without tester
   credentials and fails closed on HTTP or an unexpected host. Verify the
   webhook alone is exempt from tester credentials, and rejects requests
   without the provider token after Xendit is enabled.
2. Configure test credentials privately, enable XENDIT_ENABLED only on the
   isolated host, and set the exact HTTPS /webhooks/xendit in Test Mode for
   payment_session.completed and payment_session.expired. Do not change an
   existing project's webhook. Confirm callback receipt and final API
   reconciliation; a checkout redirect is not proof of success.
3. Run Xendit's official sandbox Visa, Mastercard and JCB scenarios. Verify
   saving/removal, correct token association, and expiry. Enable
   XENDIT_PAID_REHEARSAL only with approved fictional centavo amounts, then
   verify manual authorization, no early matching, no capture before the
   doctor's ready state and the patient's confirmation, exactly one capture
   and earnings entry, and cancellation/release without capture. Record actual
   sandbox outcomes separately from mocks.
4. Keep saved-card authorization off until provider responses and 3DS hosts
   are verified. Never add wildcard destinations or bypass 3DS. After that
   separate gate is cleared, rehearse saved-card authorization and failure.
5. Confirm the exact production build refuses the Xendit callback and does
   not render the consultation payment UI with rehearsal flags off. The
   production environment must refuse payment rehearsal even if the staging
   flags are copied. Never test production with a real card or API key.
6. Do not merge or deploy until provider-backed staging acceptance and the
   production safety check pass. Keep the staging and stable release targets
   separate. Before actual deployment verify the target, backup/rollback and
   post-deploy checks. Retire the sandbox, test key and callback when done.

[Xendit Test Mode card scenarios](https://docs.xendit.co/docs/cards-simulate-card-scenarios)
