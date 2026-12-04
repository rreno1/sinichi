# Coverage preferences and financial review

Both modules are restricted to the fictional local/testing consultation
rehearsal. Coverage preferences also require SINICHI_COVERAGE_PREFERENCES=true.
The patient may express interest or skip after the medical profile, before
optional card setup. Preferences are editable via the account menu. Do not
collect real membership identifiers, ID images or selfies yet. Interest is
not proof of enrollment, identity, eligibility, or benefit entitlement.
Consultations record a zero coverage deduction and not_applied status.

PhilHealth Advisory 2026-0023 (signed March 9, 2026) clarifies that telemedicine
only providers cannot independently qualify as YAKAP primary care clinics.
A supplemental provider needs a formal accredited fixed-clinic partnership;
the advisory describes a 30-km service radius, beneficiary empanelment and
clinic accountability for service and payment. Verify current supplemental
issuances and specific arrangements before activation.
https://www.philhealth.gov.ph/advisories/2026/PA2026-0023.pdf

Release prerequisites: confirm applicable accreditation and service agreement,
service boundaries and beneficiary eligibility, consent and data protection,
per-service coverage and billing rules, authorized claims workflow, and
reimbursement responsibility. Do not infer entitlement from an ID or selfie.
No arbitrary percentage or fixed benefit is implemented.

The admin reconciliation screen lists sandbox payment states and matching
doctor allocations without clinical data. Password confirmation and an
external fictional statement reference are required for a review. The observed
gross must exactly match the captured amount. A single immutable review records
the reviewer, timestamp and amount, moving the earning to sandbox_reviewed.
This is not provider-verified bank settlement, withdrawable funds or a payout.
The doctor dashboard shows its own today/week/month/total, pending and reviewed
sandbox amounts, with Philippine calendar boundaries assuming UTC storage.
Actual settlement integration, refunds, disputes, net fees, withholding,
payout authorization and dual control remain release blockers. No live funds
are moved.
