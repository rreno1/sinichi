#!/usr/bin/env bash
# Single supported deployment entry point. Configuration stays outside Git and web root.
set -Eeuo pipefail
umask 077
die() { printf 'DEPLOY BLOCKED: %s\n' "$*" >&2; exit 1; }
mode=${1:-}; sha=${2:-}
[[ "$mode" =~ ^(preflight|deploy|verify|rollback)$ ]] || die 'usage: release.sh preflight|deploy|verify|rollback [40-character SHA]'
[[ "$mode" == preflight || "$sha" =~ ^[0-9a-f]{40}$ ]] || die 'exact commit SHA required'
cfg="$HOME/.config/agac-deploy/host.env"
[[ -f "$cfg" && ! -L "$cfg" && -O "$cfg" && "$(stat -c %a "$cfg")" == 600 ]] || die 'install owner-only host.env first'
# This is operator-owned shell configuration, not repository or user input.
source "$cfg"
: "${AGAC_ROOT:?private release root required}" "${AGAC_DOCUMENT_ROOT:?document root required}" "${AGAC_URL:?HTTPS origin required}" "${AGAC_DB:?dedicated database name required}"
: "${AGAC_PHP:=php}" "${AGAC_COMPOSER:=composer}"
[[ "$AGAC_URL" =~ ^https://[a-zA-Z0-9.-]+$ ]] || die 'canonical HTTPS origin required'
[[ "$AGAC_ROOT" == /* && "$AGAC_DOCUMENT_ROOT" == /* ]] || die 'absolute paths required'
for cmd in git tar flock curl realpath sha256sum stat npm node "$AGAC_PHP" "$AGAC_COMPOSER"; do command -v "$cmd" >/dev/null || die "missing $cmd"; done
root="$(realpath -e "$AGAC_ROOT")"
[[ "$root" != / && "$root" != "$HOME" && -O "$root" ]] || die 'unsafe release root'
[[ -d "$root/releases" && -d "$root/shared" && -d "$root/repo.git" ]] || die 'initialize dedicated directories and bare repository'
[[ ! -L "$root/releases" && ! -L "$root/shared" && ! -L "$root/repo.git" ]] || die 'release directories must not be symlinks'
[[ -f "$root/shared/.env" && ! -L "$root/shared/.env" && -O "$root/shared/.env" && "$(stat -c %a "$root/shared/.env")" == 600 ]] || die 'missing owner-only persistent environment'
[[ -d "$root/shared/app" && -d "$root/shared/logs" ]] || die 'persistent storage missing'
[[ "$(git --git-dir="$root/repo.git" remote get-url origin)" =~ ^(git@github\.com:rreno1/sinichi(\.git)?|https://github\.com/rreno1/sinichi(\.git)?)$ ]] || die 'wrong repository'
[[ -x "$root/check-host" && -x "$root/restart-workers" ]] || die 'operator-verified host and worker hooks required'
exec 9>"$root/deploy.lock"; flock -n 9 || die 'another deployment is active'
"$root/check-host" || die 'host isolation or worker/scheduler readiness failed'
current="$root/current"
[[ -L "$current" ]] || die 'first release must be provisioned and verified by operator'
old="$(realpath -e "$current")"
[[ "$old" == "$root/releases/"* && -f "$old/.release-sha" && -f "$old/.ready" ]] || die 'unmanaged current release'
[[ "$(realpath -e "$AGAC_DOCUMENT_ROOT")" == "$old/backend/public" ]] || die 'document root must resolve only to current/backend/public'
[[ "$(realpath -e "$old/backend/.env")" == "$root/shared/.env" ]] || die 'current release uses a different environment'
gitrepo() { git --git-dir="$root/repo.git" "$@"; }
artisan() { (cd "$1/backend"; shift; "$AGAC_PHP" artisan "$@"); }
migration_hash() { (cd "$1/backend"; find database/migrations -type f -print0 | sort -z | xargs -0 sha256sum | sha256sum | cut -d' ' -f1); }
check_app() {
  (cd "$1/backend"; AGAC_EXPECTED_DB="$AGAC_DB" AGAC_EXPECTED_URL="$AGAC_URL" "$AGAC_PHP" ../deploy/check-runtime.php)
}
verify_http() {
  local expected="$1" live
  live="$(curl --silent --show-error --fail --proto '=https' --max-time 20 -H 'Cache-Control: no-cache' "$AGAC_URL/release-health?commit=$expected")" || return 1
  [[ "$live" == "$expected" ]] || return 1
  curl --silent --show-error --fail --proto '=https' --max-time 20 "$AGAC_URL/up" >/dev/null || return 1
  curl --silent --show-error --fail --proto '=https' --max-time 20 "$AGAC_URL/login" >/dev/null || return 1
  curl --silent --show-error --fail --proto '=https' --max-time 20 "$AGAC_URL/css/output.css" >/dev/null || return 1
}
switch_to() {
  local target="$1" link="$root/.current.$$"
  ln -s "$target" "$link"
  mv -Tf "$link" "$current"
}
restart_and_verify() {
  local target="$1" expected="$2"
  "$root/restart-workers" "$target" && verify_http "$expected"
}
[[ "$("$AGAC_PHP" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')" == 8.4 ]] || die 'PHP 8.4 required'
[[ "$(node -p 'process.versions.node.split(".")[0]')" == 22 ]] || die 'Node 22 required'
if [[ "$mode" == preflight ]]; then
  check_app "$old"; printf 'Preflight OK: %s\n' "$(cat "$old/.release-sha")"; exit 0
fi
if [[ "$mode" == verify ]]; then
  [[ "$(cat "$old/.release-sha")" == "$sha" ]] || die 'local active commit mismatch'
  check_app "$old"; verify_http "$sha" || die 'HTTPS release verification failed'
  printf 'VERIFIED %s\n' "$sha"; exit 0
fi
gitrepo fetch --no-tags origin +refs/heads/main:refs/remotes/origin/main
gitrepo merge-base --is-ancestor "$sha" refs/remotes/origin/main || die 'commit not reachable from main'
if [[ "$mode" == rollback ]]; then
  target="$root/releases/$sha"
  [[ -d "$target" && ! -L "$target" && -f "$target/.ready" && "$(cat "$target/.release-sha")" == "$sha" ]] || die 'no verified prepared rollback release'
  [[ "$(realpath -e "$target/backend/.env")" == "$root/shared/.env" ]] || die 'rollback environment mismatch'
  (cd "$target/backend"; "$AGAC_COMPOSER" audit --locked; "$AGAC_COMPOSER" check-platform-reqs --no-dev)
  artisan "$target" config:cache
  artisan "$target" view:cache
else
  [[ "$sha" == "$(gitrepo rev-parse refs/remotes/origin/main)" ]] || die 'deploy only current main tip'
  if [[ "$(cat "$old/.release-sha")" == "$sha" ]]; then
    check_app "$old"; verify_http "$sha" || die 'current release is not healthy'; printf 'VERIFIED %s\n' "$sha"; exit 0
  fi
  target="$root/releases/$sha"
  [[ ! -e "$target" ]] || die 'release directory already exists; investigate or use verified rollback'
  mkdir "$target"
  gitrepo archive "$sha" | tar -x -C "$target"
  printf '%s\n' "$sha" > "$target/.release-sha"
  (cd "$target"; bash deploy/check-contract.sh --files)
  # Never run migrations implicitly. Any schema change requires a separately approved
  # backup, maintenance, forward-migration and recovery procedure.
  [[ "$(migration_hash "$target")" == "$(migration_hash "$old")" ]] || die 'migration set changed: approved backup and migration runbook required'
  ln -s "$root/shared/.env" "$target/backend/.env"
  mkdir -p "$target/backend/storage/framework/"{cache/data,sessions,views} "$target/backend/bootstrap/cache"
  for dir in app logs; do
    [[ ! -e "$target/backend/storage/$dir" || -d "$target/backend/storage/$dir" ]] || die 'unexpected storage entry'
    # Archive contains only versioned placeholders; refuse real files instead of deleting them.
    if [[ -d "$target/backend/storage/$dir" ]]; then
      [[ -z "$(find "$target/backend/storage/$dir" -type f ! -name .gitignore -print -quit)" ]] || die 'unexpected tracked storage data'
      mv "$target/backend/storage/$dir" "$target/.storage-$dir-placeholder"
    fi
    ln -s "$root/shared/$dir" "$target/backend/storage/$dir"
  done
  (cd "$target/backend"; "$AGAC_COMPOSER" validate --strict; "$AGAC_COMPOSER" audit --locked; "$AGAC_COMPOSER" install --no-dev --prefer-dist --no-interaction --optimize-autoloader; "$AGAC_COMPOSER" check-platform-reqs --no-dev)
  (cd "$target/frontend"; npm ci --no-audit; npm run build; cp assets/css/output.css ../backend/public/css/output.css)
  artisan "$target" config:cache
  artisan "$target" view:cache
fi
[[ "$(migration_hash "$target")" == "$(migration_hash "$old")" ]] || die 'schema-incompatible release'
check_app "$target"
oldsha="$(cat "$old/.release-sha")"
switch_to "$target"
if restart_and_verify "$target" "$sha"; then
  # Only a successfully served release may later be selected for rollback.
  touch "$target/.ready"
  printf 'VERIFIED %s\n' "$sha"
else
  printf 'Verification failed; restoring previous application release.\n' >&2
  switch_to "$old"
  restart_and_verify "$old" "$oldsha" || die 'previous release also failed verification; operator intervention required'
  die "new release failed; restored $oldsha"
fi
