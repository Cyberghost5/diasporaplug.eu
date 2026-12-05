<?php

namespace App\Services\Payment;

use App\Exceptions\PaymentGatewayException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FlutterwaveGateway extends AbstractPaymentGateway
{
    protected string $baseUrl = 'https://api.flutterwave.com/v3';

    public function getId(): string
    {
        return 'FLUTTERWAVE';
    }

    public function getName(): string
    {
        return 'Flutterwave';
    }

    public function initializePayment(array $params): array
    {
        $secretKey = $this->requireSecretKey('flutterwave_secret_key', config('services.flutterwave.secret_key'), 'Flutterwave');

        $txRef = $params['reference'] ?? 'flw_' . Str::random(20);
        $amount = (float) $params['amount'];
        $currency = strtoupper($params['currency'] ?? 'EUR');

        $payload = [
            'tx_ref' => $txRef,
            'amount' => $amount,
            'currency' => $currency,
            'redirect_url' => $params['callback_url'] ?? url('/bookings'),
            'customer' => [
                'email' => $params['email'],
                'name' => $params['name'] ?? 'Diaspora Client',
                'phonenumber' => $params['phone'] ?? null,
            ],
            'customizations' => [
                'title' => 'DiasporaPlug EU Payment Protection',
                'description' => 'Secure Payment Protection (funds held safely until job completion)',
                'logo' => url('/images/logo.png'),
            ],
            'meta' => $params['metadata'] ?? [],
        ];

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->post("{$this->baseUrl}/payments", $payload);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Flutterwave: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful() || $response->json('status') === 'error') {
            $this->failApiError('Flutterwave', $response->json('message') ?? 'Failed to initialize transaction.');
        }

        $resData = $response->json('data') ?? [];

        return [
            'success' => true,
            'gateway' => 'FLUTTERWAVE',
            'reference' => $txRef,
            'gateway_reference' => $txRef,
            'redirect_url' => $resData['link'] ?? null,
            'requires_redirect' => ! empty($resData['link']),
            'raw' => $response->json(),
        ];
    }

    public function verifyPayment(string $reference): array
    {
        $secretKey = $this->requireSecretKey('flutterwave_secret_key', config('services.flutterwave.secret_key'), 'Flutterwave');

        $url = is_numeric($reference)
            ? "{$this->baseUrl}/transactions/{$reference}/verify"
            : "{$this->baseUrl}/transactions/verify_by_reference?tx_ref={$reference}";

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->get($url);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Flutterwave to verify payment: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful() || $response->json('status') === 'error') {
            $this->failApiError('Flutterwave', $response->json('message') ?? 'Failed to verify transaction.');
        }

        $data = $response->json('data') ?? [];
        $isSuccess = ($data['status'] ?? '') === 'successful';

        return [
            'success' => $isSuccess,
            'amount' => (float) ($data['amount'] ?? 0),
            'currency' => strtoupper($data['currency'] ?? 'EUR'),
            'gateway_reference' => (string) ($data['id'] ?? $reference),
            'status' => $data['status'] ?? 'unknown',
            'raw' => $response->json(),
        ];
    }

    public function refundPayment(string $reference, float $amount, string $currency, ?string $reason = null): array
    {
        $secretKey = $this->requireSecretKey('flutterwave_secret_key', config('services.flutterwave.secret_key'), 'Flutterwave');

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->post("{$this->baseUrl}/transactions/{$reference}/refund", [
                    'amount' => $amount,
                    'comments' => $reason ?? 'DiasporaPlug Booking Settlement Refund',
                ]);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Flutterwave for refund: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful() || $response->json('status') === 'error') {
            $this->failApiError('Flutterwave', $response->json('message') ?? 'Refund request failed.');
        }

        $data = $response->json('data') ?? [];

        return [
            'success' => true,
            'refund_id' => (string) ($data['id'] ?? uniqid()),
            'amount' => $amount,
            'raw' => $response->json(),
        ];
    }

    public function payoutArtisan(array $artisanData, float $amount, string $currency): array
    {
        $secretKey = $this->requireSecretKey('flutterwave_secret_key', config('services.flutterwave.secret_key'), 'Flutterwave');
        $bankAccount = $artisanData['bank_account_number'] ?? null;
        $bankCode = $artisanData['bank_code'] ?? null;

        if (empty($bankAccount) || empty($bankCode)) {
            throw new PaymentGatewayException('Artisan bank account details are missing for Flutterwave payout.');
        }

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->post("{$this->baseUrl}/transfers", [
                    'account_bank' => $bankCode,
                    'account_number' => $bankAccount,
                    'amount' => $amount,
                    'narration' => 'DiasporaPlug Artisan Payout Release',
                    'currency' => $currency,
                    'reference' => 'tr_' . Str::random(18),
                    'debit_currency' => $currency,
                ]);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Flutterwave for payout: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful() || $response->json('status') === 'error') {
            $this->failApiError('Flutterwave', $response->json('message') ?? 'Transfer failed.');
        }

        $data = $response->json('data') ?? [];

        return [
            'success' => true,
            'transfer_id' => (string) ($data['id'] ?? ($data['reference'] ?? uniqid())),
            'amount' => $amount,
            'raw' => $response->json(),
        ];
    }
}
