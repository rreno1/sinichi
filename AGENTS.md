# Agac Telecare engineering and deployment contract

Follow docs/coding-standards.md and deploy/README.md. Main is the integrated development source; do not deploy an unreviewed branch.

- When asked to deploy, use the official GitHub Actions workflow **Agac verified deployment**, on main, with the requested exact commit. No improvised git pull, file manager copy, alternative host, direct webroot clone or cache-only "deployment".
- If the workflow is unavailable, unconfigured, fails or is still running, report its exact status and blocker; never claim success. Do not bypass checks or modify environment flags to make a deployment pass.
- Verify means run the official release command verify with the expected SHA; rollback means use the official rollback operation for a verified schema-compatible release. Never run destructive database rollbacks or automatically retry uncertain payment provider mutations.
- Maintain backend/ Laravel, frontend/ native PHP outside backend/public, role-specific pages, /api/v1 contracts, committed Composer and npm lockfiles. Only backend/public is web-accessible. Keep existing protected route, permission, clinical rehearsal and payment gates.
- For any change to paths, public assets, runtime versions, build commands, dependencies, schema, authentication, environment configuration, or deployment tooling, update corresponding contract/tests/docs in the same PR. Do not weaken the contract silently. For changes to protected paths, require owner review.
- Every rejected input or failed operation must not advance to a success state. Include negative tests, keep unique and transactional constraints, run all CI gates, and preserve privacy. Never commit secrets or real patient data.
- Use dedicated environments and synthetic data. Never repurpose existing Hostinger databases or directories. No deployment grants permission to enable live medical or payment workflows.
