<?php

namespace App\Services\Payment;

use App\Models\PlatformSetting;
use InvalidArgumentException;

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
            $upper = 'STRIPE';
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
}
