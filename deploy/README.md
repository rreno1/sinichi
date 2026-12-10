# Agac deployment contract (v1)

One entry point: `bash deploy/release.sh preflight`, `deploy <sha>`, `verify <sha>`, or `rollback <sha>`. GitHub Actions is the normal entry point; only a successfully verified main commit may be deployed. No Git push alone is deployment.

## One-time operator setup (not performed by CI)

The existing README prohibits overwriting the legacy Hostinger environment. Provision a **dedicated** release target and database with PHP 8.4, Composer 2, Node 22, npm, GNU coreutils, bash, git, flock and curl. Confirm SSH, web PHP, symlink support, permissions, HTTPS, queue supervision and scheduler. Do not guess paths. If Hostinger does not support the symlink layout, stop and review a different adapter; do not copy the repository into public_html.

Private root (outside any served directory): repo.git (bare read-only deploy clone of rreno1/sinichi), releases/<full SHA>, shared/.env (0600), shared/app, shared/logs, current (atomic symlink), check-host and restart-workers (owner-controlled executable hooks). Set the web document root to current/backend/public, or a provider-managed symlink resolving there. No .env, frontend, vendor, Git or storage exposed. Never symlink all of storage or share compiled view/cache files. Persistent data is shared only as specified; database sessions, cache and queue are required.

Create ~/.config/agac-deploy/host.env (owner-only mode 0600; not in repo) with AGAC_ROOT, AGAC_DOCUMENT_ROOT, AGAC_URL (canonical HTTPS origin), AGAC_DB (dedicated database), optional AGAC_PHP and AGAC_COMPOSER. Configure APP_ENV=production, APP_DEBUG=false, persistent existing APP_KEY, secure/encrypted sessions, database session/cache/queue, MySQL dedicated DB. Keep clinical/payment/video flags and provider credentials off. SINICHI_SYNTHETIC_PILOT=true is mandatory for this adapter and is checked at runtime. Public registration, verification and password-reset routes must remain disabled. Account testing requires a separate explicitly authorized private target with controlled mail and its own reviewed deployment contract; never disable synthetic isolation to make this workflow pass. This adapter is not a clinical launch or the older private-video branch.

Bootstrap the first release manually in a dedicated environment, after reviewed backup and forward migrations, exact commit build, and runtime and HTTPS validation. The initial managed release must have .release-sha and .ready and contain the deployment contract. Configure the owner-reviewed check-host hook to verify the webroot/SSH boundary, preview isolation, worker and scheduler readiness. Configure restart-workers to restart supervised workers and verify they run the passed release; scheduler uses current/backend/artisan. Do not use no-op hooks. Validate hooks on this exact host. First release setup is deliberately not automated over an unknown site.

GitHub environment **agac-preview**: require owner review and restrict to main. Add secrets AGAC_SSH_KEY (dedicated deployment key), AGAC_KNOWN_HOSTS (verified host public key), and environment variables AGAC_SSH_HOST, AGAC_SSH_USER, AGAC_SSH_PORT. No password, no host-key skipping. The account must have a read-only GitHub deployment key for repo.git. GitHub Actions sends the reviewed main script over SSH; host-local config is authoritative. Set branch protection on main to require pull requests and both account and deployment-contract checks; CODEOWNERS is not itself enforcement.

## Release behavior

Lock concurrent releases; validate exact main SHA and environment; archive only tracked files into a new private release; audit and install Composer lock, build Tailwind from npm lock, cache config/views, verify migration history and runtime, switch current atomically, restart supervised workers, verify dynamic release SHA, Laravel health, login and CSS over HTTPS. On a failed post-switch check restore the prior application release and report failure, not success. If restoration also fails, stop and require operator intervention. No secret outputs; no server database or environment changes by default.

Schema changes deliberately block automatic deployment (including rollback) until a reviewed backup/restore rehearsal, maintenance window, explicit forward migration and compatible release procedure exist. Do not edit applied migrations, invoke migrate:fresh, or roll back data destructively. The current adapter does not automate first-time provisioning, migrations, external provider reconciliation or server backup restoration. Preserve release directories; do not delete the current or previous release automatically. An incomplete release directory blocks retries until inspected and safely removed by an operator. A successful synthetic smoke is not proof of real email, video or payments.

Contract changes require the same PR to update tests, documentation and deployment configuration. Test on a dedicated disposable Hostinger target before enabling the environment. Do not bypass audit, CI, or private preview gates.

### Automated release simulation

`bash deploy/test-release.sh` exercises an isolated mock host: exact release selection, verification, rollback, failed-health recovery, and stale-commit refusal. It does not replace the real Hostinger acceptance test.

The PHP feature suite also exercises the dynamic release marker, including missing and invalid markers. Release acceptance requires the full application suite on the integrated main code, not only the shell simulation.
