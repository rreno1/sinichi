<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class DoctorShift extends Model {
    use HasFactory;
    protected $fillable=['doctor_id','starts_at','ends_at','fee_centavos','created_by'];
    protected function casts(): array {return ['starts_at'=>'datetime','ends_at'=>'datetime','fee_centavos'=>'integer'];}
    public function doctor(){return $this->belongsTo(User::class,'doctor_id');}
}
