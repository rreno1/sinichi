# Sinichi engineering conventions

PESO (rreno1/peso) is the reference for organization and coding style, not
for telehealth domain logic. Do not change PESO or copy its secrets,
application data, deployment configuration or unrelated business code.

## Repository layout

- backend/app/Http/Controllers/{Auth,Patient,Doctor,Admin}: thin controllers
  per feature and role; use Laravel validation and authorization.
- backend/app/Models, Services, Http/Middleware, Notifications and Rules:
  shared business logic and explicit security boundaries.
- backend/routes, database/migrations and tests: versioned routes, MySQL
  schema changes, regression tests and browser journeys.
- frontend: feature-oriented presentation. Current Blade pages remain in
  frontend/views until parity is proven. Shared layout and components stay
  outside the document root during this transitional server-rendered phase.

## Target frontend (PESO pattern)

Migrate incrementally to plain PHP pages under frontend/auth,
frontend/patients, frontend/doctors and frontend/admin; reusable PHP includes
under frontend/components; local styles under frontend/assets/css/input.css,
output.css and style.css. Keep HTML and Tailwind utility classes in the page
and its feature-specific JavaScript near the bottom. Use a locally installed
Tailwind CLI and a committed npm lockfile and built output.css; no CDN, no
frontend framework, no unnecessary bundler. Keep reusable scripts/components
shared only when they genuinely serve multiple pages. Do not weaken CSP:
use a server-generated nonce for inline scripts and escape all data.

PESO has a separate PHP document root and a Laravel JSON API under /api/v1.
Sinichi currently serves protected Laravel views through backend/public.
Before adopting independent PHP hosting, implement and test authoritative
session/CSRF handling, role and record authorization, rate limits, sensitive
response headers, and API parity. Do not expose current private views
directly or introduce a second competing authentication flow.

## Development

Use PHP 8.4, Laravel, MySQL, Composer and Laravel Pint; retain the dependency
lockfiles. Maintain the existing mint design system, accessible controls,
responsive layouts and no-store behavior. Test changes in SQLite, MySQL
and Chromium; use synthetic data only until release approval.

Main is the integrated development branch. The legacy prototype and staging
commits are retained in Git history for reference, but their old application
trees (including simulated payments) are deliberately not restored. No
Hostinger deployment is authorized by this consolidation.
