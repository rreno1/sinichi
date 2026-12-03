# Development workflow

1. Database: design migrations, foreign keys, indexes and data lifecycle.
2. Models: define relationships, casts, fillable/hidden attributes.
3. Controllers: implement business rules and request validation.
4. Middleware: authenticate and enforce role/authorization boundaries.
5. API: initialize new projects with php artisan install:api, then implement routes with Sanctum.
6. Frontend: consume validated APIs; no direct database access.
7. Factories and seeders: generate synthetic data only, then test each layer.

For existing Sinichi, preserve installed Sanctum and routes. No government API automation in MVP. Never seed production or use real patient records during development.
