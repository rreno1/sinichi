<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StaffInvitation extends Model {
    protected $fillable=['created_by','token_hash','expires_at','accepted_at'];
    protected $hidden=['token_hash'];
    protected function casts(): array { return ['expires_at'=>'datetime','accepted_at'=>'datetime']; }
    public function user() { return $this->belongsTo(User::class); }
}
