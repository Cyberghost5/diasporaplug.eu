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

    public const CONTACT_SETTING_DEFAULTS = [
        'support_email' => 'support@diasporaplug.eu',
        'whatsapp_direct_contact' => '+33 1 86 95 00 00',
        'whatsapp_channel_url' => 'https://whatsapp.com/channel/diasporaplug',
        'support_hours' => 'Mon–Sat, 09:00 – 19:00 CET',
        'social_instagram' => 'https://instagram.com/diasporaplug.eu',
        'social_facebook' => 'https://facebook.com/diasporaplug.eu',
        'social_x' => 'https://x.com/diasporaplug_eu',
        'social_tiktok' => 'https://tiktok.com/@diasporaplug.eu',
        'social_youtube' => 'https://youtube.com/@diasporaplug',
        'social_linkedin' => 'https://linkedin.com/company/diasporaplug',
    ];

    /**
     * Retrieve editable Contact Support, WhatsApp, and Social Media configuration.
     */
    public static function getContactAndSocialSettings(): array
    {
        $stored = static::whereIn('key', array_keys(self::CONTACT_SETTING_DEFAULTS))
            ->pluck('value', 'key')
            ->all();

        $resolved = [];
        foreach (self::CONTACT_SETTING_DEFAULTS as $key => $default) {
            if (array_key_exists($key, $stored)) {
                $resolved[$key] = trim((string) ($stored[$key] ?? ''));
            } else {
                $resolved[$key] = $default;
            }
        }

        if ($resolved['support_email'] === '') {
            $resolved['support_email'] = 'support@diasporaplug.eu';
        }

        $resolved['whatsapp_direct_url'] = static::resolveWhatsAppUrl($resolved['whatsapp_direct_contact']);

        return $resolved;
    }

    /**
     * Convert a phone number or WhatsApp URL into a clean click-to-chat URL.
     */
    public static function resolveWhatsAppUrl(?string $value): string
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/^https?:\/\//i', $trimmed) === 1) {
            return $trimmed;
        }

        $digits = preg_replace('/\D+/', '', $trimmed);
        if ($digits === '') {
            return '';
        }

        return 'https://wa.me/' . $digits;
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
     * Get the Admin-configured EUR -> NGN exchange rate (1 EUR = X NGN).
     */
    public static function getEurToNgnRate(): float
    {
        $setting = static::where('key', 'eur_to_ngn_rate')->first();
        if (! $setting || $setting->value === null || $setting->value === '') {
            return 1750.0;
        }

        return max(1.0, (float) $setting->value);
    }

    /**
     * Get the configured checkout currencies allowed for a given gateway.
     *
     * @return array<int, string>
     */
    public static function getGatewayCurrencies(string $gatewayId): array
    {
        $key = strtolower(trim($gatewayId)) . '_currencies';
        $setting = static::where('key', $key)->first();

        if (! $setting || $setting->value === null || trim((string) $setting->value) === '') {
            return ['EUR', 'NGN'];
        }

        $parsed = collect(explode(',', (string) $setting->value))
            ->map(fn ($c) => strtoupper(trim($c)))
            ->filter(fn ($c) => in_array($c, ['EUR', 'NGN'], true))
            ->unique()
            ->values()
            ->all();

        return ! empty($parsed) ? $parsed : ['EUR', 'NGN'];
    }

    /**
     * Determine whether a gateway is enabled and accepts a specific currency.
     */
    public static function gatewaySupportsCurrency(string $gatewayId, string $currency): bool
    {
        $upperGateway = strtoupper(trim($gatewayId));
        $isEnabled = filter_var(
            static::get(strtolower($upperGateway) . '_enabled', true),
            FILTER_VALIDATE_BOOLEAN
        );

        if (! $isEnabled) {
            return false;
        }

        return in_array(strtoupper(trim($currency)), static::getGatewayCurrencies($upperGateway), true);
    }

    /**
     * Get the preferred active gateway that supports a given currency.
     */
    public static function getActiveGatewayForCurrency(string $currency): string
    {
        $primary = static::getActiveGateway();
        if (static::gatewaySupportsCurrency($primary, $currency)) {
            return $primary;
        }

        $supported = static::getEnabledGateways($currency);

        return $supported[0]['id'] ?? $primary;
    }

    /**
     * Get list of enabled payment gateways, optionally filtered by checkout currency.
     */
    public static function getEnabledGateways(?string $currencyFilter = null): array
    {
        $gateways = [];

        if (static::get('stripe_enabled', true)) {
            $gateways[] = [
                'id' => 'STRIPE',
                'name' => 'Stripe Connect',
                'description' => 'Credit/Debit Card, Apple Pay, Google Pay, SEPA Direct Debit',
                'currencies' => static::getGatewayCurrencies('STRIPE'),
                'icon' => 'CreditCard',
                'badge' => 'Secure Payment Protection',
            ];
        }

        if (static::get('paystack_enabled', true)) {
            $gateways[] = [
                'id' => 'PAYSTACK',
                'name' => 'Paystack',
                'description' => 'International Cards, Mobile Money, Bank Transfer, Apple Pay',
                'currencies' => static::getGatewayCurrencies('PAYSTACK'),
                'icon' => 'Zap',
                'badge' => 'African & Diaspora Direct',
            ];
        }

        if (static::get('flutterwave_enabled', true)) {
            $gateways[] = [
                'id' => 'FLUTTERWAVE',
                'name' => 'Flutterwave',
                'description' => 'Global Cards, Mobile Money, Bank Accounts',
                'currencies' => static::getGatewayCurrencies('FLUTTERWAVE'),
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
                'currencies' => ['EUR', 'NGN'],
                'icon' => 'CreditCard',
                'badge' => 'Default',
            ];
        }

        if ($currencyFilter !== null) {
            $upperCurrency = strtoupper(trim($currencyFilter));
            $filtered = array_values(array_filter(
                $gateways,
                fn (array $gw) => in_array($upperCurrency, $gw['currencies'] ?? [], true)
            ));

            return $filtered;
        }

        return $gateways;
    }
}
