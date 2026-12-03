<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Encounter extends Model {
    protected $fillable = ['user_id', 'coverage_id', 'service', 'concern'];
    protected function casts(): array { return ['concern' => 'encrypted']; }
}
