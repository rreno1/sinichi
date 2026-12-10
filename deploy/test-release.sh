#!/usr/bin/env bash
# Simulated release integration: no network, real server, DB or credentials.
set -Eeuo pipefail
cd "$(dirname "$0")/.."
source_repo="$PWD"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
export HOME="$tmp/home"
export TEST_ROOT="$tmp/private" REAL_GIT="$(command -v git)" SOURCE_REPO="$source_repo"
mkdir -p "$HOME/.config/agac-deploy" "$tmp/bin" "$TEST_ROOT/"{releases,shared/app,shared/logs,repo.git}
export PATH="$tmp/bin:$PATH"
oldsha=1111111111111111111111111111111111111111
export TEST_TARGET=2222222222222222222222222222222222222222
old="$TEST_ROOT/releases/$oldsha"
mkdir "$old"
"$REAL_GIT" -C "$SOURCE_REPO" archive HEAD | tar -x -C "$old"
printf '%s\n' "$oldsha" > "$old/.release-sha"
touch "$old/.ready"
printf 'fixture only\n' > "$TEST_ROOT/shared/.env"
chmod 600 "$TEST_ROOT/shared/.env"
ln -s "$TEST_ROOT/shared/.env" "$old/backend/.env"
ln -s "$old" "$TEST_ROOT/current"
cat > "$HOME/.config/agac-deploy/host.env" <<EOF
AGAC_ROOT=$TEST_ROOT
AGAC_DOCUMENT_ROOT=$TEST_ROOT/current/backend/public
AGAC_URL=https://fixture.invalid
AGAC_DB=fixture_database
AGAC_PHP=php
AGAC_COMPOSER=composer
EOF
chmod 600 "$HOME/.config/agac-deploy/host.env"
cat > "$tmp/bin/git" <<'EOF'
#!/usr/bin/env bash
set -eu
shift # --git-dir fixture path
case "$1" in
  remote) echo https://github.com/rreno1/sinichi.git ;;
  fetch|merge-base) ;;
  rev-parse) echo "$TEST_TARGET" ;;
  archive) "$REAL_GIT" -C "$SOURCE_REPO" archive HEAD ;;
  *) exit 97 ;;
esac
EOF
cat > "$tmp/bin/php" <<'EOF'
#!/usr/bin/env bash
set -eu
case "$1" in
  -r) printf 8.4 ;;
  artisan|../deploy/check-runtime.php) ;;
  *) exit 97 ;;
esac
EOF
cat > "$tmp/bin/node" <<'EOF'
#!/usr/bin/env bash
printf 22
EOF
cat > "$tmp/bin/npm" <<'EOF'
#!/usr/bin/env bash
set -eu
if [[ "$1" == run ]]; then mkdir -p assets/css; printf 'fixture CSS\n' > assets/css/output.css; fi
EOF
cat > "$tmp/bin/composer" <<'EOF'
#!/usr/bin/env bash
exit 0
EOF
cat > "$tmp/bin/curl" <<'EOF'
#!/usr/bin/env bash
set -eu
active="$(cat "$TEST_ROOT/current/.release-sha")"
case "${*: -1}" in
  */release-health*) [[ "$active" != "${FAIL_SHA:-}" ]] || exit 22; printf '%s' "$active" ;;
  */up|*/login|*/css/output.css) ;;
  *) exit 97 ;;
esac
EOF
cat > "$TEST_ROOT/check-host" <<'EOF'
#!/usr/bin/env bash
test -L "$TEST_ROOT/current"
EOF
cat > "$TEST_ROOT/restart-workers" <<'EOF'
#!/usr/bin/env bash
set -eu
[[ "$(realpath "$TEST_ROOT/current")" == "$1" ]]
printf '%s\n' "$1" >> "$TEST_ROOT/restart.log"
EOF
chmod +x "$tmp/bin/"* "$TEST_ROOT/check-host" "$TEST_ROOT/restart-workers"
release="$SOURCE_REPO/deploy/release.sh"
bash "$release" preflight
bash "$release" deploy "$TEST_TARGET"
[[ "$(cat "$TEST_ROOT/current/.release-sha")" == "$TEST_TARGET" && -f "$TEST_ROOT/current/.ready" ]]
bash "$release" verify "$TEST_TARGET"
bash "$release" rollback "$oldsha"
[[ "$(cat "$TEST_ROOT/current/.release-sha")" == "$oldsha" ]]
export TEST_TARGET=3333333333333333333333333333333333333333 FAIL_SHA=3333333333333333333333333333333333333333
if bash "$release" deploy "$TEST_TARGET"; then echo 'expected failed verification' >&2; exit 1; fi
[[ "$(cat "$TEST_ROOT/current/.release-sha")" == "$oldsha" ]]
[[ ! -e "$TEST_ROOT/releases/$TEST_TARGET/.ready" ]]
bash "$release" verify "$oldsha"
# Refuse a stale exact-commit request without switching or building a release.
if bash "$release" deploy 4444444444444444444444444444444444444444; then exit 1; fi
[[ ! -e "$TEST_ROOT/releases/4444444444444444444444444444444444444444" ]]
echo 'Simulated exact release, verification, explicit rollback and automatic recovery passed'
