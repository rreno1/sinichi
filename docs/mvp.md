# MVP implementation plan

1. Foundation: Laravel API and HTML, Tailwind CSS and vanilla JavaScript frontend; fresh schema, session authentication, role checks, patient onboarding, coverage records and encounter queue.
2. Contact center: assigned-encounter screen, administrative scripts, clinician escalation, call lifecycle and secure WebRTC integration.
3. Clinical: clinician assignment and handoff, notes, consent, prescription and visit coordination.
4. Billing: manual eligibility verification, encounter-scoped government assistance requests, invoice lines, payer approvals, claim references, reconciliation. No government API dependency.
5. Operations: role provisioning, facility configuration, audit trails, retention, access review, security tests and synthetic-data pilot.

Never treat membership as confirmed benefit coverage. Government assistance is encounter-specific, not an insurance membership. Emergency assessment must not wait for financial clearance.

Patient onboarding now includes address, dependent profiles with caregiver authority declaration (not legal verification), HMO provider and plan details, and encounter-scoped medical assistance requests. Dependent insurance coverage is referred to billing. Document upload, identity verification and billing approval remain future work.

Authorization: public registration is patient-only. Administrators invite CSR, doctor and billing staff; invitations are hashed, single-use, expire after 24 hours, and are delivered manually by an administrator. All roles complete onboarding before operational access. Doctor registration information is self-declared; credential verification is not yet implemented. Production email verification, MFA and configured mail delivery remain blockers.

Password reset and change flows are implemented using the Laravel password broker. Email transport and browser verification require environment setup.
