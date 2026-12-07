<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    use HasFactory;

    public const TIER_FREE_ACCESS = 'FREE_ACCESS';
    public const TIER_STANDARD_VENDOR = 'STANDARD_VENDOR';
    public const TIER_PRO_BUSINESS = 'PRO_BUSINESS';

    public const PLANS = [
        self::TIER_FREE_ACCESS => [
            'id' => self::TIER_FREE_ACCESS,
            'name' => 'Free Access',
            'audience' => 'Clients & Everyday Users',
            'currency' => 'EUR',
            'eur_monthly' => 0,
            'eur_annual' => 0,
            'features' => [
                'Browse all 30 specialist service categories',
                'View verified vendor profiles and reviews',
                'Send booking inquiries and connect directly',
            ],
        ],
        self::TIER_STANDARD_VENDOR => [
            'id' => self::TIER_STANDARD_VENDOR,
            'name' => 'Standard Vendor',
            'audience' => 'Artisans & Solo Pros',
            'currency' => 'EUR',
            'eur_monthly' => 2.99,
            'eur_annual' => 26.99,
            'features' => [
                'Verified business storefront in the directory',
                'Receive direct client leads and booking requests',
                'Manage services, availability, and online payments',
            ],
        ],
        self::TIER_PRO_BUSINESS => [
            'id' => self::TIER_PRO_BUSINESS,
            'name' => 'Pro Business',
            'audience' => 'Growing Brands & Teams',
            'currency' => 'EUR',
            'eur_monthly' => 4.99,
            'eur_annual' => 44.99,
            'features' => [
                'Everything included in Standard Vendor',
                'Featured placement at the top of category searches',
                'Verified Pro badge and social media spotlight',
            ],
        ],
    ];

    protected $fillable = [
        'user_id',
        'tier',
        'region',
        'currency',
        'gateway',
        'gateway_customer_id',
        'gateway_payment_method_token',
        'gateway_customer_email',
        'card_brand',
        'card_last4',
        'stripe_subscription_id',
        'stripe_price_id',
        'plan_interval',
        'status',
        'current_period_start',
        'current_period_end',
        'trial_ends_at',
        'next_charge_amount',
        'trial_charged_at',
        'canceled_at',
    ];

    protected $casts = [
        'current_period_start' => 'datetime',
        'current_period_end' => 'datetime',
        'trial_ends_at' => 'datetime',
        'next_charge_amount' => 'decimal:2',
        'trial_charged_at' => 'datetime',
        'canceled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'ACTIVE';
    }

    public function isPro(): bool
    {
        return $this->isActive() && $this->tier === self::TIER_PRO_BUSINESS;
    }

    public function monthlyEquivalentEur(): float
    {
        $tier = self::PLANS[$this->tier] ?? self::PLANS[self::TIER_STANDARD_VENDOR];

        if ($this->plan_interval === 'ANNUAL') {
            return round($tier['eur_annual'] / 12, 2);
        }

        return (float) $tier['eur_monthly'];
    }
}
