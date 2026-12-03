<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Encounter extends Model {
    use HasFactory;
    protected $fillable = ['user_id', 'coverage_id', 'service', 'concern'];
    protected function casts(): array { return ['concern' => 'encrypted']; }
}
