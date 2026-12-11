<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'revision', 'step', 'payload'])]
#[Hidden(['payload'])]
class PatientProfileDraft extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    public static function forPatient(User $patient): ?self
    {
        return self::query()->find($patient->getKey());
    }

    protected function casts(): array
    {
        return ['payload' => 'encrypted:array', 'step' => 'integer'];
    }
}
