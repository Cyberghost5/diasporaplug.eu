<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ArtisanProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'business_name',
        'slug',
        'bio',
        'city',
        'country',
        'country_code',
        'address_line',
        'latitude',
        'longitude',
        'service_radius_km',
        'hourly_rate',
        'member_discount_rate',
        'currency',
        'response_time',
        'years_active',
        'languages',
        'cover_image',
        'kyc_status',
        'kyc_id_doc_path',
        'kyc_address_doc_path',
        'kyc_rejection_reason',
        'stripe_connect_id',
        'stripe_payouts_enabled',
        'average_rating',
        'total_reviews',
        'is_featured',
        'is_active',
    ];

    protected $casts = [
        'languages' => 'array',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'average_rating' => 'decimal:2',
        'total_reviews' => 'integer',
        'hourly_rate' => 'integer',
        'member_discount_rate' => 'integer',
        'service_radius_km' => 'integer',
        'years_active' => 'integer',
        'stripe_payouts_enabled' => 'boolean',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (ArtisanProfile $profile) {
            if (empty($profile->slug) && !empty($profile->business_name)) {
                $profile->slug = Str::slug($profile->business_name) . '-' . Str::random(5);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function categories()
    {
        return $this->hasManyThrough(
            Category::class,
            Service::class,
            'artisan_profile_id',
            'id',
            'id',
            'category_id'
        )->distinct();
    }

    public function portfolioItems(): HasMany
    {
        return $this->hasMany(PortfolioItem::class)->orderBy('sort_order');
    }

    public function availabilitySchedules(): HasMany
    {
        return $this->hasMany(AvailabilitySchedule::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('kyc_status', 'APPROVED')
            ->where('is_active', true)
            ->whereHas('user', fn (Builder $q) => $q->where('is_suspended', false));
    }

    public function isPubliclyVisible(): bool
    {
        return $this->isApproved()
            && (bool) $this->is_active
            && $this->user !== null
            && ! (bool) $this->user->is_suspended;
    }

    public function isApproved(): bool
    {
        return $this->kyc_status === 'APPROVED';
    }

    public function isPending(): bool
    {
        return $this->kyc_status === 'PENDING';
    }
}
