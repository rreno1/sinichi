# Paid consultation sandbox

The default remains zero-charge rehearsal. For a dedicated fictional
development environment only, configure Xendit test credentials and
XENDIT_PAID_REHEARSAL=true, SINICHI_CONSULTATION_FEE_MINOR and
SINICHI_DOCTOR_FEE_MINOR (integer centavos, both positive, doctor fee
not greater than consultation fee). No production price or doctor
compensation is set. The doctor fee is snapshotted when checkout starts.
Enable the existing doctor review and consultation rehearsal gates.
Hosted PAY sessions use manual capture. Configure provider-side
card acceptance for Visa, Mastercard and JCB before testing.

A request first enters awaiting_payment; the doctor cannot see it.
The patient explicitly authorizes the quoted fee and opens hosted checkout.
The verified session and payment lookup must match the merchant, reference,
amount, customer, country, currency and manual card capture. Only
confirmed authorization enters the queue. The queue clock starts then.
A pending payment request expires locally after 15 minutes; late
authorizations on cancelled/expired requests are released, not dispatched.
Patient-confirmed clinical completion makes the authorized payment eligible
for capture. The scheduler reconciles at most ten rows per run and only
claims a mutation once. Uncertain mutation results remain claimed and
are checked with GET; no blind capture retry. Confirmed capture creates
a single sandbox earnings entry pending settlement. No payout is made.

Run php artisan schedule:work in the test environment. Session callbacks
and manual patient status refresh also reconcile. Returning from checkout
does not prove authorization. An ambiguous session creation requires
manual operator investigation. Closing an unfinished checkout does not
immediately cancel the remote session; later authorization is released
through reconciliation. Keep the test scheduler enabled until outstanding
holds are reconciled.

Remaining: real Xendit sandbox contract tests, real saved-card authorization and 3DS contract testing, provider
scheme enforcement, refund/dispute handling, verified settlement and
payout workflows, fee and tax policy, operational reconciliation alerts,
and production review. Do not enable paid clinical service.
See https://docs.xendit.co/docs/authorization-and-capture-flow-manual-capture
and https://docs.xendit.co/apidocs/get-payment.

## Saved-card authorization (additional sandbox gate)

Set `XENDIT_SAVED_CARD_REHEARSAL=true` only with the paid rehearsal enabled.
A patient with a verified Visa, Mastercard or JCB token may explicitly select
it when authorizing the quoted fee. The backend revalidates the token, merchant,
customer and card network, submits a single manual-capture payment request,
and reconciles the request and payment with authenticated GET calls. 3DS is
not skipped. Configure `XENDIT_THREE_DS_HOSTS` with exact provider-confirmed
HTTPS authentication hosts (comma separated, lowercase). Until confirmed,
leave saved-card mode off; no wildcard hosts or guessed issuer domains.
The redirect itself proves nothing. A verified authorization queues the visit;
late authorization on a closed visit is released. The existing scheduler
handles saved requests even when the optional start flag is off. Unknown or
ambiguous responses require reconciliation or staff review, never a blind retry.
No live saved-card processing has been validated. See
https://docs.xendit.co/docs/pay-with-tokens and
https://docs.xendit.co/apidocs/get-payment-request.
