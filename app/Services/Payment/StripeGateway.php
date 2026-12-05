<?php

namespace App\Services\Payment;

use App\Exceptions\PaymentGatewayException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class StripeGateway extends AbstractPaymentGateway
{
    public function getId(): string
    {
        return 'STRIPE';
    }

    public function getName(): string
    {
        return 'Stripe Connect';
    }

    public function initializePayment(array $params): array
    {
        $secretKey = $this->requireSecretKey('stripe_secret_key', config('services.stripe.secret'), 'Stripe');

        $reference = $params['reference'] ?? 'str_' . Str::random(20);
        $amount = (float) $params['amount'];
        $currency = strtolower($params['currency'] ?? 'eur');

        try {
            $response = Http::withToken($secretKey)
                ->asForm()
                ->post('https://api.stripe.com/v1/payment_intents', [
                    'amount' => (int) round($amount * 100),
                    'currency' => $currency,
                    'description' => 'DiasporaPlug: ' . ($params['title'] ?? 'Payment'),
                    'metadata' => array_merge($params['metadata'] ?? [], ['reference' => $reference]),
                ]);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Stripe: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            $this->failApiError('Stripe', $response->json('error.message') ?? 'Failed to initialize payment intent.');
        }

        $data = $response->json();

        return [
            'success' => true,
            'gateway' => 'STRIPE',
            'reference' => $reference,
            'gateway_reference' => $data['id'] ?? $reference,
            'client_secret' => $data['client_secret'] ?? null,
            'redirect_url' => null,
            'requires_redirect' => false,
            'raw' => $data,
        ];
    }

    public function verifyPayment(string $reference): array
    {
        $secretKey = $this->requireSecretKey('stripe_secret_key', config('services.stripe.secret'), 'Stripe');

        try {
            $response = Http::withToken($secretKey)->get("https://api.stripe.com/v1/payment_intents/{$reference}");
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Stripe to verify payment: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            $this->failApiError('Stripe', $response->json('error.message') ?? 'Failed to verify payment.');
        }

        $data = $response->json();

        return [
            'success' => in_array($data['status'] ?? '', ['succeeded', 'requires_capture'], true),
            'amount' => ($data['amount'] ?? 0) / 100,
            'currency' => strtoupper($data['currency'] ?? 'EUR'),
            'gateway_reference' => $data['id'] ?? $reference,
            'status' => $data['status'] ?? 'unknown',
            'raw' => $data,
        ];
    }

    public function refundPayment(string $reference, float $amount, string $currency, ?string $reason = null): array
    {
        $secretKey = $this->requireSecretKey('stripe_secret_key', config('services.stripe.secret'), 'Stripe');

        try {
            $response = Http::withToken($secretKey)
                ->asForm()
                ->post('https://api.stripe.com/v1/refunds', [
                    'payment_intent' => $reference,
                    'amount' => (int) round($amount * 100),
                ]);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Stripe for refund: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            $this->failApiError('Stripe', $response->json('error.message') ?? 'Refund request failed.');
        }

        $data = $response->json();

        return [
            'success' => true,
            'refund_id' => $data['id'] ?? ('re_' . Str::random(16)),
            'amount' => ($data['amount'] ?? 0) / 100,
            'raw' => $data,
        ];
    }

    public function payoutArtisan(array $artisanData, float $amount, string $currency): array
    {
        $secretKey = $this->requireSecretKey('stripe_secret_key', config('services.stripe.secret'), 'Stripe');
        $connectId = $artisanData['stripe_connect_id'] ?? null;

        if (empty($connectId)) {
            throw new PaymentGatewayException('Artisan Stripe Connect account is not linked. Payout cannot be processed.');
        }

        try {
            $response = Http::withToken($secretKey)
                ->asForm()
                ->post('https://api.stripe.com/v1/transfers', [
                    'amount' => (int) round($amount * 100),
                    'currency' => strtolower($currency),
                    'destination' => $connectId,
                    'description' => 'DiasporaPlug Protected Payout',
                ]);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Stripe for payout: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            $this->failApiError('Stripe', $response->json('error.message') ?? 'Payout transfer failed.');
        }

        $data = $response->json();

        return [
            'success' => true,
            'transfer_id' => $data['id'] ?? ('tr_' . Str::random(16)),
            'amount' => ($data['amount'] ?? 0) / 100,
            'raw' => $data,
        ];
    }
}
