<?php

namespace App\Services\Payments;

use App\Services\OwnerAcceptance;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class XenditClient
{
    public function enabled(): bool
    {
        $origin = parse_url((string) config('xendit.return_origin'));

        return config('xendit.enabled') && ! config('pilot.synthetic_only')
            && (app()->environment('local', 'testing') || OwnerAcceptance::ready())
            && str_starts_with((string) config('xendit.secret_key'), 'xnd_development_')
            && filled(config('xendit.webhook_token')) && filled(config('xendit.business_id'))
            && is_array($origin) && ($origin['scheme'] ?? null) === 'https'
            && isset($origin['host']) && ! isset($origin['user']) && ! isset($origin['pass'])
            && ! isset($origin['query']) && ! isset($origin['fragment'])
            && in_array($origin['path'] ?? '', ['', '/'], true);
    }

    public function createSaveSession(string $reference, array $customer): array
    {
        return $this->call('POST', '/sessions', [
            'reference_id' => $reference,
            'session_type' => 'SAVE',
            'mode' => 'PAYMENT_LINK',
            'amount' => 0,
            'currency' => 'PHP',
            'country' => 'PH',
            'customer' => $customer,
            'allowed_payment_channels' => ['CARDS'],
            'channel_properties' => ['cards' => ['card_on_file_type' => 'CUSTOMER_UNSCHEDULED']],
            'success_return_url' => $this->returnUrl(),
            'cancel_return_url' => $this->returnUrl(),
        ]);
    }

    public function session(string $id): array
    {
        return $this->call('GET', '/sessions/'.$this->id($id));
    }

    // Recovery reads only; the original UUID and provider customer must both match.
    public function assertCustomer(string $id, int $patientId): void
    {
        $customer = $this->call('GET', '/customers/'.$this->id($id));
        if (($customer['id'] ?? null) !== $id
            || ($customer['reference_id'] ?? null) !== 'sinichi-patient-'.$patientId
            || ($customer['type'] ?? null) !== 'INDIVIDUAL') {
            throw new XenditUnavailable;
        }
    }

    public function token(string $id): array
    {
        return $this->call('GET', '/v3/payment_tokens/'.$this->id($id));
    }

    public function cancelToken(string $id): array
    {
        return $this->call('POST', '/v3/payment_tokens/'.$this->id($id).'/cancel');
    }

    // Customer-initiated sandbox authorization; never skip issuer authentication.
    public function authorizeSavedCard(string $reference, string $token, int $minor): array
    {
        $this->positive($minor);

        return $this->call('POST', '/v3/payment_requests', [
            'reference_id' => $reference,
            'payment_token_id' => $token,
            'type' => 'PAY',
            'country' => 'PH',
            'currency' => 'PHP',
            'request_amount' => $minor / 100,
            'capture_method' => 'MANUAL',
            'channel_properties' => [
                'card_on_file_type' => 'CUSTOMER_UNSCHEDULED',
                'skip_three_ds' => false,
                'success_return_url' => rtrim((string) config('xendit.return_origin'), '/').'/consultations?payment_return=1',
                'failure_return_url' => rtrim((string) config('xendit.return_origin'), '/').'/consultations?payment_return=1',
            ],
        ]);
    }

    public function authorizeNewCard(string $reference, int $minor, array $customer): array
    {
        $this->positive($minor);

        return $this->call('POST', '/sessions', [
            'reference_id' => $reference,
            'session_type' => 'PAY',
            'mode' => 'PAYMENT_LINK',
            'capture_method' => 'MANUAL',
            'allow_save_payment_method' => 'DISABLED',
            'amount' => $minor / 100,
            'currency' => 'PHP',
            'country' => 'PH',
            'customer' => $customer,
            'allowed_payment_channels' => ['CARDS'],
            'success_return_url' => rtrim((string) config('xendit.return_origin'), '/').'/consultations?payment_return=1',
            'cancel_return_url' => rtrim((string) config('xendit.return_origin'), '/').'/consultations?payment_return=1',
        ]);
    }

    public function payment(string $id): array
    {
        return $this->call('GET', '/v3/payments/'.$this->id($id));
    }

    public function paymentRequest(string $id): array
    {
        return $this->call('GET', '/v3/payment_requests/'.$this->id($id));
    }

    public function capture(string $id, int $minor): array
    {
        $this->positive($minor);

        return $this->call('POST', '/v3/payments/'.$this->id($id).'/capture', ['capture_amount' => $minor / 100]);
    }

    public function release(string $id): array
    {
        return $this->call('POST', '/v3/payments/'.$this->id($id).'/cancel');
    }

    public function cancelRequest(string $id): array
    {
        return $this->call('POST', '/v3/payment_requests/'.$this->id($id).'/cancel');
    }

    public function checkoutUrl(mixed $url): string
    {
        $parts = is_string($url) ? parse_url($url) : false;
        if (! is_array($parts) || ($parts['scheme'] ?? null) !== 'https'
            || ! in_array($parts['host'] ?? '', ['checkout-staging.xendit.co', 'dev.xen.to'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            throw new XenditUnavailable;
        }

        return $url;
    }

    public function authenticationUrl(mixed $url): string
    {
        $parts = is_string($url) && ! preg_match('/[\x00-\x20\x7f\\\\]/', $url) ? parse_url($url) : false;
        if (! is_array($parts) || ($parts['scheme'] ?? null) !== 'https'
            || ! in_array(strtolower($parts['host'] ?? ''), config('xendit.three_ds_hosts', []), true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            throw new XenditUnavailable;
        }

        return $url;
    }

    public function identifier(mixed $value): string
    {
        if (! is_string($value) || ! preg_match('/\A[a-zA-Z0-9_-]{1,80}\z/', $value)) {
            throw new XenditUnavailable;
        }

        return $value;
    }

    private function id(string $value): string
    {
        return $this->identifier($value);
    }

    private function positive(int $minor): void
    {
        if ($minor <= 0) {
            throw new XenditUnavailable;
        }
    }

    private function returnUrl(): string
    {
        return rtrim((string) config('xendit.return_origin'), '/').'/payment-methods';
    }

    private function call(string $method, string $path, array $body = []): array
    {
        if (! $this->enabled()) {
            throw new XenditUnavailable;
        }

        try {
            $client = Http::baseUrl('https://api.xendit.co')
                ->withBasicAuth(config('xendit.secret_key'), '')
                ->acceptJson()->asJson()->withoutRedirecting()
                ->connectTimeout(5)->timeout(15);
            if (str_starts_with($path, '/v3/')) {
                $client = $client->withHeaders(['api-version' => '2024-11-11']);
            }
            // Never automatically retry a financial mutation after ambiguous network failure.
            $response = $method === 'GET' ? $client->get($path) : $client->post($path, $body);
            if (! $response->successful() || ! is_array($response->json())) {
                throw new XenditUnavailable;
            }

            return $response->json();
        } catch (ConnectionException) {
            // Do not propagate transport request bodies, response data, or credentials to logs.
            throw new XenditUnavailable;
        }
    }
}
