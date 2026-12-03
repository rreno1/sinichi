# MySQL development and verification

Sinichi uses MySQL 8.4 with InnoDB, strict SQL mode and utf8mb4. Use dedicated schemas and accounts; never reuse the former hotel database or PESO's database. Provision locally with a DBA account (replace passwords before executing):

```sql
CREATE DATABASE sinichi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE sinichi_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'sinichi_app'@'localhost' IDENTIFIED BY '<unique-development-password>';
CREATE USER 'sinichi_test'@'localhost' IDENTIFIED BY '<different-test-password>';
GRANT ALL PRIVILEGES ON sinichi.* TO 'sinichi_app'@'localhost';
GRANT ALL PRIVILEGES ON sinichi_test.* TO 'sinichi_test'@'localhost';
```

These are local schema-scoped development/migration grants, not production runtime grants. Use a separate migration principal in production and restrict runtime to the required CRUD operations. Never commit credentials. For remote MySQL configure TLS and network restrictions. Keep port 3306 private.

Copy backend/.env.example to backend/.env, set DB_PASSWORD, install dependencies, run php artisan key:generate, then php artisan migrate. Existing SQLite files are not imported or deleted. Existing synthetic data must be explicitly migrated if required; do not copy ciphertext without preserving its encryption key. Never use real clinical data in this prototype.

For local tests copy .env to .env.testing, set APP_ENV=testing, DB_CONNECTION=mysql, DB_DATABASE=sinichi_test, DB_USERNAME=sinichi_test, DB_PASSWORD to the test password, and clear DB_URL. Run php artisan config:clear and php artisan test. Tests intentionally rebuild the test schema. The test application refuses any other database name or driver. CI starts a disposable MySQL 8.4 service.

The optimization migration adds nonunique composite indexes for dispatch deadlines, FIFO matching, patient history and retention. Measure with EXPLAIN ANALYZE and synthetic workload before adding further indexes. MySQL transactions retain the existing dispatch lock to serialize assignment and financial transitions. Do not remove that lock without concurrency tests.
