# Agac Telecare minimal responsive UI

Reference: the four approved patient dashboard, consultation request, doctor
dashboard and consultation-room screenshots. Use the shared warm-white page
(#FAF9F5), hospital green (#166534), near-black text, thin neutral separators,
8px controls, system body type and the existing locally hosted wordmark font.
No decorative dashboard cards, extra navigation bars or gradients. Keep the
header wordmark and accessible account menu; use focused centered content on
patient and doctor dashboards, and allow wider operations pages and clinical
workspace where their data requires it.

Patient home: one primary See a Doctor Now action (Resume consultation when
active), My Doctor coming-soon information link, and consultation history.
The request page has a back link, concern, server-derived price, any required
payment selection, readiness confirmation and one submit action. Keep the
emergency warning and fictional-only disclosure. With JS the submit is disabled
until concern and readiness are present; native/server validation remains.
Doctor home: availability, incoming or active request, today's earnings, an
expandable earnings breakdown, and history. No changes to accounting.

Consultation room: dark video, round accessible call controls, native
fullscreen when supported, simple underlined clinical tabs and explicit
completion review. Keep the Finish tab because clinician review is required.
Video and clinical work stack on mobile and remain two columns on desktop.
The same media elements and mounted forms are preserved; no new transport.
Patient completion remains separate from ending video or leaving a session.

The common stylesheet applies flat sections, simpler forms and consistent
navigation to authentication, onboarding, profiles, payment methods, doctor
credentials and orientation, staff and admin pages. Keep role-specific actions,
error feedback, accessible labels, consent and audit requirements. All pages
remain native PHP, local Tailwind/CSS and vanilla JS.

Regression coverage: widths 320, 390, 768, 884 and 1440 CSS px; account menu,
onboarding, request gating, room reflow and tabs, completion confirmation and
private PDF access. Run existing PHP/MySQL and Chromium checks. Visual
inspection on devices and a full accessibility review are still required.
No production release, real clinical data or payment authorization changes.
