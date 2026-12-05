<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'group',
        'description',
        'is_secret',
    ];

    protected $casts = [
        'is_secret' => 'boolean',
    ];

    /**
     * Retrieve a setting value by key with fallback.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();
        if (! $setting || $setting->value === null) {
            return $default;
        }

        // Auto parse booleans & json
        if ($setting->value === 'true' || $setting->value === '1') {
            return true;
        }
        if ($setting->value === 'false' || $setting->value === '0') {
            return false;
        }

        return $setting->value;
    }

    /**
     * Store or update a setting.
     */
    public static function set(string $key, mixed $value, string $group = 'payment', ?string $description = null, bool $isSecret = false): self
    {
        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        }

        return static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'group' => $group,
                'description' => $description,
                'is_secret' => $isSecret,
            ]
        );
    }

    /**
     * Get the globally active payment gateway (STRIPE, PAYSTACK, or FLUTTERWAVE).
     */
    public static function getActiveGateway(): string
    {
        $gateway = strtoupper((string) static::get('active_payment_gateway', config('services.payment_gateway', 'STRIPE')));
        if (! in_array($gateway, ['STRIPE', 'PAYSTACK', 'FLUTTERWAVE'])) {
            return 'STRIPE';
        }
        return $gateway;
    }

    /**
     * Get the platform booking fee percentage charged to Free Access clients at checkout.
     */
    public static function getClientBookingFeePercent(): float
    {
        $setting = static::where('key', 'client_booking_fee_percent')->first();
        if (! $setting || $setting->value === null || $setting->value === '') {
            return 10.0;
        }

        return max(0.0, min(50.0, (float) $setting->value));
    }

    /**
     * Get the platform order fee percentage charged on Physical Store / Food Shop orders.
     */
    public static function getPhysicalStoreFeePercent(): float
    {
        $setting = static::where('key', 'physical_store_fee_percent')->first();
        if (! $setting || $setting->value === null || $setting->value === '') {
            return 5.0;
        }

        return max(0.0, min(50.0, (float) $setting->value));
    }

    /**
     * Get list of enabled payment gateways for client selection.
     */
    public static function getEnabledGateways(): array
    {
        $gateways = [];

        if (static::get('stripe_enabled', true)) {
            $gateways[] = [
                'id' => 'STRIPE',
                'name' => 'Stripe Connect',
                'description' => 'Credit/Debit Card, Apple Pay, Google Pay, SEPA Direct Debit',
                'currencies' => ['EUR'],
                'icon' => 'CreditCard',
                'badge' => 'Secure Payment Protection',
            ];
        }

        if (static::get('paystack_enabled', true)) {
            $gateways[] = [
                'id' => 'PAYSTACK',
                'name' => 'Paystack',
                'description' => 'International Cards, Mobile Money, Bank Transfer, Apple Pay',
                'currencies' => ['EUR'],
                'icon' => 'Zap',
                'badge' => 'African & Diaspora Direct',
            ];
        }

        if (static::get('flutterwave_enabled', true)) {
            $gateways[] = [
                'id' => 'FLUTTERWAVE',
                'name' => 'Flutterwave',
                'description' => 'Global Cards, Mobile Money, Bank Accounts',
                'currencies' => ['EUR'],
                'icon' => 'Globe',
                'badge' => 'Pan-African & Worldwide',
            ];
        }

        // If all toggled off, fallback to default active
        if (empty($gateways)) {
            $gateways[] = [
                'id' => 'STRIPE',
                'name' => 'Stripe Connect',
                'description' => 'Global Cards, Apple Pay, SEPA',
                'currencies' => ['EUR'],
                'icon' => 'CreditCard',
                'badge' => 'Default',
            ];
        }

        return $gateways;
    }
}
