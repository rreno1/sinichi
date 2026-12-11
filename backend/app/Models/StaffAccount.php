<?php

namespace App\Models;

use App\AccountNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StaffAccount extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = ['user_id', 'created_at', 'updated_at'];

    protected $hidden = ['setup_digest'];

    public static function invite(User $admin, string $name, string $email, bool $verification, bool $billing): bool
    {
        self::admin($admin);
        abort_unless($verification || $billing, 422);
        $email = Str::lower(trim($email));
        $code = Str::random(64);
        try {
            $user = DB::transaction(function () use ($admin, $name, $email, $verification, $billing, $code): ?User {
                $user = User::where('email', $email)->lockForUpdate()->first();
                if ($user) {
                    if ($user->role !== 'staff' || $user->email_verified_at !== null
                        || ! self::query()->whereKey($user->id)->where('state', 'pending')->exists()) {
                        return null;
                    }
                    $user->name = $name;
                    $user->save();
                } else {
                    $user = new User(['name' => $name, 'email' => $email, 'password' => Str::random(64)]);
                    $user->role = 'staff';
                    $user->save();
                    self::create(['user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
                }
                self::query()->whereKey($user->id)->update([
                    'state' => 'pending', 'verification' => $verification, 'billing' => $billing,
                    'setup_digest' => hash('sha256', $code), 'setup_expires_at' => now()->addDay(), 'updated_at' => now(),
                ]);
                self::audit($admin, $user, 'invited');

                return $user;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            return false;
        }
        if (! $user) {
            return false;
        }
        $message = (new MailMessage)
            ->subject('agac telecare Operations account setup')
            ->line('An administrator invited you to set up your individual staff account.')
            ->line('Your single-use setup code is: '.$code)
            ->action('Set up staff account', rtrim(config('app.url'), '/').route('staff.setup', absolute: false))
            ->line('The code expires after 24 hours. Do not share it. If unexpected, contact your administrator.');
        $user->notify(new AccountNotification($message));

        return true;
    }

    public static function activate(string $email, #[\SensitiveParameter] string $code, #[\SensitiveParameter] string $password): bool
    {
        abort_unless(self::operationsEnabled(), 404);

        return DB::transaction(function () use ($email, $code, $password): bool {
            $user = User::where('email', Str::lower(trim($email)))->where('role', 'staff')->lockForUpdate()->first();
            if (! $user || $user->email_verified_at !== null) {
                return false;
            }
            $account = self::query()->whereKey($user->id)->lockForUpdate()->first();
            if (! $account || $account->state !== 'pending' || ! $account->setup_digest
                || $account->setup_expires_at <= now()->toDateTimeString()
                || ! hash_equals($account->setup_digest, hash('sha256', $code))) {
                return false;
            }
            $user->password = $password;
            $user->email_verified_at = now();
            $user->save();
            self::query()->whereKey($user->id)->update([
                'state' => 'active', 'setup_digest' => null, 'setup_expires_at' => null, 'updated_at' => now(),
            ]);
            self::audit($user, $user, 'activated');

            return true;
        }, attempts: 3);
    }

    public static function changeAccess(User $admin, User $staff, bool $enabled, bool $verification, bool $billing): void
    {
        self::admin($admin);
        abort_unless($staff->role === 'staff' && (! $enabled || ($verification || $billing)), 422);
        DB::transaction(function () use ($admin, $staff, $enabled, $verification, $billing): void {
            $user = User::whereKey($staff->id)->lockForUpdate()->firstOrFail();
            $account = self::query()->whereKey($user->id)->lockForUpdate()->first();
            abort_unless($account && (! $enabled || $user->email_verified_at !== null), 409);
            self::query()->whereKey($user->id)->update([
                'state' => $enabled ? 'active' : 'disabled', 'verification' => $verification, 'billing' => $billing,
                'setup_digest' => null, 'setup_expires_at' => null, 'updated_at' => now(),
            ]);
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $user->id)->delete();
            }
            self::audit($admin, $user, 'access_updated');
        }, attempts: 3);
    }

    private static function admin(User $admin): void
    {
        abort_unless(self::operationsEnabled(), 404);
        abort_unless($admin->role === 'admin' && $admin->email_verified_at !== null, 403);
    }

    private static function audit(User $actor, User $staff, string $action): void
    {
        $account = self::query()->whereKey($staff->id)->first();
        DB::table('staff_access_events')->insert([
            'staff_id' => $staff->id, 'actor_id' => $actor->id, 'action' => $action,
            'state' => $account->state, 'verification' => $account->verification, 'billing' => $account->billing,
            'created_at' => now(),
        ]);
    }

    public static function operationsEnabled(): bool
    {
        return config('pilot.doctor_review') && app()->environment('local', 'testing') && ! config('pilot.synthetic_only');
    }

    public static function allows(?User $user, string $permission): bool
    {
        if (! self::operationsEnabled() || ! $user || $user->email_verified_at === null
            || ! in_array($permission, ['workspace', 'verification', 'billing'], true)) {
            return false;
        }
        if ($user->role === 'admin') {
            return true;
        }
        if ($user->role !== 'staff') {
            return false;
        }
        $account = self::query()->whereKey($user->id)->where('state', 'active')->first();

        return $account && ($permission === 'workspace' ? ($account->verification || $account->billing) : (bool) $account->$permission);
    }
}
