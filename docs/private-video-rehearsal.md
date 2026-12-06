# Private video rehearsal

The call interface supports synthetic rehearsals with a relay-only WebRTC connection. The browser asks for camera and microphone permission. Ending video releases those devices and does not complete the consultation or charge anything. No recording is provided.

## Local
Use the existing Coturn TLS path with a server-side shared secret. For managed TURN, Agac can mint short-lived Turnix credentials for the assigned consultation participants. It sends no patient names, account identifiers or clinical details in the credential request and does not expose the project token to browsers.

## Protected staging
Set the exact HTTPS `APP_URL` and use a dedicated test database and application key. With `APP_ENV=staging`, use `SINICHI_VIDEO_SANDBOX=true`, `SINICHI_VIDEO_ENABLED=true`, `SINICHI_CONSULTATION_REHEARSAL=true` and `SINICHI_DOCTOR_REVIEW=true`. Store the Turnix project token in `SINICHI_TURNIX_TOKEN`, select an available `SINICHI_TURNIX_REGION` and set `SINICHI_VIDEO_SANDBOX_PASSWORD_HASH` to the lower-case SHA-256 of a randomly generated, high-entropy preview password. Preview username: `agac-video`. Do not commit passwords or keys. Set `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, and `MAIL_MAILER=array`. Keep all Xendit and paid rehearsal flags, Premium, and the separate synthetic pilot off.

Use seeded, fictional patient and doctor accounts only. The protected routes support matching, the call and cancelling the rehearsal; no registration, billing, clinical intake or recording. Check two networks, both camera and microphone directions, mute, camera-off and reconnection. Restrict and time-box access. Remove the credential from the protected environment when the preview is closed.

Production continues to block rehearsal video and clinical workflows. A successful trial does not qualify the free relay or the staging environment for real patient traffic.
