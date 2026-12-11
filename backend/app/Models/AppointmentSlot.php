<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppointmentSlot extends Model
{
    protected $fillable = ['doctor_id', 'created_by', 'starts_at', 'ends_at', 'state', 'created_at', 'updated_at'];
}
