#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")/.."
fail() { echo "CONTRACT FAILED: $*" >&2; exit 1; }
for file in backend/artisan backend/composer.json backend/composer.lock backend/public/index.php backend/public/.htaccess backend/bootstrap/app.php backend/routes/web.php backend/routes/api.php backend/.env.example frontend/package.json frontend/package-lock.json frontend/assets/css/input.css deploy/release.sh deploy/check-runtime.php; do
  [[ -f "$file" && ! -L "$file" ]] || fail "missing or linked $file"
done
for dir in backend/database/migrations frontend/auth frontend/patients frontend/doctors frontend/components; do [[ -d "$dir" && ! -L "$dir" ]] || fail "missing $dir"; done
# Reject every unexpected public file; adding a public asset type requires review.
while IFS= read -r -d '' path; do
  [[ ! -L "$path" ]] || fail "public symlink $path"
  case "$path" in
    backend/public/index.php|backend/public/.htaccess|backend/public/robots.txt|backend/public/favicon.ico|backend/public/css/*.css|backend/public/js/*.js|backend/public/images/*.png|backend/public/images/*.jpg|backend/public/images/*.webp|backend/public/fonts/*.woff2|backend/public/fonts/*.ttf|backend/public/fonts/OFL-*.txt) ;;
    *) fail "unexpected public file $path";;
  esac
done < <(find backend/public \( -type f -o -type l \) -print0)
if [[ "${1:-}" != --files ]]; then
  while IFS= read -r -d '' path; do
    case "$path" in
      *.env.example) ;;
      .env|*/.env|.env.*|*/.env.*|*.pem|*.key|*.sqlite|*.sql|*.p12|*.pfx|*.dump) fail "tracked private material $path";;
    esac
  done < <(git ls-files -z)
fi
bash -n deploy/release.sh
echo 'Deployment contract OK'
