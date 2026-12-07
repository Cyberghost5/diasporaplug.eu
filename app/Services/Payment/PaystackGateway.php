<?php

namespace App\Services\Payment;

use App\Exceptions\PaymentGatewayException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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
                    'currency' => strtoupper($currency),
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

    /**
     * List supported payout banks from Paystack for the given currency.
     */
    public function listBanks(string $currency = 'NGN'): array
    {
        $secretKey = $this->requireSecretKey('paystack_secret_key', config('services.paystack.secret_key'), 'Paystack');

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->get("{$this->baseUrl}/bank", [
                    'currency' => strtoupper($currency),
                    'perPage' => 100,
                ]);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to load Paystack banks: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful() || $response->json('status') === false) {
            $this->failApiError('Paystack', $response->json('message') ?? 'Failed to fetch banks from Paystack.');
        }

        return collect($response->json('data') ?? [])
            ->map(fn ($b) => [
                'name' => (string) ($b['name'] ?? ''),
                'code' => (string) ($b['code'] ?? ''),
            ])
            ->filter(fn ($b) => $b['name'] !== '' && $b['code'] !== '')
            ->values()
            ->all();
    }

    /**
     * Register a Paystack Transfer Recipient and return its recipient_code.
     */
    public function createTransferRecipient(array $params): array
    {
        $secretKey = $this->requireSecretKey('paystack_secret_key', config('services.paystack.secret_key'), 'Paystack');
        $currency = strtoupper((string) ($params['currency'] ?? 'NGN'));
        $type = $params['type'] ?? match ($currency) {
            'GHS' => 'ghipss',
            'KES' => 'mobile_money',
            'ZAR' => 'basa',
            default => 'nuban',
        };

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->post("{$this->baseUrl}/transferrecipient", [
                    'type' => $type,
                    'name' => $params['name'],
                    'account_number' => $params['account_number'],
                    'bank_code' => $params['bank_code'],
                    'currency' => $currency,
                ]);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Paystack Transfer Recipient API: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful() || $response->json('status') === false) {
            $this->failApiError('Paystack', $response->json('message') ?? 'Failed to register Paystack transfer recipient.');
        }

        $data = $response->json('data') ?? [];

        return [
            'recipient_code' => (string) ($data['recipient_code'] ?? ''),
            'account_name' => (string) ($data['details']['account_name'] ?? $params['name']),
            'bank_name' => (string) ($data['details']['bank_name'] ?? ($params['bank_name'] ?? '')),
        ];
    }

    public function initializeSubscriptionCheckout(array $params): array
    {
        $secretKey = $this->requireSecretKey('paystack_secret_key', config('services.paystack.secret_key'), 'Paystack');
        $isTrial = (bool) ($params['is_trial'] ?? false);
        $reference = $params['reference'] ?? 'pst_sub_' . Str::random(18);
        $chargeAmount = $isTrial ? (float) ($params['verification_amount'] ?? 1.00) : (float) $params['amount'];
        $currency = strtoupper($params['currency'] ?? 'EUR');

        $payload = [
            'email' => $params['email'],
            'amount' => (int) round($chargeAmount * 100),
            'currency' => $currency,
            'reference' => $reference,
            'callback_url' => $params['callback_url'],
            'channels' => ['card'],
            'metadata' => array_merge($params['metadata'] ?? [], [
                'is_trial_card_bind' => $isTrial,
            ]),
        ];

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->post("{$this->baseUrl}/transaction/initialize", $payload);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Paystack Checkout: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful() || $response->json('status') === false) {
            $this->failApiError('Paystack', $response->json('message') ?? 'Failed to initialize Paystack transaction.');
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

    public function verifySubscriptionCheckout(
        string $referenceOrSessionId,
        bool $isTrial,
        float $expectedAmount,
        string $expectedReference,
        string $expectedCurrency = 'EUR'
    ): array {
        $verified = $this->verifyPayment($referenceOrSessionId);
        $rawData = $verified['raw']['data'] ?? [];
        $auth = $rawData['authorization'] ?? [];
        $customer = $rawData['customer'] ?? [];

        $token = $auth['authorization_code'] ?? null;
        $isReusable = (bool) ($auth['reusable'] ?? true);
        $matchesRef = ($verified['gateway_reference'] ?? $expectedReference) === $expectedReference;
        $amountOk = ($verified['amount'] + 0.001) >= $expectedAmount;
        $currencyOk = strtoupper($verified['currency'] ?? 'EUR') === strtoupper($expectedCurrency);

        $isSuccess = $verified['success']
            && $matchesRef
            && $amountOk
            && $currencyOk
            && (! $isTrial || (! empty($token) && $isReusable));

        $verificationRefunded = false;
        if ($isSuccess && $isTrial) {
            try {
                $this->refundPayment(
                    (string) $verified['gateway_reference'],
                    (float) $verified['amount'],
                    (string) $verified['currency'],
                    'DiasporaPlug trial card verification hold release'
                );
                $verificationRefunded = true;
            } catch (\Throwable $e) {
                Log::warning('Paystack trial card verification hold refund failed: ' . $e->getMessage(), [
                    'reference' => $verified['gateway_reference'],
                ]);
            }
        }

        return [
            'success' => $isSuccess,
            'token' => $token,
            'customer_id' => $customer['customer_code'] ?? null,
            'customer_email' => $customer['email'] ?? null,
            'card_brand' => isset($auth['brand']) ? strtoupper($auth['brand']) : (isset($auth['card_type']) ? strtoupper(trim($auth['card_type'])) : null),
            'card_last4' => $auth['last4'] ?? null,
            'gateway_reference' => (string) $verified['gateway_reference'],
            'amount' => (float) $verified['amount'],
            'currency' => strtoupper($verified['currency'] ?? 'EUR'),
            'verification_refunded' => $verificationRefunded,
            'status' => $verified['status'] ?? 'unknown',
        ];
    }

    public function chargeSavedCard(array $params): array
    {
        $secretKey = $this->requireSecretKey('paystack_secret_key', config('services.paystack.secret_key'), 'Paystack');
        $token = $params['token'] ?? null;
        $email = $params['email'] ?? null;

        if (empty($token) || empty($email)) {
            throw new PaymentGatewayException('Bound Paystack card authorization or email is missing.');
        }

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->post("{$this->baseUrl}/transaction/charge_authorization", [
                    'authorization_code' => $token,
                    'email' => $email,
                    'amount' => (int) round(((float) $params['amount']) * 100),
                    'currency' => strtoupper($params['currency'] ?? 'EUR'),
                    'reference' => $params['reference'] ?? ('pst_trial_' . Str::random(14)),
                ]);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to charge bound Paystack card: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful() || $response->json('status') === false) {
            $this->failApiError('Paystack', $response->json('message') ?? 'Paystack authorization charge failed.');
        }

        $data = $response->json('data') ?? [];

        return [
            'success' => ($data['status'] ?? '') === 'success',
            'gateway_reference' => $data['reference'] ?? ($params['reference'] ?? null),
            'status' => $data['status'] ?? 'unknown',
            'amount' => ($data['amount'] ?? 0) / 100,
            'raw' => $response->json(),
        ];
    }
}
