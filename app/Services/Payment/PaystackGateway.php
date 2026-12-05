<?php

namespace App\Services\Payment;

use App\Exceptions\PaymentGatewayException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaystackGateway extends AbstractPaymentGateway
{
    protected string $baseUrl = 'https://api.paystack.co';

    public function getId(): string
    {
        return 'PAYSTACK';
    }

    public function getName(): string
    {
        return 'Paystack';
    }

    public function initializePayment(array $params): array
    {
        $secretKey = $this->requireSecretKey('paystack_secret_key', config('services.paystack.secret_key'), 'Paystack');

        $reference = $params['reference'] ?? 'pst_' . Str::random(20);
        $amount = (float) $params['amount'];
        $currency = strtoupper($params['currency'] ?? 'EUR');

        $payload = [
            'email' => $params['email'],
            'amount' => (int) round($amount * 100),
            'currency' => $currency,
            'reference' => $reference,
            'callback_url' => $params['callback_url'] ?? url('/bookings'),
            'metadata' => array_merge($params['metadata'] ?? [], [
                'custom_fields' => [
                    [
                        'display_name' => 'Platform',
                        'variable_name' => 'platform',
                        'value' => 'DiasporaPlug EU',
                    ],
                ],
            ]),
        ];

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->post("{$this->baseUrl}/transaction/initialize", $payload);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Paystack: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful() || $response->json('status') === false) {
            $this->failApiError('Paystack', $response->json('message') ?? 'Failed to initialize transaction.');
        }

        $resData = $response->json('data') ?? [];

        return [
            'success' => true,
            'gateway' => 'PAYSTACK',
            'reference' => $reference,
            'gateway_reference' => $resData['reference'] ?? $reference,
            'access_code' => $resData['access_code'] ?? null,
            'redirect_url' => $resData['authorization_url'] ?? null,
            'requires_redirect' => ! empty($resData['authorization_url']),
            'raw' => $response->json(),
        ];
    }

    public function verifyPayment(string $reference): array
    {
        $secretKey = $this->requireSecretKey('paystack_secret_key', config('services.paystack.secret_key'), 'Paystack');

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->get("{$this->baseUrl}/transaction/verify/{$reference}");
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Paystack to verify payment: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful() || $response->json('status') === false) {
            $this->failApiError('Paystack', $response->json('message') ?? 'Failed to verify payment.');
        }

        $data = $response->json('data') ?? [];
        $isSuccess = ($data['status'] ?? '') === 'success';

        return [
            'success' => $isSuccess,
            'amount' => ($data['amount'] ?? 0) / 100,
            'currency' => strtoupper($data['currency'] ?? 'EUR'),
            'gateway_reference' => $data['reference'] ?? $reference,
            'status' => $data['status'] ?? 'unknown',
            'raw' => $response->json(),
        ];
    }

    public function refundPayment(string $reference, float $amount, string $currency, ?string $reason = null): array
    {
        $secretKey = $this->requireSecretKey('paystack_secret_key', config('services.paystack.secret_key'), 'Paystack');

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->post("{$this->baseUrl}/refund", [
                    'transaction' => $reference,
                    'amount' => (int) round($amount * 100),
                    'merchant_note' => $reason ?? 'DiasporaPlug Booking Protection Refund',
                ]);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Paystack for refund: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful() || $response->json('status') === false) {
            $this->failApiError('Paystack', $response->json('message') ?? 'Refund request failed.');
        }

        $data = $response->json('data') ?? [];

        return [
            'success' => true,
            'refund_id' => $data['id'] ?? ('pst_ref_' . uniqid()),
            'amount' => ($data['amount'] ?? 0) / 100,
            'raw' => $response->json(),
        ];
    }

    public function payoutArtisan(array $artisanData, float $amount, string $currency): array
    {
        $secretKey = $this->requireSecretKey('paystack_secret_key', config('services.paystack.secret_key'), 'Paystack');
        $recipientCode = $artisanData['paystack_recipient_code'] ?? null;

        if (empty($recipientCode)) {
            throw new PaymentGatewayException('Artisan Paystack recipient code is not configured. Payout cannot be processed.');
        }

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->post("{$this->baseUrl}/transfer", [
                    'source' => 'balance',
                    'reason' => 'DiasporaPlug Artisan Payout Release',
                    'amount' => (int) round($amount * 100),
                    'recipient' => $recipientCode,
                ]);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Paystack for payout: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful() || $response->json('status') === false) {
            $this->failApiError('Paystack', $response->json('message') ?? 'Transfer failed.');
        }

        $data = $response->json('data') ?? [];

        return [
            'success' => true,
            'transfer_id' => $data['transfer_code'] ?? ($data['id'] ?? ('pst_tr_' . uniqid())),
            'amount' => ($data['amount'] ?? 0) / 100,
            'raw' => $response->json(),
        ];
    }
}
