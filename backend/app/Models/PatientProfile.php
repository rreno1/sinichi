<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class PatientProfile extends Model {
    use HasFactory;
    protected $fillable = ['user_id', 'birth_date', 'phone', 'consented_at'];
    protected function casts(): array { return ['birth_date' => 'encrypted', 'phone' => 'encrypted', 'consented_at' => 'datetime']; }
}
