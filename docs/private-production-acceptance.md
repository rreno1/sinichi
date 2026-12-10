# Private acceptance on Agac's production server

This opt-in mode runs the full workflow with Laravel in `production` on the existing HTTPS deployment, behind an additional owner access check. It does not authorize a public clinical launch. Never use a live Xendit key, real patient data, or real cards. The standard production restrictions remain when the mode is off. The existing video-only mode remains unchanged.

## Activation checklist

- Build the exact reviewed commit. Preserve the previous routing, environment, app key and application directory for rollback. If replacing the existing preview, do not copy its database or reuse its session cookie. Use a dedicated MySQL DB, private application key, migrations and fictional fixtures.
- Set `APP_ENV=production`, `APP_DEBUG=false`, the exact canonical HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, and a new session cookie name. Set `SINICHI_OWNER_TEST_DATABASE` to the dedicated DB name, identical to `DB_DATABASE`, without a DB URL override.
- Generate a high-entropy owner access password privately (32 random bytes), set its SHA-256 digest as `SINICHI_OWNER_PASSWORD_HASH`, and use the username `agac-owner` for the extra prompt. Keep ingress private; this app-level check is additional protection. Do not log the credentials.
- Privately configure the verified SMTP sender with certificate-verified SMTPS, `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtps`, and `QUEUE_CONNECTION=sync` for the low-volume test. Set `SINICHI_OWNER_EMAIL_RECIPIENTS` to an explicit comma-separated list of up to 12 controlled inboxes. Use suitable test email aliases for registration, doctor invitations, and password recovery.
- Enable `SINICHI_DOCTOR_REVIEW`, `SINICHI_CONSULTATION_REHEARSAL`, `SINICHI_VIDEO_ENABLED`, `XENDIT_ENABLED`, and `XENDIT_PAID_REHEARSAL`. Provide the verified Turnix token and region, development Xendit key, business ID, webhook token and positive sandbox fee and doctor share in centavos. Set `XENDIT_RETURN_ORIGIN` to `APP_URL`. Never enable live or saved-card authorization or Premium here.
- Keep the synthetic-only and video-only flags off. Set `SINICHI_OWNER_ACCEPTANCE=true` only after the above checks. Route the app through `backend/public`, preserve the Authorization header, and allow the exact Xendit callback path to reach Laravel. The callback must pass the provider token even though it does not require the owner password.
- Verify guest requests receive 401, misconfiguration fails closed, nonallowlisted email cannot send, and callbacks with invalid tokens get rejected. From a clean profile test registration → inbox code → sign-in → approved doctor → sandbox authorization → matching → two-way call → patient-confirmed completion → one capture. Also test cancellation/release, duplicate callbacks, and reconnect. Do not switch the existing site before passing exact-commit checks and preparing rollback.

Keep provider credentials out of GitHub, deployment output and chat. Public clinical and business approval is separate.

## Free private mode

Set `SINICHI_OWNER_FREE=true` only with the private owner acceptance gate, dedicated database, controlled mailbox, and video relay ready. Disable Xendit and both paid flags, leave all Xendit credentials and return origin unset, and set consultation and doctor fees to zero. Card setup, payment actions, and callbacks are unavailable. Use the exact HTTPS deployment origin, separate application key and session cookie, and fictional records. This mode is not a public clinical launch.

### Free pilot sign-in

The free pilot uses the normal Agac account sign-in for approved `SINICHI_OWNER_EMAIL_RECIPIENTS`. Keep that list limited to controlled test accounts. Existing role checks, verified accounts, secure sessions, CSRF and rate limits still apply. Guest access is limited to account entry and recovery screens. The separate browser password is not requested in this mode. `SINICHI_OWNER_APP_SIGN_IN=false` restores the previous browser gate for rollback; paid rehearsal still requires the browser gate.
