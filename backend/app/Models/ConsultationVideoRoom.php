<?php

namespace App\Models;

use App\Services\ConsultationWorkflow;
use App\Services\RehearsalEnvironment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ConsultationVideoRoom extends Model
{
    protected $primaryKey = 'consultation_id';

    public $incrementing = false;

    protected $fillable = ['consultation_id', 'generation', 'created_at', 'updated_at'];

    protected $hidden = ['patient_client', 'doctor_client', 'offer', 'answer'];

    public static function enabled(): bool
    {
        return app(ConsultationWorkflow::class)->enabled() && config('video.enabled')
            && (self::relayConfigured()
                || (! RehearsalEnvironment::videoStagingRequested()
                    && strlen((string) config('video.turn_secret')) >= 32 && self::urls() !== []));
    }

    public static function connect(User $user, int $id, string $client): array
    {
        $snapshot = self::locked($user, $id, function (object $room) use ($user, $id, $client): array {
            $role = $user->role;
            $digest = self::digest($client);
            $key = $role.'_client';
            abort_if($room->$key !== null && ! hash_equals($room->$key, $digest), 409, 'Another browser is connected.');
            self::updateRoom($id, [$key => $digest, $role.'_seen_at' => now()]);
            return self::snapshot($id, $role);
        });

        if (self::relayConfigured()) {
            // Never mint relay credentials before authorization or during the database lock.
            $servers = self::mintRelayCredentials();
            $current = self::poll($user, $id, $client);
            abort_unless($current['generation'] === $snapshot['generation'], 409);

            return $current + ['iceServers' => $servers];
        }

        $username = (now()->addMinutes(30)->timestamp).':'.Str::random(32);

        return $snapshot + ['iceServers' => [[
            'urls' => self::urls(),
            'username' => $username,
            'credential' => base64_encode(hash_hmac('sha1', $username, config('video.turn_secret'), true)),
        ]]];
    }

    public static function poll(User $user, int $id, string $client): array
    {
        return self::locked($user, $id, function (object $room) use ($user, $id, $client): array {
            self::assertClient($room, $user->role, $client);
            self::updateRoom($id, [$user->role.'_seen_at' => now()]);

            return self::snapshot($id, $user->role);
        });
    }

    public static function signal(User $user, int $id, string $client, string $generation, string $kind, string $sdp): array
    {
        abort_unless($kind === ($user->role === 'patient' ? 'offer' : 'answer'), 403);
        self::validateSdp($sdp);

        return self::locked($user, $id, function (object $room) use ($user, $id, $client, $generation, $kind, $sdp): array {
            self::assertClient($room, $user->role, $client);
            abort_unless($room->generation === $generation && $room->patient_client && $room->doctor_client, 409);
            abort_if($kind === 'answer' && ! $room->offer, 409);
            if ($room->$kind !== null) {
                // A network retry may repeat exactly the same message, never replace it.
                abort_unless(hash_equals(Crypt::decryptString($room->$kind), $sdp), 409);
            } else {
                self::updateRoom($id, [$kind => Crypt::encryptString($sdp)]);
            }
            self::updateRoom($id, [$user->role.'_seen_at' => now()]);

            return self::snapshot($id, $user->role);
        });
    }

    public static function disconnect(User $user, int $id, string $client): void
    {
        self::locked($user, $id, function (object $room) use ($user, $id, $client): void {
            self::assertClient($room, $user->role, $client);
            self::updateRoom($id, [
                $user->role.'_client' => null, $user->role.'_seen_at' => null,
                'generation' => (string) Str::uuid(), 'offer' => null, 'answer' => null,
            ]);
        });
    }

    public static function purge(): void
    {
        self::query()->where(function ($query): void {
            $query->where('updated_at', '<', now()->subMinutes(2))
                ->orWhereNotIn('consultation_id', DB::table('consultations')->whereIn('status', ['in_room', 'ready'])->select('id'));
        })->delete();
    }

    private static function locked(User $user, int $id, callable $callback): mixed
    {
        abort_unless(self::enabled(), 404);

        return DB::transaction(function () use ($user, $id, $callback) {
            DB::table('consultations')->where('id', $id)->lockForUpdate()->first();
            $visit = app(ConsultationWorkflow::class)->participant($user, $id);
            abort_unless(in_array($visit->status, ['in_room', 'ready'], true)
                && $visit->patient_joined_at && $visit->doctor_joined_at, 409);
            $room = self::query()->whereKey($id)->lockForUpdate()->first();
            if (! $room) {
                self::create([
                    'consultation_id' => $id, 'generation' => (string) Str::uuid(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $room = self::query()->whereKey($id)->first();
            }
            $expired = [];
            foreach (['patient', 'doctor'] as $role) {
                if ($room->{$role.'_client'} && $room->{$role.'_seen_at'} < now()->subSeconds(40)->toDateTimeString()) {
                    $expired[$role.'_client'] = null;
                    $expired[$role.'_seen_at'] = null;
                }
            }
            if ($expired) {
                self::updateRoom($id, $expired + ['generation' => (string) Str::uuid(), 'offer' => null, 'answer' => null]);
                $room = self::query()->whereKey($id)->first();
            }

            return $callback($room);
        }, attempts: 3);
    }

    private static function snapshot(int $id, string $role): array
    {
        $room = self::query()->whereKey($id)->first();
        $peer = $role === 'patient' ? 'doctor' : 'patient';
        $kind = $role === 'patient' ? 'answer' : 'offer';

        return [
            'generation' => $room->generation,
            'peerPresent' => $room->{$peer.'_client'} !== null,
            'remote' => $room->$kind ? ['type' => $kind, 'sdp' => Crypt::decryptString($room->$kind)] : null,
        ];
    }

    private static function assertClient(object $room, string $role, string $client): void
    {
        $stored = $room->{$role.'_client'};
        abort_unless(is_string($stored) && hash_equals($stored, self::digest($client)), 409);
    }

    private static function digest(string $client): string
    {
        return hash_hmac('sha256', $client, config('app.key'));
    }

    private static function updateRoom(int $id, array $fields): void
    {
        self::query()->whereKey($id)->update($fields + ['updated_at' => now()]);
    }

    private static function urls(): array
    {
        $urls = array_values(array_filter(array_map('trim', explode(',', (string) config('video.turn_urls')))));
        if (count($urls) > 4) {
            return [];
        }
        foreach ($urls as $url) {
            if (! preg_match('/\Aturns?:[a-z0-9.-]+:[0-9]{1,5}(?:\?transport=(?:udp|tcp))?\z/i', $url)) {
                return [];
            }
        }

        return $urls;
    }

    private static function validateSdp(string $sdp): void
    {
        abort_unless(str_starts_with($sdp, 'v=0') && str_contains($sdp, 'a=fingerprint:')
            && ! preg_match('/^m=application\b/m', $sdp), 422);
        preg_match_all('/^a=candidate:[^\r\n]+/m', $sdp, $matches);
        abort_unless(count($matches[0]) > 0 && count($matches[0]) <= 64, 422);
        foreach ($matches[0] as $candidate) {
            abort_unless(preg_match('/\btyp relay\b/', $candidate), 422);
        }
    }

    public static function relayConfigured(): bool
    {
        $token = (string) config('video.turnix_token');
        $region = (string) config('video.turnix_region');

        return preg_match('/\A[\x21-\x7e]{16,512}\z/', $token) === 1
            && preg_match('/\A[a-z0-9][a-z0-9-]{1,32}\z/', $region) === 1;
    }

    private static function mintRelayCredentials(): array
    {
        abort_unless(self::relayConfigured(), 503);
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
