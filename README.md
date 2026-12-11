# Agac Telecare

Free telehealth preview: verified accounts, medical profile onboarding,
invitation-only doctor registration and review, on-demand matching,
private video consultation, structured clinical drafts and protected PDFs.

Clinical workflows remain restricted to fictional testing until clinical,
privacy, security and operational release approval.

- `backend/`: Laravel/MySQL, models, role-specific controllers, middleware,
  migrations, tests and public entry point.
- `frontend/`: native PHP pages by role, shared presentation components,
  locally compiled Tailwind and vanilla JavaScript.
- [Coding conventions](docs/coding-standards.md)
- [Rebuild plan](docs/rebuild-plan.md)
- [Local setup and release checks](backend/README.md)
- [Video integration](docs/video-integration.md)
- [Clinical documents](docs/clinical-documents.md)
- [Responsive interface](docs/responsive-interface.md)

Use a dedicated database. Back up existing data before applying forward
migrations. Main is the development source of truth.
