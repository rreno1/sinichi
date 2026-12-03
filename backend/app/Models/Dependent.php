<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Dependent extends Model {
    use HasFactory;
    protected $fillable = ['name','birth_date','relationship','authority_declared_at'];
    protected function casts(): array {
        return ['name'=>'encrypted','birth_date'=>'encrypted','authority_declared_at'=>'datetime'];
    }
    public function user() { return $this->belongsTo(User::class); }
    public function encounters() { return $this->hasMany(Encounter::class); }
}
