<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PatientProfile extends Model {
    protected $fillable = ['user_id', 'birth_date', 'phone', 'consented_at'];
    protected function casts(): array { return ['birth_date' => 'encrypted', 'phone' => 'encrypted', 'consented_at' => 'datetime']; }
}
