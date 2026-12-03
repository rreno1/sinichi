# Lean telemedicine MVP

Four roles: patient, doctor, CSR, administrator. Only telehealth and PhilHealth are in scope; CSR handles administrative verification and billing. No HMO, separate billing role, physical visit, dependent or government assistance workflows. Historical tables are retained to avoid deleting records; legacy billing accounts are suspended and legacy active queues cancelled in the development migration.

Doctor compensation is per completed consultation, with scheduled shifts. The administrator configures each shift's PHP fee (integer centavos); the dispatch snapshots it on assignment, not as earned income. No hourly compensation or production fee assumed. Clinical completion and payout ledger are future stages.

Direct matching: reviewed, onboarded, active doctors must have a scheduled shift and a recent online heartbeat. Oldest eligible request is offered for 30 seconds; declined or timed-out offers are reassigned, doctor is taken offline. Requests expire after five minutes without connection. No funds are collected in this slice. No guaranteed wait estimate; no queue admission without current free capacity. The five-minute limit is a target, not a clinical triage rule. Never direct emergencies into an online queue.

Remaining launch blockers: camera capture and private ID/selfie review; independent PhilHealth membership and encounter eligibility verification; verified official billing rules and partner agreement; payment authorization, video, clinical notes, prescription, completion and per-consultation compensation ledger; secure credential review, MFA and email verification, clinical escalation and privacy review. Use synthetic data only.

Identity verification slice: browser camera capture, encrypted bounded JPEG evidence, admin-only password-confirmed review, versioned decisions, audit events, and immediate logical evidence deletion after review. Membership confirmation does not establish encounter coverage. Native camera capture is not trusted proof of liveness. Production identity endpoints fail closed; retention of abandoned pending evidence and backups, independent testing, MFA, email verification and deployment security remain launch blockers.

Abandoned pending evidence is logically deleted after seven days by an hourly scheduled job. This is a provisional synthetic-data retention rule, not an approved production retention policy. Database backups and storage-level secure deletion remain separate operational requirements.
