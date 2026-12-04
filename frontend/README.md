# Sinichi PHP frontend (migration phase 1)

Standalone PHP role pages modeled on PESO. The frontend web root is this directory. Laravel remains the sole authority for access, clinical data and payment decisions.

## Local Herd setup (synthetic data only)
From the repository root:

```sh
cd frontend
herd link sinichi
herd secure sinichi
cd ../backend
herd link api.sinichi
herd secure api.sinichi
```

Ensure the API site serves backend/public, never backend/. Configure backend/.env:

```dotenv
APP_URL=https://api.sinichi.test
FRONTEND_ORIGIN=https://sinichi.test
SANCTUM_STATEFUL_DOMAINS=sinichi.test,api.sinichi.test
SESSION_DOMAIN=sinichi.test
SESSION_COOKIE=sinichi-session
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
```

Use dedicated MySQL schemas via phpMyAdmin and preserve APP_KEY for existing records. Run php artisan optimize:clear after editing configuration. Open https://sinichi.test. The default frontend API origin is https://api.sinichi.test, overridable through the PHP host environment SINICHI_API_URL. Do not mix schemes or unrelated parent domains.

## Styling
Tailwind CLI is installed locally, no CDN. From frontend run npm ci and npm run css:build to generate assets/css/output.css before testing PHP pages. Compiled CSS is tracked so Node is required only to rebuild styles, not to serve PHP pages.

## Transition
The previous Vite implementation is temporarily retained for parity checks. Role PHP pages have nonce-bearing inline scripts; reusable scripts are PHP includes, never separate network requests. Existing API paths and centralized timeout/CSRF behavior are preserved during migration. Direct per-operation fetch, finer page separation, readability formatting and full authenticated browser regression verification remain subsequent steps. CI targets the PHP role pages for desktop/mobile guest checks and the authenticated consultation exercise; do not remove the legacy interface until parity is verified. No production deployment.
