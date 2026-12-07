<?php

namespace App\Services\Payment;

use App\Exceptions\PaymentGatewayException;
use App\Models\PlatformSetting;

class PaymentManager
{
    protected array $gateways = [];

    public function __construct()
    {
        $this->gateways = [
            'STRIPE' => new StripeGateway(),
            'PAYSTACK' => new PaystackGateway(),
            'FLUTTERWAVE' => new FlutterwaveGateway(),
        ];
    }

    /**
     * Get specific gateway instance by identifier.
     */
    public function getGateway(?string $name = null): PaymentGatewayInterface
    {
        if (empty($name)) {
            $name = PlatformSetting::getActiveGateway();
        }

        $upper = strtoupper(trim($name));

        if (! isset($this->gateways[$upper])) {
            throw new PaymentGatewayException("Unsupported payment gateway '{$name}'.");
        }

        $isEnabled = filter_var(
            PlatformSetting::get(strtolower($upper) . '_enabled', true),
            FILTER_VALIDATE_BOOLEAN
        );

        if (! $isEnabled) {
            throw new PaymentGatewayException("{$upper} is currently disabled by the platform administrator.");
        }

        return $this->gateways[$upper];
    }

    /**
     * Get the active primary gateway configured by Admin.
     */
    public function getActiveGateway(): PaymentGatewayInterface
    {
        return $this->getGateway(PlatformSetting::getActiveGateway());
    }

    /**
     * Initialize payment using the requested gateway or admin active default.
     */
    public function initializePayment(array $params, ?string $gatewayName = null): array
    {
        $gateway = $this->getGateway($gatewayName);
        return $gateway->initializePayment($params);
    }

    /**
     * Verify payment status with the designated gateway.
     */
    public function verifyPayment(string $gatewayName, string $reference): array
    {
        $gateway = $this->getGateway($gatewayName);
        return $gateway->verifyPayment($reference);
    }

    /**
     * Process refund through designated gateway.
     */
    public function refundPayment(string $gatewayName, string $reference, float $amount, string $currency, ?string $reason = null): array
    {
        $gateway = $this->getGateway($gatewayName);
        return $gateway->refundPayment($reference, $amount, $currency, $reason);
    }

    /**
     * Process artisan payout through designated gateway.
     */
    public function payoutArtisan(string $gatewayName, array $artisanData, float $amount, string $currency): array
    {
        $gateway = $this->getGateway($gatewayName);
        return $gateway->payoutArtisan($artisanData, $amount, $currency);
    }

    /**
     * Initialize hosted subscription checkout & card binding on the requested gateway.
     */
    public function initializeSubscriptionCheckout(array $params, ?string $gatewayName = null): array
    {
        $gateway = $this->getGateway($gatewayName);
        return $gateway->initializeSubscriptionCheckout($params);
    }

    /**
     * Verify completed subscription checkout & card binding on the designated gateway.
     */
    public function verifySubscriptionCheckout(
        string $gatewayName,
        string $referenceOrSessionId,
        bool $isTrial,
        float $expectedAmount,
        string $expectedReference,
        string $expectedCurrency = 'EUR'
    ): array {
        $gateway = $this->getGateway($gatewayName);
        return $gateway->verifySubscriptionCheckout($referenceOrSessionId, $isTrial, $expectedAmount, $expectedReference, $expectedCurrency);
    }

    /**
     * Execute an off-session charge against a bound card/token on the designated gateway.
     */
    public function chargeSavedCard(string $gatewayName, array $params): array
    {
        $gateway = $this->getGateway($gatewayName);
        return $gateway->chargeSavedCard($params);
    }
}
