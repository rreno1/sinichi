# Sandbox financial review

Sinichi is self-pay only. The administrator reconciliation screen lists
sandbox payment states and matching doctor allocations without clinical data.
Password confirmation and an external fictional statement reference are
required for a review. The observed gross must exactly match the captured
amount. A single immutable review records the reviewer, timestamp and amount,
moving the earning to sandbox_reviewed.

This is not provider-verified bank settlement, withdrawable funds or a payout.
The doctor dashboard shows its own today/week/month/total, pending and reviewed
sandbox amounts, with Philippine calendar boundaries assuming UTC storage.
Actual settlement integration, refunds, disputes, net fees, withholding,
payout authorization and dual control remain release blockers. No live funds
are moved.
