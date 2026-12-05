# Xendit integration

## Status

Hosted SAVE session and payment method management are wired to the patient
onboarding flow. The transport for manual card authorization (saved or new
card), status lookup, capture and cancellation is prepared. Live capture and doctor payouts remain disabled. The separate gated paid
sandbox workflow is described in paid-rehearsal.md. Do not remove its production gates.

## Configuration

Create a Xendit Philippine test account; request CARDS, SAVE tokenization,
customer-initiated card-on-file payments and manual capture, and confirm
Visa, Mastercard and JCB channel acceptance. Use a separate empty local test
database and an HTTPS test origin reachable by Xendit.

In backend/.env (never in Git or frontend):
- XENDIT_ENABLED=true
- XENDIT_SECRET_KEY=<test secret starting xnd_development_>
- XENDIT_WEBHOOK_TOKEN=<dashboard callback verification token>
- XENDIT_BUSINESS_ID=<business ID from your account>
- XENDIT_RETURN_ORIGIN=https://your-test-host.example

Use APP_ENV=local or testing; live keys and production are intentionally
rejected. Run php artisan migrate and php artisan config:clear. Register the
exact HTTPS /webhooks/xendit endpoint in the Xendit test dashboard and subscribe
to session completion and expiry notifications. The page also has a manual
status check; redirects do not constitute proof of success.

## Patient flow

After completing the medical profile, offer optional card setup. No emergency
care is promised, and saving does not authorize future charges. The patient
explicitly opts in, visits Xendit's hosted checkout, and can skip or manage
their card later from the account menu. Only one saved card is supported
initially. Network and last four digits are derived from a verified provider
token. Unsupported networks cannot be used; remove them via provider token
cancellation. Only CARDS is requested; confirm the accepted card networks
in hosted checkout during sandbox testing. No PAN, CVV, OTP, or medical
information is sent to or stored by Sinichi. Only the account name/email and
an internal reference are sent for linking. Provider responses are not logged or persisted wholesale.

If session creation has an ambiguous failure, the row remains creating and
must be reconciled by a trusted operator before resetting. Do not blind-retry.
A pending setup can be resumed or skipped, not silently superseded. Token
removal disables local use before calling Xendit and requires confirmed
cancellation or expiry.

## Before connecting real consultation charges

The ConsultationPaymentLedger reserves a fee snapshot, binds provider IDs,
verifies authorization via GET, claims capture only after doctor readiness and
patient completion, and claims release for closed sessions. Hosted new-card
checkout and reconciliation are connected in the explicitly gated sandbox.
Saved-card authorization is connected behind a separate sandbox flag and
remains disabled by default. Actual provider contract tests are still required.
Require explicit per-consultation approval, handle 3DS redirects, confirm
provider payment status, customer, currency, amount and manual capture.
Only a successfully completed consultation with patient confirmation and
doctor readiness may enqueue capture. Cancel/release on interrupted or
expired requests. Reconcile ambiguous API failures before retrying. Process
payment.authorization, payment.capture, payment.failure and payment.expiry
webhooks with authenticated API checks, replay protection, durable job/outbox
and monitoring. Record actual earnings only from confirmed capture, and
settlements separately. Handle token expiry and credential/account deletion,
provider data retention, rate limits, merchant approval and PCI scope.

The PHP adapter uses documented POST /sessions, GET /sessions/{id},
GET/POST /v3/payment_tokens, POST /v3/payment_requests, GET /v3/payments,
POST /v3/payments/{id}/capture and /cancel. Amounts are integer centavos
locally and peso units at the API boundary. Do not expose raw provider
errors or credentials. Test live provider sandbox behavior before release.

References:
- https://docs.xendit.co/docs/storing-payment-details
- https://docs.xendit.co/docs/pay-with-tokens
- https://docs.xendit.co/docs/authorization-and-capture-flow-manual-capture
- https://docs.xendit.co/apidocs/get-payment-token
- https://docs.xendit.co/apidocs/capture-payment
