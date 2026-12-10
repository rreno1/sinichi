# Validation hardening

Keep the existing role, page and clinical workflow boundaries. Validate request shape in the controller, business rules and current state in the service, and uniqueness in the database. A rejected mutation must never advance the user to a success step.

Registration now advances only after the service creates a pending record and queues mail. Verification and resend require a live, role-bound pending record. Duplicate accounts remain prevented by the unique users.email constraint. The changed public registration response intentionally distinguishes rejected registration from accepted registration. Generic error wording does not eliminate the account-enumeration side channel. Review and accept that privacy trade-off before public launch; retain throttles and monitor abuse.

Saved-card authorization requires the exact displayed card reference when starting a new payment. Existing authorization resumes only the original provider request. Do not replace it with a new payment. Doctor credential phone validation checks syntax, not ownership or reachability; license numbers must be nonzero and still require professional verification. Repeated orientation does not change the completion timestamp.

## Ambiguous sandbox payments

A provider timeout can occur after a POST was accepted. A local creating state without a verified provider ID is not evidence that no payment or card session exists. A refresh must report uncertainty, not claim success. Do not automatically retry or clear these records. An authorized operator must use the sandbox provider dashboard or supported API to reconcile the stored reference and verify the customer, amount, type, currency, status, and provider identifiers. If a provider mutation exists, reconcile or cancel it using an approved, audited process. If no mutation can be established conclusively, leave the record blocked. Do not edit production records or move real money. A known provider ID can now be reattached safely without replaying a create request. Absence of an ID is not proof of failure.

## Release checks

Run PHP lint, Laravel Pint, complete SQLite and MySQL feature suites, browser regression journeys, and controlled sandbox provider tests before merging or deploying. Cover invalid and expired registration, resend limits, simultaneous registrations, stale saved cards, duplicate requests, provider timeout, invalid credentials, and repeated orientation. No real patient records or real payment credentials.

### Recovery command for known provider operations

In a configured Xendit development sandbox only, an authorized shell operator can use:

```sh
php artisan payments:recover card <local-reference-uuid> <payment-session-id>
php artisan payments:recover consultation <local-reference-uuid> <session-or-payment-request-id>
```

Find the provider ID from the Xendit sandbox dashboard/support for the exact reference; never guess it or use production credentials. The command obtains authenticated GET responses, verifies local reference, business, session/request type, currency, amount, original consent, customer ownership (customer reference for sessions, or stored customer and token digest for saved cards), and atomically reattaches the ID to an unchanged creating row. It does not create, capture or release a payment. Normal status checks/scheduler reconcile provider status using existing rules. No match, missing ID, unavailable provider or unexpected status leaves the original request blocked. Do not clear it or retry creation. Actual sandbox acceptance is still required.

API contracts: https://docs.xendit.co/apidocs/get-session ; https://docs.xendit.co/apidocs/get-payment-request ; https://docs.xendit.co/apidocs/get-customer-id .
