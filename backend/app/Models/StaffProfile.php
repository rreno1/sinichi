<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class StaffProfile extends Model {
    use HasFactory;
    protected $fillable=['phone','department','professional_registration','acknowledged_at'];
    protected $hidden=['professional_registration'];
    protected function casts(): array { return ['phone'=>'encrypted','professional_registration'=>'encrypted','acknowledged_at'=>'datetime']; }
    public function user() { return $this->belongsTo(User::class); }
}
