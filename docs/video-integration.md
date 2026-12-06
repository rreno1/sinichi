# Private video consultation (development rehearsal)

Native browser WebRTC with no external JavaScript framework or SDK.
The app exchanges only encrypted-at-rest SDP via participant-scoped,
authenticated, CSRF-protected endpoints. Patient initiates the offer and
doctor answers. Relay-only ICE is required and direct candidates are rejected.
Media is encrypted in transit by WebRTC; Sinichi does not record or persist it.
Two participants only, with explicit connect permission and separate
microphone/camera controls. The existing doctor SOAP and document forms
save asynchronously while the call is open.

## Configuration

Provision an independent coturn-compatible TURN relay with TLS, valid DNS,
firewall and relay ports, authentication, quotas, restricted peer ranges,
monitoring and secret rotation. Shared web hosting alone is not necessarily
suitable for this service. Do not expose an open relay.

Set in backend/.env on a dedicated development/testing environment:

    SINICHI_DOCTOR_REVIEW=true
    SINICHI_CONSULTATION_REHEARSAL=true
    SINICHI_VIDEO_ENABLED=true
    SINICHI_TURN_URLS=turns:turn.example.com:5349?transport=tcp
    SINICHI_TURN_SECRET=<private random secret shared with coturn>

Configure the relay with use-auth-secret and static-auth-secret (never
commit the secret). The server issues 30-minute temporary TURN credentials.
Use HTTPS (localhost also supports browser media permissions). Run migrations
and php artisan config:clear. Run Laravel scheduler for signaling cleanup.
Use fictional accounts and no real clinical information.

## Manual test

In separate authenticated browser profiles, complete patient onboarding,
approve and onboard a test doctor, start consulting, submit a fictional
request and accept it. Select **Join call** in both browsers and grant camera
and microphone permission. Confirm remote audio/video and use the mute, camera,
**End video**, and **Rejoin call** controls. Save notes and document drafts without navigating away. Mark ready,
then patient confirms completion. Verify both pages stop their media tracks.
Test mobile Safari/Chrome, two different networks, TURN TLS and UDP, restrictive
firewalls, poor bandwidth, interruption and loss of signaling.

## Limitations / release gates

The routes are rehearsal-only and reject production. The existing application
join timestamps and completion state do not prove media connectivity.
No live billing is triggered. Connection state is browser-reported. A stale
browser lease expires in 40 seconds; a fresh negotiation is required after
disconnect. Scheduled cleanup deletes terminal/abandoned signaling rows.
No forced server-side revocation of an established peer-to-peer media
connection is guaranteed; the client closes on terminal state or failed
signaling. TURN credentials are time-limited but not consultation-specific
enforcement by the relay. For real clinical use, evaluate a managed or
self-hosted room/SFU service with server-controlled participant removal,
authoritative connectivity, revocation, audit, capacity and failover.
The private staging relay passed a two-browser audio/video test and a two-device test in the Philippines. This does not remove the production gates.

References: https://developer.mozilla.org/en-US/docs/Web/API/RTCPeerConnection/RTCPeerConnection
and https://github.com/coturn/coturn/wiki/turnserver
