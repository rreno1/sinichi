#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
run_dir="$(mktemp -d)"
pids=()
cleanup() {
    if (("${#pids[@]}")); then kill "${pids[@]}" 2>/dev/null || true; fi
    rm -rf -- "$run_dir"
}
trap cleanup EXIT

# This harness only listens on loopback and always migrates a new SQLite file.
export DB_URL= DB_CONNECTION=sqlite DB_DATABASE="$run_dir/browser.sqlite"
export APP_ENV=local APP_URL=http://127.0.0.1:8194 APP_DEBUG=false
export SESSION_DRIVER=database SESSION_SECURE_COOKIE=false BCRYPT_ROUNDS=4 CACHE_STORE=database
export QUEUE_CONNECTION=database MAIL_MAILER=smtp MAIL_SCHEME=smtp MAIL_HOST=127.0.0.1 MAIL_PORT=25260
export MAIL_URL=smtp://127.0.0.1:25260 MAIL_USERNAME= MAIL_PASSWORD= MAIL_FROM_ADDRESS=notifications@example.test
export SINICHI_SMOKE_MAILBOX="$run_dir/mail.jsonl"
touch "$DB_DATABASE"
php artisan migrate --force
python -u tests/Browser/mailbox.py >"$run_dir/mail.log" 2>&1 & pids+=("$!")
php artisan queue:work --sleep=1 --timeout=30 >"$run_dir/queue.log" 2>&1 & pids+=("$!")
php -S 127.0.0.1:8194 -t public >"$run_dir/http.log" 2>&1 & pids+=("$!")
for _ in {1..30}; do
    if curl -fsS http://127.0.0.1:8194/login >/dev/null 2>&1 && \
        php -r '$socket = @fsockopen("127.0.0.1", 25260); exit($socket ? 0 : 1);'; then break; fi
    sleep .3
done
node tests/Browser/accounts.cjs

# Separate loopback rehearsal server, no real media relay or payments.
kill "${pids[2]}" 2>/dev/null || true
wait "${pids[2]}" 2>/dev/null || true
export SINICHI_DOCTOR_REVIEW=true SINICHI_CONSULTATION_REHEARSAL=true SINICHI_VIDEO_ENABLED=true
export SINICHI_TURN_URLS='turns:turn.example.test:5349?transport=tcp' SINICHI_TURN_SECRET='fictional-browser-test-secret-not-for-production'
php tests/Browser/rehearsal-fixtures.php
php -S 127.0.0.1:8194 -t public >"$run_dir/rehearsal-http.log" 2>&1 & pids+=("$!")
for _ in {1..30}; do
    if curl -fsS http://127.0.0.1:8194/login >/dev/null 2>&1; then break; fi
    sleep .3
done
node tests/Browser/responsive-care.cjs
