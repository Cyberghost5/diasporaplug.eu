<?php

namespace App\Services\Payment;

interface PaymentGatewayInterface
{
    /**
     * Get Gateway Identifier (STRIPE, PAYSTACK, FLUTTERWAVE).
     */
    public function getId(): string;

    /**
     * Get Human-Readable Gateway Name.
     */
    public function getName(): string;

    /**
     * Initialize an Escrow or Subscription payment transaction.
     *
     * @param array $params [
     *   'amount' => float,
     *   'currency' => string,
     *   'email' => string,
     *   'name' => string,
     *   'reference' => string,
     *   'callback_url' => string,
     *   'metadata' => array,
     * ]
     * @return array [
     *   'success' => bool,
     *   'gateway' => string,
     *   'reference' => string,
     *   'redirect_url' => ?string,
     *   'requires_redirect' => bool,
     *   'raw' => array,
     * ]
     */
    public function initializePayment(array $params): array;

    /**
     * Verify payment status using the gateway reference or transaction ID.
     */
    public function verifyPayment(string $reference): array;

    /**
     * Process a full or partial refund to the customer.
     */
    public function refundPayment(string $reference, float $amount, string $currency, ?string $reason = null): array;

    /**
     * Release funds / payout to an artisan.
     */
    public function payoutArtisan(array $artisanData, float $amount, string $currency): array;

    /**
     * Initialize a hosted subscription checkout session that captures/binds a reusable card.
     */
    public function initializeSubscriptionCheckout(array $params): array;

    /**
     * Verify a completed subscription checkout and return reusable card-binding details.
     */
    public function verifySubscriptionCheckout(
        string $referenceOrSessionId,
        bool $isTrial,
        float $expectedAmount,
        string $expectedReference,
        string $expectedCurrency = 'EUR'
    ): array;

    /**
     * Charge a previously bound card/authorization off-session (e.g. after trial expiration).
     */
    public function chargeSavedCard(array $params): array;
}
