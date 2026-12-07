<?php

namespace App\Services\Payment;

use App\Exceptions\PaymentGatewayException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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

        $targetCurrency = strtoupper($artisanData['payout_currency'] ?? $currency ?: 'EUR');
        $payload = [
            'account_bank' => $bankCode,
            'account_number' => $bankAccount,
            'amount' => $amount,
            'narration' => 'DiasporaPlug Artisan Payout Release',
            'currency' => $targetCurrency,
            'reference' => 'tr_' . Str::random(18),
            'debit_currency' => strtoupper($currency ?: 'EUR'),
        ];

        if ($targetCurrency === 'EUR') {
            $beneficiaryName = trim((string) ($artisanData['beneficiary_name'] ?? ''));
            if ($beneficiaryName !== '') {
                $payload['beneficiary_name'] = $beneficiaryName;
            }
            $country = strtoupper((string) ($artisanData['bank_country'] ?? substr((string) $bankAccount, 0, 2) ?: 'FR'));
            $payload['meta'] = [[
                'AccountNumber' => $bankAccount,
                'RoutingNumber' => $bankCode,
                'SwiftCode' => $bankCode,
                'BankName' => trim((string) ($artisanData['bank_name'] ?? 'European SEPA Bank')),
                'BeneficiaryName' => $beneficiaryName ?: 'DiasporaPlug Vendor',
                'BeneficiaryCountry' => $country,
            ]];
        }

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->post("{$this->baseUrl}/transfers", $payload);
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

    /**
     * List supported payout banks from Flutterwave for the given 2-letter country code.
     */
    public function listBanks(string $countryCode = 'NG'): array
    {
        $country = strtoupper(substr(trim($countryCode), 0, 2) ?: 'NG');
        if ($country === 'EU') {
            return [];
        }

        $secretKey = $this->requireSecretKey('flutterwave_secret_key', config('services.flutterwave.secret_key'), 'Flutterwave');

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->get("{$this->baseUrl}/banks/{$country}");
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to load Flutterwave banks: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful() || $response->json('status') === 'error') {
            $this->failApiError('Flutterwave', $response->json('message') ?? 'Failed to fetch banks from Flutterwave.');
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

    public function initializeSubscriptionCheckout(array $params): array
    {
        $isTrial = (bool) ($params['is_trial'] ?? false);
        $checkoutParams = $params;
        if ($isTrial) {
            $checkoutParams['amount'] = (float) ($params['verification_amount'] ?? 1.00);
        }

        $secretKey = $this->requireSecretKey('flutterwave_secret_key', config('services.flutterwave.secret_key'), 'Flutterwave');

        $txRef = $checkoutParams['reference'] ?? 'flw_sub_' . Str::random(18);
        $amount = (float) $checkoutParams['amount'];
        $currency = strtoupper($checkoutParams['currency'] ?? 'EUR');

        $payload = [
            'tx_ref' => $txRef,
            'amount' => $amount,
            'currency' => $currency,
            'redirect_url' => $checkoutParams['callback_url'],
            'payment_options' => 'card',
            'customer' => [
                'email' => $checkoutParams['email'],
                'name' => $checkoutParams['name'] ?? 'DiasporaPlug Vendor',
                'phonenumber' => $checkoutParams['phone'] ?? null,
            ],
            'customizations' => [
                'title' => $checkoutParams['title'] ?? 'DiasporaPlug Vendor Membership',
                'description' => $isTrial
                    ? 'Temporary €1.00 card verification hold (automatically refunded) to activate your 3-day trial.'
                    : 'DiasporaPlug Vendor Membership Subscription',
                'logo' => url('/images/logo.png'),
            ],
            'meta' => array_merge($checkoutParams['metadata'] ?? [], [
                'is_trial_card_bind' => $isTrial,
            ]),
        ];

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->post("{$this->baseUrl}/payments", $payload);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Flutterwave Checkout: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful() || $response->json('status') === 'error') {
            $this->failApiError('Flutterwave', $response->json('message') ?? 'Failed to initialize Flutterwave transaction.');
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

    public function verifySubscriptionCheckout(
        string $referenceOrSessionId,
        bool $isTrial,
        float $expectedAmount,
        string $expectedReference,
        string $expectedCurrency = 'EUR'
    ): array {
        $verified = $this->verifyPayment($referenceOrSessionId);
        $rawData = $verified['raw']['data'] ?? [];
        $card = $rawData['card'] ?? [];
        $customer = $rawData['customer'] ?? [];

        $token = $card['token'] ?? null;
        $matchesRef = empty($rawData['tx_ref']) || $rawData['tx_ref'] === $expectedReference;
        $amountOk = ($verified['amount'] + 0.001) >= $expectedAmount;
        $currencyOk = strtoupper($verified['currency'] ?? 'EUR') === strtoupper($expectedCurrency);

        $isSuccess = $verified['success']
            && $matchesRef
            && $amountOk
            && $currencyOk
            && (! $isTrial || ! empty($token));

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
                Log::warning('Flutterwave trial card verification hold refund failed: ' . $e->getMessage(), [
                    'reference' => $verified['gateway_reference'],
                ]);
            }
        }

        return [
            'success' => $isSuccess,
            'token' => $token,
            'customer_id' => isset($customer['id']) ? (string) $customer['id'] : null,
            'customer_email' => $customer['email'] ?? null,
            'card_brand' => isset($card['type']) ? strtoupper($card['type']) : null,
            'card_last4' => $card['last_4digits'] ?? null,
            'gateway_reference' => (string) $verified['gateway_reference'],
            'amount' => (float) $verified['amount'],
            'currency' => strtoupper($verified['currency'] ?? 'EUR'),
            'verification_refunded' => $verificationRefunded,
            'status' => $verified['status'] ?? 'unknown',
        ];
    }

    public function chargeSavedCard(array $params): array
    {
        $secretKey = $this->requireSecretKey('flutterwave_secret_key', config('services.flutterwave.secret_key'), 'Flutterwave');
        $token = $params['token'] ?? null;
        $email = $params['email'] ?? null;

        if (empty($token) || empty($email)) {
            throw new PaymentGatewayException('Bound Flutterwave card token or customer email is missing.');
        }

        try {
            $response = Http::withToken($secretKey)
                ->acceptJson()
                ->post("{$this->baseUrl}/tokenized-charges", [
                    'token' => $token,
                    'currency' => strtoupper($params['currency'] ?? 'EUR'),
                    'amount' => (float) $params['amount'],
                    'email' => $email,
                    'tx_ref' => $params['reference'] ?? ('flw_trial_' . Str::random(14)),
                    'narration' => $params['description'] ?? 'DiasporaPlug Subscription Billing',
                ]);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to charge bound Flutterwave card: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful() || $response->json('status') === 'error') {
            $this->failApiError('Flutterwave', $response->json('message') ?? 'Flutterwave tokenized charge failed.');
        }

        $data = $response->json('data') ?? [];

        return [
            'success' => ($data['status'] ?? '') === 'successful',
            'gateway_reference' => (string) ($data['id'] ?? ($params['reference'] ?? '')),
            'status' => $data['status'] ?? 'unknown',
            'amount' => (float) ($data['amount'] ?? 0),
            'raw' => $response->json(),
        ];
    }
}
