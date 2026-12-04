# Sinichi — telehealth MVP foundation

Development prototype only. Do not use actual patient information, provide actual medical services, or deploy against the former hotel database. Start with a fresh database. The previous hotel implementation remains in Git history.

## Setup
- PHP 8.4+ with PDO MySQL and GD, Composer, MySQL 8.4 (InnoDB), Node 22.12+ (Node 24 recommended).
- In backend/: run composer install (use the committed lockfile), copy .env.example to .env, provision the dedicated MySQL database and restricted database user (see docs/mysql.md), set DB_PASSWORD, run php artisan key:generate and php artisan migrate, then php artisan serve.
- In frontend/: run npm ci, then npm run css:build when changing styles. Serve the PHP frontend through Herd as described in frontend/README.md. The legacy Vite preview remains available temporarily for parity checks.
- Verify with php artisan test in backend against the dedicated sinichi_test MySQL database and npm run build in frontend.
- Commit both lockfiles when dependencies change. CI installs the locked versions; do not deploy unlocked dependencies.

## Scope
Patient sign-in and basic onboarding, reusable unverified insurance profiles, request creation, CSR queue and atomic assignment, billing queue endpoints. No external insurance verification, actual calls, actual scheduling, claims processing or doctor consultation yet. Development-only demo staff accounts can be seeded. Production staff provisioning is not yet implemented.

Production blockers: identity verification, staff MFA, role provisioning, audit trails, encounter cancellation and lifecycle, clinical escalation and emergency guidance, retention and privacy controls, multi-facility isolation, clinical and billing workflows, security review, licensing and payer agreements. Consent checkbox is only a prototype acknowledgment, not clinical or legal consent.

## Development order
Database migrations → models and relationships → controllers → middleware → API routes (Sanctum) → frontend. Factories and seeders support synthetic data and tests.

For a new Laravel project, initialize API routing with `php artisan install:api`. Sinichi already contains Sanctum, the API route file and token migration; do not force-overwrite the existing routes. Browser requests use Sanctum stateful sessions and CSRF, never localStorage tokens.

## Local demo accounts
Set DEMO_PASSWORD to a unique password of at least 12 characters in backend/.env, then run `php artisan db:seed`. The local/testing seeder creates patient, csr, doctor, billing and admin @sinichi.test accounts and one synthetic encounter. It does not reset passwords on repeated runs. Do not expose a seeded environment publicly. All roles use the same locally configured password. No default credential is committed.

Controllers are organized directly by role or feature under app/Http/Controllers (Auth, Patient, CSR, Billing; future Doctor and Admin). API routes remain in routes/api.php. No Controllers/Api namespace.

## Patient onboarding phase
Patient profiles, dependent profiles, coverage details and encounter-specific assistance requests are supported. Existing demo profiles without an address must complete onboarding. Dependents' coverage is not automatically inherited from the account holder. Supporting documents, clinical consent and actual financial approvals are not implemented. All entries must be synthetic.

## Authentication and authorization
Only patients can self-register. The first administrator is provisioned with `php artisan sinichi:create-admin` from a trusted console (or use the local demo seeder). Onboard the administrator, then invite CSR, billing or doctor accounts via the admin workspace. Each invitation is single-use and expires after 24 hours; deliver the code securely out-of-band. Staff activate with their own password, then complete onboarding. No public role selection. All operational routes require active status and completed onboarding, plus the appropriate role.

This is still a synthetic-data prototype. Staff credential checks, email verification, MFA, invitation email transport and production-grade session revocation are not yet complete.

Password reset and authenticated password change use Laravel's password broker and session guard. Configure a trusted FRONTEND_ORIGIN and mail transport before testing actual email delivery; local log mailer is for synthetic testing only. Production requires HTTPS, secure cookies and database sessions. Password changes and resets revoke stored database sessions and API tokens as applicable.

## Current scope: lean telemedicine MVP
See docs/lean-mvp.md for the current scope; earlier roadmap sections describe superseded prototype phases. Four roles only: patient, CSR, doctor, admin. The demo seeder now creates a synthetic doctor shift but leaves the doctor offline. Sign in as doctor and go online; sign in as patient in a separate browser session to test matching. Start the scheduler with `php artisan schedule:work` in a separate backend terminal. Five-minute requests expire without a video connection; no actual care or money is collected. The previous separate billing account is suspended by migration.

## Identity verification (synthetic data only)
PHP GD is required. Capture demo card and selfie via the browser camera, submit for administrator review, and unlock review with a recent password confirmation. Identity and membership approval are required before urgent-care dispatch. Evidence is encrypted in a separate database table, accessed only via audited admin routes and deleted after a review decision. Do not use real patient data. Production identity endpoints are deliberately disabled until privacy, security and credential review are complete.

## PhilHealth billing preview
Admin creates a reviewed clinic-specific rule version using an official source and synthetic partner agreement reference; no live tariff is seeded. CSR claims a case, independently confirms encounter eligibility and prior annual co-payments, then receives a server-calculated draft. Patients can view a non-payable estimate. Rule review is due within 31 days. No live deductions, collection, finalization or PhilHealth claims are enabled. See docs/lean-mvp.md.

## Optional PhilHealth and clinical notes
Use an alternate government ID for identity-only onboarding; a patient can add PhilHealth later. Self-pay requires a configured fee and explicit acceptance. Clinical notes are a synthetic-only, encrypted, encounter-scoped draft workflow. Prototype attestation is not a legal digital signature and does not complete the encounter or authorize payment. See docs/lean-mvp.md.

## Private video prototype
Health profile must be saved during onboarding before identity approval and dispatch. To test video, run the scheduler and use two separate browser sessions (patient and doctor) on a secure origin. Approve synthetic identity, go online during a doctor shift, request care, accept, and let the patient accept encounter consent. Both parties must explicitly join and grant media permission. Local direct ICE has no external STUN service; cross-network testing requires an operator-controlled coturn server configured with VIDEO_TURN_URL and VIDEO_TURN_SECRET (minimum 32 characters). Use TLS-secured infrastructure; do not commit secrets. The backend stores encrypted temporary SDP, not video/audio recordings. No real medical service, payment or payout. Browser media and TURN tests must be performed before launch.

## Clinical document previews
Doctors can create synthetic prescription/referral previews once the clinical record is attested, review completed encounters, append note corrections and void document previews without overwriting originals. Patients see their own previews and summary amendments. No printing, dispensing, genuine digital signatures or production use is supported. See docs/lean-mvp.md.

## Financial simulation
Completed synthetic encounters create an immutable self-pay invoice where applicable and a pending doctor earning from the assigned shift. CSR may finalize a confirmed, reconciled covered invoice. Patient payment, full refund and payout actions simulate entries only; no gateway or real funds. Admin/doctor finance screens and scoped patient invoices are available locally. See docs/lean-mvp.md.

## Card-only authorization and capture (replaces post-consultation demo checkout)
Visa and Mastercard only. After a doctor accepts, open billing and simulate authorization of the confirmed server price. Covered charges must be reconciled before the call. The video API requires active authorization or a confirmed zero charge. Successful documented completion captures the simulation once; expiry/cancellation releases the authorization. No real card data, gateway or funds. See docs/lean-mvp.md.

## Workspace refinement
Responsive patient and staff workspace, synthetic-use warning, stable history rendering, and a minimal patient-scoped care-status polling endpoint. Active requests poll every four seconds, idle patients every twelve seconds; offline doctors use read-only status checks every fifteen seconds, online doctors retain five-second heartbeats. No external UI libraries or trackers added. Legacy unrouted billing/dependent controllers removed; historical data schema retained.

## Standalone PHP frontend migration
See [frontend/README.md](frontend/README.md) for the new PESO-style Herd setup. The former Vite SPA remains temporarily available during parity verification. Do not deploy either interface publicly.
