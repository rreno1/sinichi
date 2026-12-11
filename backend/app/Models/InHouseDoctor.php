<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InHouseDoctor extends Model
{
    protected $primaryKey = 'doctor_id';

    public $incrementing = false;

    protected $fillable = ['doctor_id', 'updated_by', 'enabled', 'created_at', 'updated_at'];
}
