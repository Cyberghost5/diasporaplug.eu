<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\PlatformSetting;
use App\Models\SubscriptionCheckout;
use App\Services\EscrowBookingService;
use App\Services\Payment\PaymentManager;
use App\Services\SubscriptionCheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentWebhookController extends Controller
{
    public function __construct(
        protected EscrowBookingService $escrowService,
        protected PaymentManager $paymentManager,
        protected SubscriptionCheckoutService $checkoutService
    ) {}

    /**
     * Handle signed webhooks from Stripe (Checkout Sessions & Express Connect accounts).
     */
    public function stripe(Request $request): JsonResponse
    {
        $secret = PlatformSetting::get('stripe_webhook_secret') ?: config('services.stripe.webhook_secret');
        $rawBody = $request->getContent();
        $sigHeader = (string) $request->header('Stripe-Signature', '');

        if (empty($secret) || ! $this->verifyStripeSignature($rawBody, $sigHeader, (string) $secret)) {
            return response()->json(['error' => 'Invalid Stripe webhook signature.'], 401);
        }

        $event = json_decode($rawBody, true);
        if (! is_array($event)) {
            return response()->json(['error' => 'Invalid JSON payload.'], 400);
        }

        $type = (string) ($event['type'] ?? '');
        $object = $event['data']['object'] ?? [];

        if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
            $reference = (string) ($object['metadata']['reference'] ?? '');
            $sessionId = (string) ($object['id'] ?? $reference);

            if ($reference !== '') {
                $this->confirmPaymentByReference('STRIPE', $reference, $sessionId);
            }
        } elseif (in_array($type, ['checkout.session.async_payment_failed', 'checkout.session.expired'], true)) {
            $reference = (string) ($object['metadata']['reference'] ?? '');
            if ($reference !== '') {
                $this->markPaymentFailedByReference($reference);
            }
        } elseif ($type === 'account.updated') {
            $accountId = (string) ($object['id'] ?? '');
            if ($accountId !== '') {
                $ready = (bool) (($object['payouts_enabled'] ?? false) || ($object['details_submitted'] ?? false));
                ArtisanProfile::where('stripe_connect_id', $accountId)->update([
                    'stripe_payouts_enabled' => $ready,
                ]);
            }
        }

        return response()->json(['received' => true]);
    }

    /**
     * Handle HMAC-SHA512 signed webhooks from Paystack.
     */
    public function paystack(Request $request): JsonResponse
    {
        $secret = PlatformSetting::get('paystack_secret_key') ?: config('services.paystack.secret_key');
        $rawBody = $request->getContent();
        $signature = (string) $request->header('x-paystack-signature', '');

        if (empty($secret) || $signature === '') {
            return response()->json(['error' => 'Invalid Paystack webhook signature.'], 401);
        }

        $expected = hash_hmac('sha512', $rawBody, (string) $secret);
        if (! hash_equals($expected, $signature)) {
            return response()->json(['error' => 'Invalid Paystack webhook signature.'], 401);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json(['error' => 'Invalid JSON payload.'], 400);
        }

        $event = (string) ($payload['event'] ?? '');
        $data = $payload['data'] ?? [];
        $reference = (string) ($data['reference'] ?? '');

        if ($event === 'charge.success' && $reference !== '') {
            $this->confirmPaymentByReference('PAYSTACK', $reference, $reference);
        } elseif ($event === 'charge.failed' && $reference !== '') {
            $this->markPaymentFailedByReference($reference);
        }

        return response()->json(['received' => true]);
    }

    /**
     * Handle Secret-Hash verified webhooks from Flutterwave.
     */
    public function flutterwave(Request $request): JsonResponse
    {
        $configuredHash = PlatformSetting::get('flutterwave_webhook_hash') ?: config('services.flutterwave.webhook_hash');
        $incomingHash = (string) $request->header('verif-hash', '');

        if (empty($configuredHash) || $incomingHash === '' || ! hash_equals((string) $configuredHash, $incomingHash)) {
            return response()->json(['error' => 'Invalid Flutterwave webhook signature.'], 401);
        }

        $payload = json_decode($request->getContent(), true);
        if (! is_array($payload)) {
            return response()->json(['error' => 'Invalid JSON payload.'], 400);
        }

        $event = (string) ($payload['event'] ?? '');
        $data = $payload['data'] ?? [];
        $status = strtolower((string) ($data['status'] ?? ''));
        $txRef = (string) ($data['tx_ref'] ?? '');
        $txId = (string) ($data['id'] ?? $txRef);

        if ($event === 'charge.completed' && $txRef !== '') {
            if ($status === 'successful') {
                $this->confirmPaymentByReference('FLUTTERWAVE', $txRef, $txId);
            } elseif (in_array($status, ['failed', 'cancelled', 'canceled'], true)) {
                $this->markPaymentFailedByReference($txRef);
            }
        }

        return response()->json(['received' => true]);
    }

    /**
     * Confirm either a pending escrow booking or a pending subscription checkout idempotently.
     */
    protected function confirmPaymentByReference(string $gateway, string $reference, string $verifyIdentifier): void
    {
        $booking = Booking::where('booking_reference', $reference)->first();
        if ($booking && $booking->status === 'PENDING_PAYMENT') {
            try {
                $this->escrowService->verifyBookingPayment($booking, $verifyIdentifier);
            } catch (PaymentGatewayException $e) {
                Log::warning("{$gateway} webhook booking verification failed: " . $e->getMessage(), [
                    'reference' => $reference,
                ]);
            }
            return;
        }

        $checkout = SubscriptionCheckout::where('reference', $reference)->first();
        if ($checkout && $checkout->status !== 'COMPLETED') {
            try {
                $verification = $this->paymentManager->verifySubscriptionCheckout(
                    $checkout->gateway,
                    $verifyIdentifier,
                    (bool) $checkout->is_trial,
                    (float) $checkout->verification_amount,
                    $checkout->reference
                );

                if (! empty($verification['success']) && (! $checkout->is_trial || ! empty($verification['token']))) {
                    $this->checkoutService->finalizeCheckout($checkout, $verification);
                }
            } catch (PaymentGatewayException $e) {
                Log::warning("{$gateway} webhook subscription verification failed: " . $e->getMessage(), [
                    'reference' => $reference,
                ]);
            }
        }
    }

    /**
     * Mark pending booking or subscription checkout as failed on failure/expiration webhook.
     */
    protected function markPaymentFailedByReference(string $reference): void
    {
        $booking = Booking::where('booking_reference', $reference)->first();
        if ($booking && $booking->status === 'PENDING_PAYMENT') {
            $this->escrowService->failBookingPayment($booking);
            return;
        }

        $checkout = SubscriptionCheckout::where('reference', $reference)->first();
        if ($checkout && $checkout->status === 'PENDING') {
            $checkout->update(['status' => 'FAILED']);
        }
    }

    /**
     * Verify Stripe v1 HMAC-SHA256 webhook signature header with 5-minute replay tolerance.
     */
    protected function verifyStripeSignature(string $payload, string $sigHeader, string $secret): bool
    {
        if ($sigHeader === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $sigHeader) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, null);
            if ($k === 't' && is_numeric($v)) {
                $timestamp = (int) $v;
            } elseif ($k === 'v1' && ! empty($v)) {
                $signatures[] = $v;
            }
        }

        if ($timestamp === null || empty($signatures) || abs(time() - $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }
}
