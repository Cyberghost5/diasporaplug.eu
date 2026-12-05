<?php

namespace App\Services\Payment;

use App\Exceptions\PaymentGatewayException;
use App\Models\PlatformSetting;
use Illuminate\Support\Str;

abstract class AbstractPaymentGateway implements PaymentGatewayInterface
{
    /**
     * Retrieve a configured API secret key or fail with a clear PaymentGatewayException.
     */
    protected function requireSecretKey(string $settingKey, ?string $configValue, string $gatewayLabel): string
    {
        $secretKey = trim((string) (PlatformSetting::get($settingKey) ?: $configValue));

        if (! $this->isValidCredential($secretKey)) {
            throw new PaymentGatewayException(
                "{$gatewayLabel} API keys are not configured. Please add valid {$gatewayLabel} API keys in Admin Payment Gateway Settings before processing payments."
            );
        }

        return $secretKey;
    }

    protected function isValidCredential(?string $value): bool
    {
        if (empty($value)) {
            return false;
        }

        $lower = strtolower(trim($value));

        foreach (['placeholder', 'mock', 'changeme', 'demo', 'your_'] as $blockedToken) {
            if (Str::contains($lower, $blockedToken)) {
                return false;
            }
        }

        return true;
    }

    protected function failApiError(string $gatewayLabel, string $message): never
    {
        throw new PaymentGatewayException("{$gatewayLabel} payment error: {$message}");
    }
}
