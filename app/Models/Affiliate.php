<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Affiliate extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'code',
        'client_commission_eur',
        'artisan_commission_eur',
        'clicks_count',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'client_commission_eur' => 'decimal:2',
        'artisan_commission_eur' => 'decimal:2',
        'clicks_count' => 'integer',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(AffiliateReferral::class);
    }

    public static function defaultClientCommissionEur(): float
    {
        return (float) PlatformSetting::get('affiliate_default_client_commission_eur', '1.00');
    }

    public static function defaultArtisanCommissionEur(): float
    {
        return (float) PlatformSetting::get('affiliate_default_artisan_commission_eur', '5.00');
    }

    public function effectiveClientCommissionEur(): float
    {
        return $this->client_commission_eur !== null
            ? (float) $this->client_commission_eur
            : self::defaultClientCommissionEur();
    }

    public function effectiveArtisanCommissionEur(): float
    {
        return $this->artisan_commission_eur !== null
            ? (float) $this->artisan_commission_eur
            : self::defaultArtisanCommissionEur();
    }

    public function invitePath(): string
    {
        return '/affiliate/' . $this->code;
    }
}
