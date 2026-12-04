# Clinical document development slice

Structured rehearsal drafts: prescription (one medication per draft),
medical certificate, consultation summary, clinical abstract, laboratory
request, imaging request, referral, back-referral and care instructions.
The clinician confirms the required fields and reauthenticates with their
password. This records a reviewed draft, NOT a legally valid digital signature.

The document contains a unique reference, version, creation date, snapshot
of the patient name and birth date, doctor name and available professional
identity, structured content, and amendment reason. Amendments create new
immutable rows before consultation readiness; previous versions are retained
and labeled superseded. The room shows latest versions, and the patient
can see them after confirmed consultation completion. Both HTML and inline
PDF views enforce participant access and create read audit entries.
Earlier generic text drafts remain viewable as unsigned legacy drafts.
New drafts must use the structured review endpoint; the old free-text creation
route and service have been removed.

Dompdf is installed through the pinned Composer dependency lock. PDF HTML
comes from a fixed escaped template, with embedded PHP, JavaScript and
remote fetching disabled. No uploaded content, external assets or arbitrary
resource paths are rendered. PDF bytes are generated on request, not placed
in public storage. All pages and PDFs identify themselves as fictional,
unsigned and not for dispensing or medical use.

Release requirements: clinician review of each document type, verified
legal identity and professional information (including PTR as applicable),
digital signing and verification, prescription restrictions and separation
of antibiotics/anti-infectives/antivirals as applicable, correction and
revocation after issuance, emergency/consent documentation, secure patient
delivery and retention controls, access audit review and actual visual PDF
tests. This is not a claim of regulatory compliance or a production
prescription system. See DOH-DILG-PhilHealth Joint Administrative Order
2021-0001, section VII (consultation documentation and electronic documents),
and applicable current Philippine rules:
https://law.upd.edu.ph/wp-content/uploads/2022/06/DOH-DILG-PHIC-Joint-Administrative-Order-No-2021-0001.pdf
