<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;
    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];
    public function patientProfile() { return $this->hasOne(PatientProfile::class); }
    public function coverages() { return $this->hasMany(Coverage::class); }
    public function dependents() { return $this->hasMany(Dependent::class); }
    public function encounters() { return $this->hasMany(Encounter::class); }
    protected function casts(): array { return ['password' => 'hashed', 'email_verified_at' => 'datetime']; }
}
