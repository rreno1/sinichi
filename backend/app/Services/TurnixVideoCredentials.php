<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class TurnixVideoCredentials
{
    public function enabled(): bool
    {
        $token = (string) config('video.turnix_token');
        $region = (string) config('video.turnix_region');

        return preg_match('/\A[\x21-\x7e]{16,512}\z/', $token) === 1
            && preg_match('/\A[a-z0-9][a-z0-9-]{1,32}\z/', $region) === 1;
    }

    public function mint(): array
    {
        abort_unless($this->enabled(), 503);
        $region = (string) config('video.turnix_region');

        try {
            // No participant IP, account ID, names, or consultation data in this API request.
            $response = Http::withToken(config('video.turnix_token'))->acceptJson()
                ->withoutRedirecting()->connectTimeout(3)->timeout(5)
                ->post('https://turnix.io/api/v1/credentials/ice', ['ttl' => 1800, 'fixed_region' => $region]);
        } catch (ConnectionException) {
            abort(503, 'The private video relay is temporarily unavailable.');
        }

        abort_unless($response->successful(), 503, 'The private video relay is temporarily unavailable.');
        $requiredUrl = 'turns:'.$region.'.turnix.io:443?transport=tcp';
        foreach ((array) $response->json('iceServers', []) as $server) {
            if (! is_array($server) || ! in_array($requiredUrl, (array) ($server['urls'] ?? []), true)) {
                continue;
            }
            $user = $server['username'] ?? null;
            $pass = $server['credential'] ?? null;
            if (is_string($user) && is_string($pass)
                && preg_match('/\A[\x21-\x7e]{4,256}\z/', $user) === 1
                && preg_match('/\A[\x21-\x7e]{8,256}\z/', $pass) === 1) {
                return [['urls' => [$requiredUrl], 'username' => $user, 'credential' => $pass]];
            }
        }
        abort(503, 'The private video relay did not return a supported secure connection.');
    }
}
