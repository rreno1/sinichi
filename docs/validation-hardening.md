# Validation hardening

Validate request shape in controllers, current state in models and controllers,
and uniqueness in the database. A rejected mutation must never advance the
user to a success step.

Registration advances only after a pending record is created and verification
mail is queued. Verification and resend require a live, role-bound pending
record. Duplicate accounts remain prevented by the unique users.email constraint.
Public registration distinguishes rejected from accepted registration; retain
throttles and review the account-enumeration privacy trade-off before release.

Doctor credential phone validation checks syntax, not ownership or reachability.
License numbers must be nonzero and still require professional verification.
Repeated orientation does not change the completion timestamp.

Run PHP lint, SQLite and MySQL feature suites and browser journeys before release.
Cover invalid and expired registration, resend limits, simultaneous registrations,
duplicate consultation requests, invalid credentials and repeated orientation.
Use fictional data only.
