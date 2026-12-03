<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Coverage extends Model {
    protected $fillable = ['user_id', 'payer', 'member_number'];
    protected $hidden = ['member_number'];
    protected function casts(): array { return ['member_number' => 'encrypted']; }
}
