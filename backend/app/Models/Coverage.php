<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Coverage extends Model {
    use HasFactory;
    protected $fillable = ['user_id', 'payer', 'member_number', 'provider_name', 'plan_name', 'expires_on'];
    protected $hidden = ['member_number'];
    public function user() { return $this->belongsTo(User::class); }
    public function encounters() { return $this->hasMany(Encounter::class); }
    protected function casts(): array { return ['member_number' => 'encrypted', 'plan_name' => 'encrypted', 'expires_on' => 'date:Y-m-d']; }
}
