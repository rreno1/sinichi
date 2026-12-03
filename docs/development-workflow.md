# Development workflow

1. Database: design migrations, foreign keys, indexes and data lifecycle.
2. Models: define relationships, casts, fillable/hidden attributes.
3. Controllers: group directly by role or feature (Auth, Patient, CSR, Billing, Doctor, Admin), never under an Api folder; implement business rules and request validation.
4. Middleware: authenticate and enforce role/authorization boundaries.
5. API: initialize new projects with php artisan install:api, then implement routes with Sanctum.
6. Frontend: use HTML, Tailwind CSS and vanilla JavaScript; consume validated APIs; no direct database access.
7. Factories and seeders: generate synthetic data only, then test each layer.

For existing Sinichi, preserve installed Sanctum and routes. No government API automation in MVP. Never seed production or use real patient records during development.

MySQL 8.4/InnoDB is the supported primary database; run integration tests against an isolated `sinichi_test` schema. See [MySQL setup](mysql.md). Never point the test runner at operational data.
