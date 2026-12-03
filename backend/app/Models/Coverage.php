<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Coverage extends Model {
    use HasFactory;
    protected $fillable = ['user_id', 'payer', 'member_number'];
    protected $hidden = ['member_number'];
    protected function casts(): array { return ['member_number' => 'encrypted']; }
}
