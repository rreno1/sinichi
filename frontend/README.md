# Agac Telecare frontend

The role directories contain native PHP pages and shared presentation components.
Laravel currently renders the pages. Serve the application through `backend/public`.

Build the local Tailwind stylesheet with `npm ci` and `npm run build` in this
directory. The public assets link serves CSS, fonts and shared JavaScript
directly from `frontend/assets`. Orientation and video room scripts use
per-response Content Security Policy nonces.
