# Sinichi security launch gate

**Status: closed.** Only synthetic local/test use. Do not deploy with APP_ENV=local or testing.

## Required before external integration / launch
- Use a private test environment with synthetic data, trusted hosts, HTTPS, HSTS after validation, reverse-proxy request and timeout limits; expose only public web root, never .env/storage/vendor or database.
- APP_DEBUG=false; restrict network access, database credentials and backup access. Store APP_KEY, TURN and future gateway secrets in a secret manager; plan rotation, separate clinical/evidence keys, backup retention and restoration.
- Test MFA setup/replay, email verification, CSRF, cross-account resource access, stale sessions, suspension during active calls, password reset, device and multi-tab behavior. TOTP is not phishing-resistant; plan passkeys for privileged access. Document staff recovery, dual approval and offboarding.
- No external medical/financial data until DPO privacy impact assessment, clinic agreement, retention and incident/breach response policy, independent penetration test and remediation. Restrict audit log access and retention; external immutable audit sink still needed.
- Validate actual TURN connectivity and media shutdown/revocation; enforce relay-only production design. Media reports are not proof of rendered care. Require manual handling for interrupted cases.
- Real gateway: hosted checkout, issuer/network verification, 3DS, authenticated webhook replay protection, idempotent provider API calls, asynchronous reconciliation, authorization expiry, refunds and payout segregation. No PAN/CVV in application. Never trust frontend payment success.
- Commit reviewed dependency lockfiles, pin reviewed CI actions by immutable SHA, enable secret scanning, dependency alerts and protected branches; run dependency audits and adversarial tests. Verify MySQL transactions and concurrency under load.
- Configure secure mail, delivery monitoring and recovery; array mailer in local does not send mail. Use separate credentials for each environment.
- Clinical signatures, controlled-medication screening, partner claims and retention remain unresolved. No real medical records or prescription issuance.

## Verification added
- Independent PHP workers contend for one doctor on isolated MySQL; require one success and one conflict, exactly one offer. CI runs a synthetic 1,000-history-row status profile and reports latency, query count and process peak memory (not production SLOs).
- Browser smoke: Vite preview guest sign-in mount at desktop and mobile sizes, without a running backend. Full authenticated browser flow, accessibility audit, screenshots, real WebRTC/TURN testing and load testing remain required.
- Regression cases: missing dispatch lock, production API disabled, suspension during call and authorization expiry; frontend revocation cleanup and bounded network waits.

## Authenticated browser gate
A separate CI step boots actual Laravel, MySQL and Vite preview with disposable demo data and two isolated Chrome sessions. It exercises staff MFA enrollment, patient self-pay, doctor assignment, consent, fake camera/microphone WebRTC, note attestation, simulated capture, patient summary and logout. Screenshots are synthetic dashboard views only, captured after authentication, never during MFA enrollment. This is not an external TURN test, real payment test or independent security certification.
