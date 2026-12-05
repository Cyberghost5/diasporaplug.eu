<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionCheckout extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'reference',
        'tier',
        'plan_interval',
        'gateway',
        'gateway_session_id',
        'gateway_customer_id',
        'amount',
        'verification_amount',
        'currency',
        'is_trial',
        'trial_days',
        'redeem_waitlist',
        'status',
        'completed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'verification_amount' => 'decimal:2',
        'is_trial' => 'boolean',
        'trial_days' => 'integer',
        'redeem_waitlist' => 'boolean',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
