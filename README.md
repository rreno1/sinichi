# Sinichi

Clean telehealth MVP rebuild: verified patient accounts, resumable medical
profile onboarding, and invitation-only doctor accounts. Doctor credentials,
approval, dispatch, consultation rooms, clinical documents and real billing
are subsequent release gates. No demo billing or legacy prototype features
are enabled.

- `backend/`: Laravel/MySQL, controllers by role, models, services, middleware,
  migrations, tests and public entry point.
- `frontend/views/`: current server-rendered pages by role and shared
  presentation components, outside the web document root.
- [Coding conventions](docs/coding-standards.md)
- [Rebuild plan](docs/rebuild-plan.md)
- [Doctor account foundation](docs/doctor-rebuild.md)
- [Local setup and release checks](backend/README.md)

Use a dedicated empty database for the rebuild. Do not migrate or deploy over
the existing Hostinger environment. Main is the development source of truth.
