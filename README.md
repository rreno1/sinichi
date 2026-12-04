# Sinichi

Sinichi's clean rebuild starts with the patient account foundation. This branch
does not deploy to the existing Hostinger preview and must not be migrated against
an existing Sinichi database. It contains no demo accounts, billing, or clinical
features. The verified patient sees an onboarding entry screen; the medical
profile is a separate milestone.

- `binichi/`: Laravel bootstrap, routes, controllers, services, models, tests,
  and public entry point.
- `finichi/views/`: server-rendered UI by feature, inside the original frontend
  directory and outside the public document root.
- [Rebuild plan](docs/rebuild-plan.md)
- [Account setup and release checks](binichi/README.md)
