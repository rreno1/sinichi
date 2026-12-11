<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoctorCredential extends Model
{
    public const DOCUMENTS = [
        'diploma' => 'Doctor of Medicine diploma',
        'prc_card' => 'PRC professional identification card',
        'prc_registration' => 'PRC certificate of registration',
        'government_id' => 'Government-issued ID',
        'cv' => 'Professional curriculum vitae',
        'good_standing' => 'Certificate of good standing (optional for this test)',
        'specialty' => 'Specialty or training certificate (if applicable)',
    ];

    public const REQUIRED = ['diploma', 'prc_card', 'prc_registration', 'government_id', 'cv'];

    protected $fillable = ['user_id', 'kind', 'encrypted_contents', 'size', 'created_at', 'updated_at'];

    protected $hidden = ['encrypted_contents'];
}
