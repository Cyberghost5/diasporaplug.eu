<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Booking extends Model
{
    use HasFactory;

    public ?string $redirect_url = null;
    public bool $requires_redirect = false;
    public ?string $payment_gateway = null;

    protected $fillable = [
        'booking_reference',
        'client_id',
        'artisan_profile_id',
        'service_id',
        'scheduled_start_at',
        'scheduled_end_at',
        'service_address',
        'fulfillment_type',
        'quantity',
        'client_notes',
        'currency',
        'subtotal_amount',
        'platform_fee_amount',
        'total_amount',
        'status',
        'completed_at',
    ];

    protected $casts = [
        'scheduled_start_at' => 'datetime',
        'scheduled_end_at' => 'datetime',
        'completed_at' => 'datetime',
        'quantity' => 'integer',
        'subtotal_amount' => 'float',
        'platform_fee_amount' => 'float',
        'total_amount' => 'float',
    ];

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            if (empty($booking->booking_reference)) {
                $booking->booking_reference = 'DP-' . strtoupper(Str::random(6));
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function artisanProfile(): BelongsTo
    {
        return $this->belongsTo(ArtisanProfile::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function dispute(): HasOne
    {
        return $this->hasOne(Dispute::class);
    }
}
