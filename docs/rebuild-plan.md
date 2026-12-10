# Sinichi MVP rebuild

Keep Laravel/MySQL and the PESO-style backend/frontend organization. Use main
as the integrated development source with an empty dedicated database.
Leave the Hostinger deployment untouched until a separate release decision. Do not seed dummy users or simulate
clinical or billing behavior.

| Order | Module | Acceptance gate |
| --- | --- | --- |
| 1 | Patient accounts | Email-code verification, authenticated session after successful patient verification, verified-only sign-in, recovery, and actual sender delivery |
| 2 | Onboarding and dashboard | Clinician-reviewed profile fields, resumable steps, least-data access, and self-pay entry |
| 3 | On-demand clinicians and dispatch | Credential approval, Go online, stale presence cleanup, and at most one accepted assignment |
| 4 | Consultations and billing | Real processor holds, retries/cancellation, reconnection, patient-only completion, and interruption review |
| 5 | History and issued documents | Billing modal, protected inline PDFs, document correction, audit and retention |
| Later | Premium and appointments | Real subscription and appointment booking before checkout |

The MVP is self-pay only. Do not build insurance enrollment, benefit
verification, claims or deductions. Email proof is not identity proof.
Keep patient profile versions and clinician credential decisions separate. Verified on-demand doctors can go
online without a shift; before assignment they see only the minimum information
needed to accept. Emergencies do not enter matching.

A request refers to a saved price, readiness acknowledgement, consent, offers
and at most one accepted assignment. An encounter references the assignment
and relevant profile version. Processor-confirmed payment states (hold, capture,
release, refund) are separate from clinical state and use idempotent operations.
Patients explicitly confirm completion. A disconnect, browser close, or doctor
action must not automatically charge a patient. An unresolved interruption goes
to review without inventing a patient confirmation.

Patients access their own records. Assigned doctors see required clinical data;
finance and support have distinct permissions. Issued prescriptions,
certificates, referrals and lab requests are attributable to an encounter and
corrected by superseding or voiding them. The patient sees billing in a modal
and opens authorized PDFs in a separate tab.

Use a shared responsive shell, frosted surfaces, rounded dialogs, visible focus,
clear errors, and predictable mobile forms. Keep See a Doctor Now primary, My Doctor as a non-purchasable Premium
coming-soon information card, and Consultation History below them. Before using real data, complete clinical workflows, privacy
and retention review, provider and processor verification, and operational
readiness testing.

### Patient profile implementation notes

The patient workflow is About you → Medical history → Review. Optional data
is labeled, and blank, None and Not sure are distinct. Drafts resume at the
last unlocked step and are not visible on the saved profile. Completing or
updating the profile appends a new encrypted version; it never rewrites an
older version. Profiles and draft input are not sent by email or returned by
a public API. The dashboard has no real booking actions until those modules
are connected. No insurance or patient identity evidence is collected. Completing
medical onboarding opens the dashboard directly. Card setup is optional from
the account menu and uses Xendit's hosted interface when the sandbox is enabled.

Before releasing this module for real records, a clinical owner needs to
review the fields and required entries, set age/guardian policy and review
the privacy notice. Agree on retention and deletion for drafts and clinical
versions, protection and recovery of encryption keys, and backup access.


### Mint UI baseline

Use the reference palette: deep mint `#04140F` and `#0B3D2E` for anchors,
`#2DD4A3` for primary actions and `#E6FFF7` for light tints. The semantic
light/dark tokens in `backend/public/css/account.css` keep copy, focus, and
controls legible. The shared native PHP shell aligns the navigation and content
on one responsive frame. Use spacing and type to group content first;
reserve raised or frosted surfaces for the navbar, profile menu and primary
grouped actions. Use solid fallback surfaces where blur is unsupported.

Avoid first-paint flicker: render account state, permissions and open/closed
control state on the server, supply the versioned stylesheet in the head, use native
system fonts and prefer CSS media queries over client-side theme rewrites.
Do not mount sensitive page content until the backend has authenticated
the request. Keep enhancements small and preserve keyboard behavior without
them. Deploy both public CSS and JavaScript. The Chromium smoke tests cover
the delayed stylesheet, page refresh, menu dismissal and alignment.
