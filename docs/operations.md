# Sinichi Operations — lean MVP

Existing doctor review, invitation and sandbox billing interfaces are shared
between administrators and authorized staff, not duplicated. All Operations
access is local/testing only behind SINICHI_DOCTOR_REVIEW and is disabled in
the synthetic patient pilot.

An administrator signs in at /admin/login and opens Manage staff. Invite a
staff member by name and work email, select verification, billing or both,
and confirm the administrator password. A queued encrypted notification
delivers a single-use, email-bound setup code (24 hours). Only the digest is
stored in the staff account. The recipient uses /staff/setup to set their
own password, then /staff/login. Re-inviting a pending email rotates the code.
No public registration or shared staff password. Never use real employee
information in the rehearsal. Run the existing SMTP and queue services.

The staff dashboard displays actual pending counts for authorized modules.
Verification grants doctor invitation, evidence review and one audited
approval/rejection after required checks. Existing application row locking
prevents duplicate decisions. Billing grants sandbox transaction review and
statement reconciliation, not payment capture, refunds or payouts. Staff
cannot manage other staff, alter pricing, access patient medical profiles,
or issue clinical documents. Every sensitive route and service checks the
current permission. Access changes require admin password confirmation,
delete database sessions and are recorded in an audit table; disabled users
cannot log in or access Operations. Previously accepted in-flight actions
may finish.

No support ticket system, task assignment engine, financial transfers,
or premium operations portal yet. Staff use email setup verification and a password, without mandatory MFA.
Role-specific email password recovery is supported. Production access still
requires stronger credential review controls including scanning, audit
monitoring, revocation tests and clinical/security sign-off. Email verification
is not an independent second factor at sign-in; privileged account takeover
risk must be explicitly reviewed before release. No new live privileges are enabled.
