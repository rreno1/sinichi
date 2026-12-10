# Sinichi

Self-pay telehealth MVP: verified accounts, medical profile onboarding,
invitation-only doctor registration and review, on-demand matching,
private consultation workspace, structured clinical drafts and PDFs,
Xendit sandbox billing and doctor earnings accounting.

The MVP does not offer insurance or benefit deductions. All clinical and
paid workflows remain gated to fictional development testing. Live provider
credentials, production clinical approval, real media tests, secure signing,
settlement and payout readiness are outstanding.

- `backend/`: Laravel/MySQL, role-specific controllers, services, migrations,
  tests and public entry point.
- `frontend/`: native PHP pages by role, shared presentation components,
  locally compiled Tailwind and vanilla JavaScript; outside the document root.
- [Coding conventions](docs/coding-standards.md)
- [Rebuild plan](docs/rebuild-plan.md)
- [Local setup and release checks](backend/README.md)
- [Payment sandbox](docs/paid-rehearsal.md)
- [Financial review](docs/financial-review.md)
- [Video integration](docs/video-integration.md)
- [Clinical documents](docs/clinical-documents.md)
- [Responsive interface](docs/responsive-interface.md)

Use a dedicated database. For an existing rebuild database, back up first and
run normal forward migrations. Do not migrate or deploy over the existing
Hostinger environment. Main is the development source of truth.

## Deployment contract

Use the official [deployment contract](deploy/README.md) and the `Agac verified deployment` GitHub Actions workflow for a configured, dedicated preview environment. Never deploy by copying the repository into a public document root. See [AGENTS.md](AGENTS.md) for mandatory agent instructions.
