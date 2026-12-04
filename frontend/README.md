# Sinichi frontend

Native PHP templates, HTML, local Tailwind utilities and reusable PHP components.
Laravel renders these private views; keep the document root at backend/public.
Do not expose the frontend directly until independent API/session migration has
been implemented and reviewed.

From frontend, run npm ci and npm run build. Copy the compiled output.css
from assets/css to ../backend/public/css/output.css. Initial checked-in output
uses locally available Tailwind core 4.1.10; CI builds with locked 4.3.5 CLI.
The existing account.css remains the theme layer. No CDN, Vite or JS framework.

New page-specific JavaScript belongs near the page end, in a nonce-authorized
script or local script file. Keep current security headers and backend checks.
