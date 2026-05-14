<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Booking extends Model
{
    use HasFactory;

    public const STATUS_RESERVED = 'reserved';
    public const STATUS_CHECKED_IN = 'checked_in';
    public const STATUS_CHECKED_OUT = 'checked_out';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'reference_code',
        'user_id',
        'room_id',
        'guest_name',
        'guest_email',
        'guest_phone',
        'check_in_date',
        'check_out_date',
        'guests_count',
        'total_amount',
        'status',
        'checked_in_at',
        'checked_out_at',
        'special_requests',
    ];

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            if (! $booking->reference_code) {
                $booking->reference_code = static::generateReferenceCode();
            }
        });
    }

    private static function generateReferenceCode(): string
    {
        do {
            $code = 'BK-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (static::query()->where('reference_code', $code)->exists());

        return $code;
    }

    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'total_amount' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }
}
