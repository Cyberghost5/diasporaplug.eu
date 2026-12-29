<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\HasAvatarUpload;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ArtisanProfile extends Model
{
    use HasFactory, HasAvatarUpload;

    protected $fillable = [
        'user_id',
        'business_name',
        'slug',
        'business_type',
        'bio',
        'city',
        'country',
        'country_code',
        'address_line',
        'offers_pickup',
        'offers_delivery',
        'prep_time_minutes',
        'latitude',
        'longitude',
        'service_radius_km',
        'hourly_rate',
        'member_discount_rate',
        'currency',
        'response_time',
        'years_active',
        'languages',
        'social_links',
        'cover_image',
        'avatar_url',
        'kyc_status',
        'kyc_id_doc_path',
        'kyc_address_doc_path',
        'kyc_rejection_reason',
        'stripe_connect_id',
        'stripe_payouts_enabled',
        'payout_method',
        'payout_currency',
        'payout_bank_country',
        'paystack_recipient_code',
        'payout_bank_code',
        'payout_bank_name',
        'payout_account_number',
        'payout_account_name',
        'average_rating',
        'total_reviews',
        'is_featured',
        'is_active',
    ];

    protected $attributes = [
        'is_active' => false,
    ];

    protected $casts = [
        'languages' => 'array',
        'social_links' => 'array',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'average_rating' => 'decimal:2',
        'total_reviews' => 'integer',
        'hourly_rate' => 'integer',
        'prep_time_minutes' => 'integer',
        'member_discount_rate' => 'integer',
        'service_radius_km' => 'integer',
        'years_active' => 'integer',
        'stripe_payouts_enabled' => 'boolean',
        'offers_pickup' => 'boolean',
        'offers_delivery' => 'boolean',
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

    /**
     * Resolve this business profile's own logo, falling back to the owner account avatar.
     */
    public function displayAvatarUrl(): ?string
    {
        return $this->avatar_url ?: $this->user?->avatar_url;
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

    public function isPhysicalStore(): bool
    {
        return in_array($this->business_type, ['PHYSICAL_STORE', 'HYBRID'], true);
    }

    /**
     * Resolve display starting price: lowest active catalog item for stores, or hourly rate for mobile artisans.
     */
    public function resolveStartingPrice(): float
    {
        if ($this->isPhysicalStore()) {
            $prices = $this->relationLoaded('services')
                ? $this->services->where('is_active', true)->pluck('price_amount')
                : $this->services()->where('is_active', true)->pluck('price_amount');

            $minServicePrice = $prices
                ->map(fn ($v) => (float) $v)
                ->filter(fn ($v) => $v > 0)
                ->min();

            if ($minServicePrice !== null) {
                return round((float) $minServicePrice, 2);
            }
        }

        return (float) ($this->hourly_rate ?? 0);
    }

    /**
     * Build serializable weekly working hours and blocked dates for frontend booking pickers.
     */
    public function getScheduleSnapshot(): array
    {
        $entries = $this->relationLoaded('availabilitySchedules')
            ? $this->availabilitySchedules
            : $this->availabilitySchedules()->get();

        $weekly = [];
        $blockedDates = [];

        foreach ($entries as $entry) {
            if ($entry->specific_date) {
                if ($entry->is_blocked) {
                    $blockedDates[] = $entry->specific_date->format('Y-m-d');
                }
            } elseif ($entry->day_of_week !== null) {
                $weekly[(int) $entry->day_of_week] = [
                    'day_of_week' => (int) $entry->day_of_week,
                    'start_time' => $entry->start_time ? substr((string) $entry->start_time, 0, 5) : '09:00',
                    'end_time' => $entry->end_time ? substr((string) $entry->end_time, 0, 5) : '18:00',
                    'is_blocked' => (bool) $entry->is_blocked,
                ];
            }
        }

        return [
            'weekly' => $weekly,
            'blocked_dates' => array_values(array_unique($blockedDates)),
        ];
    }

    /**
     * Return a human-readable validation message if the requested start time violates saved availability rules.
     */
    public function validateBookingSlot(\Carbon\Carbon $start): ?string
    {
        $entries = $this->relationLoaded('availabilitySchedules')
            ? $this->availabilitySchedules
            : $this->availabilitySchedules()->get();

        if ($entries->isEmpty()) {
            return null;
        }

        $dateStr = $start->toDateString();
        $specific = $entries->first(fn ($e) => $e->specific_date && $e->specific_date->format('Y-m-d') === $dateStr);
        if ($specific && $specific->is_blocked) {
            return __('This artisan is unavailable on :date.', ['date' => $start->toFormattedDateString()]);
        }

        $weeklyRule = $entries->first(fn ($e) => $e->specific_date === null && (int) $e->day_of_week === (int) $start->dayOfWeek);
        if (! $weeklyRule) {
            return null;
        }

        if ($weeklyRule->is_blocked) {
            return __('This artisan is closed on :day.', ['day' => $start->englishDayOfWeek . 's']);
        }

        $timeStr = $start->format('H:i');
        $startStr = $weeklyRule->start_time ? substr((string) $weeklyRule->start_time, 0, 5) : '09:00';
        $endStr = $weeklyRule->end_time ? substr((string) $weeklyRule->end_time, 0, 5) : '18:00';

        if ($timeStr < $startStr || $timeStr >= $endStr) {
            return __('Bookings on :day are available between :start and :end.', [
                'day' => $start->englishDayOfWeek,
                'start' => $startStr,
                'end' => $endStr,
            ]);
        }

        return null;
    }

    /**
     * Find the next valid future booking/order slot respecting saved weekly hours and blocked dates.
     */
    public function resolveNextAvailableSlot(): \Carbon\Carbon
    {
        $entries = $this->relationLoaded('availabilitySchedules')
            ? $this->availabilitySchedules
            : $this->availabilitySchedules()->get();

        $weeklyMap = [];
        foreach ($entries as $entry) {
            if ($entry->specific_date === null && $entry->day_of_week !== null) {
                $weeklyMap[(int) $entry->day_of_week] = $entry;
            }
        }

        for ($offset = 1; $offset <= 14; $offset++) {
            $day = now()->addDays($offset)->startOfDay();
            $weekly = $weeklyMap[(int) $day->dayOfWeek] ?? null;

            $hour = 10;
            $minute = 0;

            if ($weekly && ! $weekly->is_blocked && $weekly->start_time) {
                $startStr = substr((string) $weekly->start_time, 0, 5);
                $endStr = $weekly->end_time ? substr((string) $weekly->end_time, 0, 5) : '18:00';
                $chosen = ($startStr <= '10:00' && '10:00' < $endStr) ? '10:00' : $startStr;
                [$h, $m] = array_map('intval', explode(':', $chosen));
                $hour = $h;
                $minute = $m;
            }

            $candidate = $day->copy()->setTime($hour, $minute);
            if ($this->validateBookingSlot($candidate) === null) {
                return $candidate;
            }
        }

        return now()->addDay()->setTime(10, 0);
    }

    /**
     * Normalize a single URL string for safe http(s) storage and rendering.
     */
    public static function normalizeSocialUrl(?string $raw): ?string
    {
        $url = trim((string) $raw);
        if ($url === '') {
            return null;
        }

        if (! preg_match('#^https?://#i', $url)) {
            if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $url)) {
                return null;
            }
            $url = 'https://' . ltrim($url, '/');
        }

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = (string) parse_url($url, PHP_URL_HOST);

        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || ! str_contains($host, '.')) {
            return null;
        }

        return $url;
    }

    /**
     * Stored social media & website links stripped of blanks/invalid entries.
     *
     * @return array<int, string>
     */
    public function normalizedSocialLinks(): array
    {
        $raw = $this->social_links;
        if (! is_array($raw)) {
            return [];
        }

        $links = [];
        foreach ($raw as $item) {
            $url = is_string($item) ? self::normalizeSocialUrl($item) : null;
            if ($url !== null && ! in_array($url, $links, true)) {
                $links[] = $url;
            }
        }

        return $links;
    }

    /**
     * Social media & website links visible for the owner's active subscription tier.
     *
     * @return array<int, string>
     */
    public function visibleSocialLinks(): array
    {
        $max = (int) ($this->user?->maxSocialLinks() ?? 0);
        if ($max <= 0) {
            return [];
        }

        return array_slice($this->normalizedSocialLinks(), 0, $max);
    }
}
