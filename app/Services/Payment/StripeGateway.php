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
        $callbackUrl = $params['callback_url'] ?? route('bookings.callback', ['reference' => $reference]);
        $separator = str_contains($callbackUrl, '?') ? '&' : '?';
        $successUrl = $callbackUrl . $separator . 'session_id={CHECKOUT_SESSION_ID}';

        try {
            $response = Http::withToken($secretKey)
                ->asForm()
                ->post('https://api.stripe.com/v1/checkout/sessions', [
                    'mode' => 'payment',
                    'allowed_payment_method_types[0]' => 'card',
                    'customer_email' => $params['email'] ?? null,
                    'line_items[0][price_data][currency]' => $currency,
                    'line_items[0][price_data][unit_amount]' => (int) round($amount * 100),
                    'line_items[0][price_data][product_data][name]' => 'DiasporaPlug: ' . ($params['title'] ?? 'Service Booking'),
                    'line_items[0][quantity]' => 1,
                    'success_url' => $successUrl,
                    'cancel_url' => $params['cancel_url'] ?? ($callbackUrl . $separator . 'cancelled=1'),
                    'payment_intent_data[description]' => 'DiasporaPlug: ' . ($params['title'] ?? 'Payment'),
                    'payment_intent_data[metadata][reference]' => $reference,
                    'metadata[reference]' => $reference,
                ]);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Stripe: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            $this->failApiError('Stripe', $response->json('error.message') ?? 'Failed to initialize Stripe Checkout session.');
        }

        $data = $response->json();

        return [
            'success' => true,
            'gateway' => 'STRIPE',
            'reference' => $reference,
            'gateway_reference' => $data['id'] ?? $reference,
            'redirect_url' => $data['url'] ?? null,
            'requires_redirect' => ! empty($data['url']),
            'raw' => $data,
        ];
    }

    public function verifyPayment(string $reference): array
    {
        $secretKey = $this->requireSecretKey('stripe_secret_key', config('services.stripe.secret'), 'Stripe');

        $isCheckoutSession = str_starts_with($reference, 'cs_');
        $endpoint = $isCheckoutSession
            ? "https://api.stripe.com/v1/checkout/sessions/{$reference}?expand[]=payment_intent"
            : "https://api.stripe.com/v1/payment_intents/{$reference}";

        try {
            $response = Http::withToken($secretKey)->get($endpoint);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Stripe to verify payment: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            $this->failApiError('Stripe', $response->json('error.message') ?? 'Failed to verify payment.');
        }

        $data = $response->json();

        if ($isCheckoutSession) {
            $pi = $data['payment_intent'] ?? null;
            $piId = is_array($pi) ? ($pi['id'] ?? null) : $pi;

            return [
                'success' => ($data['status'] ?? '') === 'complete' && ($data['payment_status'] ?? '') === 'paid',
                'amount' => ((int) ($data['amount_total'] ?? 0)) / 100,
                'currency' => strtoupper($data['currency'] ?? 'EUR'),
                'gateway_reference' => $piId ?: ($data['id'] ?? $reference),
                'session_id' => $data['id'] ?? $reference,
                'reference' => $data['metadata']['reference'] ?? null,
                'status' => $data['payment_status'] ?? ($data['status'] ?? 'unknown'),
                'raw' => $data,
            ];
        }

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

    /**
     * Create (or reuse) a Stripe Express Connect account and return an Account Link onboarding URL.
     */
    public function createExpressConnectLink(array $params): array
    {
        $secretKey = $this->requireSecretKey('stripe_secret_key', config('services.stripe.secret'), 'Stripe');
        $accountId = $params['account_id'] ?? null;

        if (empty($accountId)) {
            $payload = [
                'type' => 'express',
                'business_type' => 'individual',
                'capabilities[transfers][requested]' => 'true',
                'capabilities[card_payments][requested]' => 'true',
            ];
            if (! empty($params['email'])) {
                $payload['email'] = $params['email'];
            }
            if (! empty($params['country']) && strlen((string) $params['country']) === 2) {
                $payload['country'] = strtoupper((string) $params['country']);
            }
            if (! empty($params['artisan_profile_id'])) {
                $payload['metadata[artisan_profile_id]'] = (string) $params['artisan_profile_id'];
            }

            try {
                $accountRes = Http::withToken($secretKey)
                    ->asForm()
                    ->post('https://api.stripe.com/v1/accounts', $payload);
            } catch (\Throwable $e) {
                throw new PaymentGatewayException('Unable to connect to Stripe Connect: ' . $e->getMessage(), 0, $e);
            }

            if (! $accountRes->successful()) {
                $this->failApiError('Stripe', $accountRes->json('error.message') ?? 'Failed to create Stripe Express account.');
            }

            $accountId = $accountRes->json('id');
        }

        if (empty($accountId)) {
            throw new PaymentGatewayException('Stripe Connect account ID was not returned.');
        }

        try {
            $linkRes = Http::withToken($secretKey)
                ->asForm()
                ->post('https://api.stripe.com/v1/account_links', [
                    'account' => $accountId,
                    'refresh_url' => $params['refresh_url'],
                    'return_url' => $params['return_url'],
                    'type' => 'account_onboarding',
                ]);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to generate Stripe onboarding link: ' . $e->getMessage(), 0, $e);
        }

        if (! $linkRes->successful()) {
            $this->failApiError('Stripe', $linkRes->json('error.message') ?? 'Failed to create Stripe onboarding link.');
        }

        return [
            'account_id' => $accountId,
            'url' => $linkRes->json('url'),
        ];
    }

    /**
     * Retrieve Stripe Connect Express account onboarding & payout status.
     */
    public function retrieveConnectAccount(string $accountId): array
    {
        $secretKey = $this->requireSecretKey('stripe_secret_key', config('services.stripe.secret'), 'Stripe');

        try {
            $response = Http::withToken($secretKey)->get("https://api.stripe.com/v1/accounts/{$accountId}");
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to check Stripe Connect account status: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            $this->failApiError('Stripe', $response->json('error.message') ?? 'Failed to retrieve Stripe Connect account.');
        }

        $data = $response->json() ?? [];

        return [
            'id' => $data['id'] ?? $accountId,
            'payouts_enabled' => (bool) ($data['payouts_enabled'] ?? false),
            'charges_enabled' => (bool) ($data['charges_enabled'] ?? false),
            'details_submitted' => (bool) ($data['details_submitted'] ?? false),
        ];
    }

    public function initializeSubscriptionCheckout(array $params): array
    {
        $secretKey = $this->requireSecretKey('stripe_secret_key', config('services.stripe.secret'), 'Stripe');
        $reference = $params['reference'] ?? 'str_sub_' . Str::random(18);
        $isTrial = (bool) ($params['is_trial'] ?? false);
        $currency = strtolower($params['currency'] ?? 'eur');
        $amount = (float) ($params['amount'] ?? 0);

        $customerId = $params['customer_id'] ?? null;
        if (empty($customerId)) {
            try {
                $custResponse = Http::withToken($secretKey)
                    ->asForm()
                    ->post('https://api.stripe.com/v1/customers', [
                        'email' => $params['email'],
                        'name' => $params['name'] ?? 'DiasporaPlug Vendor',
                        'metadata[user_id]' => (string) ($params['metadata']['user_id'] ?? ''),
                    ]);
            } catch (\Throwable $e) {
                throw new PaymentGatewayException('Unable to connect to Stripe to create customer: ' . $e->getMessage(), 0, $e);
            }

            if (! $custResponse->successful()) {
                $this->failApiError('Stripe', $custResponse->json('error.message') ?? 'Failed to create Stripe customer.');
            }

            $customerId = $custResponse->json('id');
        }

        $callbackUrl = $params['callback_url'];
        $separator = str_contains($callbackUrl, '?') ? '&' : '?';
        $successUrl = $callbackUrl . $separator . 'session_id={CHECKOUT_SESSION_ID}';

        $sessionPayload = [
            'customer' => $customerId,
            'allowed_payment_method_types[0]' => 'card',
            'success_url' => $successUrl,
            'cancel_url' => $params['cancel_url'] ?? route('subscription.show'),
            'metadata[reference]' => $reference,
            'metadata[is_trial]' => $isTrial ? '1' : '0',
        ];

        if ($isTrial) {
            $sessionPayload['mode'] = 'setup';
            $sessionPayload['currency'] = $currency;
        } else {
            $sessionPayload['mode'] = 'payment';
            $sessionPayload['payment_intent_data[setup_future_usage]'] = 'off_session';
            $sessionPayload['line_items[0][price_data][currency]'] = $currency;
            $sessionPayload['line_items[0][price_data][unit_amount]'] = (int) round($amount * 100);
            $sessionPayload['line_items[0][price_data][product_data][name]'] = $params['title'] ?? 'DiasporaPlug Vendor Plan';
            $sessionPayload['line_items[0][quantity]'] = 1;
        }

        try {
            $response = Http::withToken($secretKey)
                ->asForm()
                ->post('https://api.stripe.com/v1/checkout/sessions', $sessionPayload);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to connect to Stripe Checkout: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            $this->failApiError('Stripe', $response->json('error.message') ?? 'Failed to initialize Stripe Checkout session.');
        }

        $data = $response->json();

        return [
            'success' => true,
            'gateway' => 'STRIPE',
            'reference' => $reference,
            'gateway_reference' => $data['id'] ?? $reference,
            'customer_id' => $customerId,
            'redirect_url' => $data['url'] ?? null,
            'requires_redirect' => ! empty($data['url']),
            'raw' => $data,
        ];
    }

    public function verifySubscriptionCheckout(
        string $referenceOrSessionId,
        bool $isTrial,
        float $expectedAmount,
        string $expectedReference,
        string $expectedCurrency = 'EUR'
    ): array {
        $secretKey = $this->requireSecretKey('stripe_secret_key', config('services.stripe.secret'), 'Stripe');

        try {
            $response = Http::withToken($secretKey)->get(
                "https://api.stripe.com/v1/checkout/sessions/{$referenceOrSessionId}?expand[]=setup_intent.payment_method&expand[]=payment_intent.payment_method"
            );
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to verify Stripe Checkout session: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            $this->failApiError('Stripe', $response->json('error.message') ?? 'Failed to verify Stripe Checkout session.');
        }

        $data = $response->json() ?? [];
        $sessionRef = $data['metadata']['reference'] ?? null;
        if (! empty($sessionRef) && $sessionRef !== $expectedReference) {
            return ['success' => false, 'status' => 'reference_mismatch'];
        }

        $customerId = is_array($data['customer'] ?? null) ? ($data['customer']['id'] ?? null) : ($data['customer'] ?? null);
        $customerEmail = $data['customer_details']['email'] ?? ($data['customer_email'] ?? null);

        if ($isTrial) {
            $setupIntent = $data['setup_intent'] ?? [];
            $setupStatus = is_array($setupIntent) ? ($setupIntent['status'] ?? '') : '';
            $pm = is_array($setupIntent) ? ($setupIntent['payment_method'] ?? null) : null;
            $pmId = is_array($pm) ? ($pm['id'] ?? null) : $pm;
            $card = is_array($pm) ? ($pm['card'] ?? []) : [];

            $isComplete = ($data['status'] ?? '') === 'complete'
                && $setupStatus === 'succeeded'
                && ! empty($pmId)
                && ! empty($customerId);

            return [
                'success' => $isComplete,
                'token' => $pmId,
                'customer_id' => $customerId,
                'customer_email' => $customerEmail,
                'card_brand' => isset($card['brand']) ? strtoupper($card['brand']) : null,
                'card_last4' => $card['last4'] ?? null,
                'gateway_reference' => $data['id'] ?? $referenceOrSessionId,
                'amount' => 0.0,
                'currency' => strtoupper($data['currency'] ?? 'EUR'),
                'verification_refunded' => false,
                'status' => $data['status'] ?? 'incomplete',
            ];
        }

        $paymentIntent = $data['payment_intent'] ?? [];
        $pm = is_array($paymentIntent) ? ($paymentIntent['payment_method'] ?? null) : null;
        $pmId = is_array($pm) ? ($pm['id'] ?? null) : $pm;
        $card = is_array($pm) ? ($pm['card'] ?? []) : [];
        $amountTotal = ((int) ($data['amount_total'] ?? 0)) / 100;
        $currencyMatches = strtoupper($data['currency'] ?? $expectedCurrency) === strtoupper($expectedCurrency);

        $isPaid = ($data['status'] ?? '') === 'complete'
            && ($data['payment_status'] ?? '') === 'paid'
            && $currencyMatches
            && ($amountTotal + 0.001 >= $expectedAmount);

        return [
            'success' => $isPaid,
            'token' => $pmId,
            'customer_id' => $customerId,
            'customer_email' => $customerEmail,
            'card_brand' => isset($card['brand']) ? strtoupper($card['brand']) : null,
            'card_last4' => $card['last4'] ?? null,
            'gateway_reference' => is_array($paymentIntent) ? ($paymentIntent['id'] ?? ($data['id'] ?? $referenceOrSessionId)) : ($data['id'] ?? $referenceOrSessionId),
            'amount' => $amountTotal,
            'currency' => strtoupper($data['currency'] ?? 'EUR'),
            'verification_refunded' => false,
            'status' => $data['payment_status'] ?? ($data['status'] ?? 'unpaid'),
        ];
    }

    public function chargeSavedCard(array $params): array
    {
        $secretKey = $this->requireSecretKey('stripe_secret_key', config('services.stripe.secret'), 'Stripe');
        $token = $params['token'] ?? null;
        $customerId = $params['customer_id'] ?? null;

        if (empty($token) || empty($customerId)) {
            throw new PaymentGatewayException('Bound Stripe payment method or customer ID is missing.');
        }

        try {
            $response = Http::withToken($secretKey)
                ->asForm()
                ->post('https://api.stripe.com/v1/payment_intents', [
                    'amount' => (int) round(((float) $params['amount']) * 100),
                    'currency' => strtolower($params['currency'] ?? 'eur'),
                    'customer' => $customerId,
                    'payment_method' => $token,
                    'off_session' => 'true',
                    'confirm' => 'true',
                    'description' => $params['description'] ?? 'DiasporaPlug Subscription Billing',
                    'metadata[reference]' => $params['reference'] ?? ('str_trial_' . Str::random(12)),
                ]);
        } catch (\Throwable $e) {
            throw new PaymentGatewayException('Unable to charge bound Stripe card: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            $this->failApiError('Stripe', $response->json('error.message') ?? 'Off-session card charge failed.');
        }

        $data = $response->json() ?? [];
        $succeeded = ($data['status'] ?? '') === 'succeeded';

        return [
            'success' => $succeeded,
            'gateway_reference' => $data['id'] ?? ($params['reference'] ?? null),
            'status' => $data['status'] ?? 'unknown',
            'amount' => ($data['amount'] ?? 0) / 100,
            'raw' => $data,
        ];
    }
}
