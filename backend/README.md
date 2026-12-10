# Sinichi account foundation

1. Use PHP 8.4, Composer, MySQL, and an **empty dedicated** database. From
   `backend/`, run `composer install`, copy `.env.example` to `.env`, and set
   its DB credentials for the **new** database. Do not reuse the existing staging
   database or apply the rebuild migrations to it.
2. Run `php artisan key:generate` and `php artisan migrate`. No seeder is needed.
   Retain the same application key between releases and use separate keys in
   each environment.
3. Point the web document root at `backend/public` and deploy the sibling
   `frontend` directory alongside it (not inside the document root).
   Use the canonical HTTPS URL for `APP_URL`, turn debug off, and retain the
   secure, HttpOnly, same-site session cookie. For a strictly local HTTP test
   only, use `SESSION_SECURE_COOKIE=false`. Do not copy it to a deployed host.
4. Configure a verified sender and authenticated SMTP; use a local SMTP sink for
   development. Keep credentials in the deployment's secret environment, not
   the repository. Never use the log transport for real account mail.
5. Run a supervised queue worker for verification and recovery email. Example:
   `php artisan queue:work --sleep=1 --timeout=30`. Both notification jobs are
   encrypted at rest. Monitor failed jobs without exposing tokens or personal
   data. Run `php artisan schedule:run` every minute to prune expired pending
   registrations. Keep the web/worker clock and cache consistent.
6. Run `php artisan test` (isolated SQLite by default) and the GitHub Actions
   MySQL job. Before publishing accounts on any host, prove register → inbox
   → confirm → login → logout → reset through a controlled inbox and the
   deployed HTTPS URL. Verify failure/retry handling and document who owns the
   queue and sender. A passing local SMTP smoke is not proof of delivery with
   the production sender.

## Account state and privacy

Registration records in a private database table are short lived. The password
is hashed; the verification value is verified against a server-keyed digest and
bound to the initiating browser session. The account row is created only after
successful verification. Pending records expire after ten minutes, with a
bounded attempt count, one-minute resend cooldown, and external rate limits.
Successful patient email verification creates an authenticated session and regenerates its identifier. Patient routes use
Laravel's browser session, CSRF, session authentication, and explicit
verified-patient authorization. Recovery uses a single-use Laravel broker
token and invalidates database sessions when the password changes.

Completing medical onboarding opens the dashboard; optional card setup remains
available from the account menu and never blocks access to the dashboard.

The rebuild stores encrypted patient medical-profile versions and provides
invitation-only doctor accounts. Credential review, consultation, video and
payment workflows are gated development rehearsals. The MVP is self-pay only;
no insurance enrollment, claims or deductions are available. Do not serve real
patients before clinical and organizational release gates are signed off.
For an existing dedicated rebuild database, back up first and use normal
forward migrations. Migration 2026_12_05_001000 removes retired coverage
preferences and unused discount columns while keeping settlement and payment
records. It refuses unexpected nonzero legacy adjustments. Rolling back schema
does not recover discarded test preferences.

## Repeat the browser smoke test

The CI workflow runs the full browser journey against a fresh local SQLite
database and a loopback SMTP sink. Run `bash tests/Browser/run.sh` from this
directory with `aiosmtpd` available to Python and Playwright 1.57 available to
Node. Install its Chromium browser or set `SINICHI_CHROMIUM` to a local Chromium
binary. The harness never uses the production mailbox, database, or preview URL.

## Isolated synthetic preview

Set `SINICHI_SYNTHETIC_PILOT=true` only in a separate test deployment so public
registration, verification and reset routes are not registered, and every
page warns against entering real information. Use a new application key,
database and a manually provisioned synthetic patient. Authenticated access
is still required. Do not point this mode at shared staging or patient data.
