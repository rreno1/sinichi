<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'payload', 'created_at'])]
#[Hidden(['payload'])]
class PatientProfileVersion extends Model
{
    public const UPDATED_AT = null;

    public static function latestFor(User $patient): ?self
    {
        return self::query()->where('user_id', $patient->getKey())->orderByDesc('id')->first();
    }

    protected function casts(): array
    {
        return ['payload' => 'encrypted:array'];
    }
}
