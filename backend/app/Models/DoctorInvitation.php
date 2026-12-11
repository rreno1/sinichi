<?php

namespace App\Models;

use App\Services\OperationsAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DoctorInvitation extends Model
{
    protected $primaryKey = 'digest';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['digest', 'email', 'issued_by', 'expires_at', 'created_at'];

    protected $hidden = ['digest'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'consumed_at' => 'datetime', 'created_at' => 'datetime'];
    }

    public static function issue(string $email, ?User $reviewer = null): ?string
    {
        abort_if(config('pilot.synthetic_only'), 404);
        abort_if($reviewer && ! app(OperationsAccess::class)->allows($reviewer, 'verification'), 403);
        $email = Str::lower(trim($email));
        if (User::where('email', $email)->exists()) {
            return null;
        }

        $token = Str::random(64);
        self::create([
            'digest' => hash('sha256', $token),
            'email' => $email,
            'issued_by' => $reviewer?->id,
            'expires_at' => now()->addDay(),
            'created_at' => now(),
        ]);

        return $token;
    }

    public static function isActive(string $digest, string $email, bool $lock = false): bool
    {
        $query = self::query()->whereKey($digest)->where('email', $email)
            ->whereNull('consumed_at')->where('expires_at', '>', now());

        return ($lock ? $query->lockForUpdate() : $query)->first() !== null;
    }
}
