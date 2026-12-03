<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Encounter extends Model {
    use HasFactory;
    protected $fillable = ['user_id', 'coverage_id', 'dependent_id', 'service', 'concern', 'current_location'];
    public function user() { return $this->belongsTo(User::class); }
    public function dependent() { return $this->belongsTo(Dependent::class); }
    public function coverage() { return $this->belongsTo(Coverage::class); }
    public function assistanceRequests() { return $this->hasMany(AssistanceRequest::class); }
    protected function casts(): array { return ['concern' => 'encrypted', 'current_location' => 'encrypted']; }
}
