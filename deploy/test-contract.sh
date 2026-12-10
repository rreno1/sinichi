#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")/.."
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
# Test on a disposable archive, never mutate the source checkout.
git archive HEAD | tar -x -C "$tmp"
cd "$tmp"
bash deploy/check-contract.sh --files
expect_failure() {
  if bash deploy/check-contract.sh --files >/dev/null 2>&1; then
    echo 'Expected a contract failure' >&2; exit 1
  fi
}
printf 'private' > backend/public/.env
expect_failure
rm backend/public/.env
ln -s ../../frontend backend/public/exposed
expect_failure
rm backend/public/exposed
mv frontend/auth frontend/auth-moved
expect_failure
mv frontend/auth-moved frontend/auth
bash deploy/check-contract.sh --files
# Missing host config must fail before any remote or local mutation.
if HOME="$tmp/no-host" bash deploy/release.sh preflight >/dev/null 2>&1; then
  echo 'Unconfigured server should fail closed' >&2; exit 1
fi
echo 'Negative deployment contract tests passed'
