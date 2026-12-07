<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'artisan_profile_id',
        'type',
        'amount',
        'currency',
        'base_amount_eur',
        'gateway',
        'gateway_reference',
        'gateway_response',
        'stripe_payment_intent_id',
        'stripe_transfer_id',
        'status',
    ];

    protected $casts = [
        'amount' => 'float',
        'base_amount_eur' => 'float',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function artisanProfile(): BelongsTo
    {
        return $this->belongsTo(ArtisanProfile::class);
    }
}
