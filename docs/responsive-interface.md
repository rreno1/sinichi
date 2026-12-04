# Responsive UI refinement

Shared mint theme, native PHP components, locally built Tailwind plus the
existing semantic CSS. Interface enhancements use same-origin vanilla JS,
not a frontend framework. Desktop auth split layout; tablet/foldable/phone
centered forms. Input labels, native checkboxes, password visibility, explicit
loading state and reduced motion support. Current onboarding steps and server
validation are unchanged. Optional saved-card page has clearer consent,
skip and security messaging. No payment or insurance benefit is fabricated.

Approved, oriented doctors see a single dashboard with availability, current
request, consultation history and earnings placeholder. Foreground requests
show a native dialog, with inline fallback. Patient request becomes a
three-step progressive enhancement (concern, readiness, fee review). Patient
completion adds a native confirmation dialog while preserving backend checks.

Doctor consultation room: desktop split at 1024 CSS pixels, smaller viewport
stacked with compact persistent video above clinical panels when height
permits. Short viewports intentionally disable sticky video to preserve
keyboard/input space. The same video elements are retained during resizing.
Profile/notes/documents/finish tabs preserve mounted forms, use keyboard
navigation and fall back to visible sections without JS. No special hinge API
or guaranteed support for every foldable posture; test on hardware.

Tests cover 320, 390, 768, 884 and 1440 CSS px widths, existing auth/onboarding
and a fictional browser consultation flow. No real media is transmitted.
Production gates, role permissions, payment state machine and all clinical
draft labels remain intact. Additional clinical accessibility, mobile Safari,
physical devices, live video relay and final visual inspection required.
