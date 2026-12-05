<?php

namespace App\Services;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Dispute;
use App\Models\PlatformSetting;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Payment\PaymentManager;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EscrowBookingService
{
    public function __construct(protected ?PaymentManager $paymentManager = null)
    {
        $this->paymentManager = $paymentManager ?: new PaymentManager();
    }

    /**
     * Calculate pricing breakdown based on client subscription status.
     */
    public function calculatePricing(User $client, Service $service): array
    {
        $hasActiveSubscription = $client->subscriptions()
            ->where('status', 'ACTIVE')
            ->where('tier', '!=', Subscription::TIER_FREE_ACCESS)
            ->exists();

        $artisan = $service->artisanProfile;
        $clientFeePercent = PlatformSetting::getClientBookingFeePercent();
        $basePrice = (float) $service->price_amount;

        if ($hasActiveSubscription) {
            // Subscribers get ~15% discount on services and 0% platform fee
            $subtotal = round($basePrice * 0.85, 2);
            $platformFee = 0.0;
            $isSubscriber = true;
            $effectiveFeePercent = 0;
        } else {
            // Free Access clients pay standard price + admin-configured platform escrow fee
            $subtotal = round($basePrice, 2);
            $platformFee = round($subtotal * ($clientFeePercent / 100), 2);
            $isSubscriber = false;
            $effectiveFeePercent = $clientFeePercent;
        }

        $total = round($subtotal + $platformFee, 2);

        return [
            'is_subscriber' => $isSubscriber,
            'currency' => 'EUR',
            'subtotal' => $subtotal,
            'platform_fee' => $platformFee,
            'platform_fee_percent' => $effectiveFeePercent,
            'total' => $total,
            'savings' => $isSubscriber ? round($basePrice - $subtotal + round($basePrice * ($clientFeePercent / 100), 2), 2) : 0,
        ];
    }

    /**
     * Create a new escrow-protected booking across Stripe, Paystack, or Flutterwave.
     */
    public function createBooking(User $client, array $data): Booking
    {
        return DB::transaction(function () use ($client, $data) {
            $service = Service::with('artisanProfile')->findOrFail($data['service_id']);
            $artisan = $service->artisanProfile;

            $pricing = $this->calculatePricing($client, $service);

            $scheduledStart = Carbon::parse($data['scheduled_start_at']);
            $slotError = $artisan->validateBookingSlot($scheduledStart);
            if ($slotError !== null) {
                throw ValidationException::withMessages([
                    'scheduled_start_at' => $slotError,
                ]);
            }

            $scheduledEnd = !empty($data['scheduled_end_at']) 
                ? Carbon::parse($data['scheduled_end_at']) 
                : $scheduledStart->copy()->addMinutes($service->duration_minutes ?? 60);

            $chosenGateway = strtoupper($data['gateway'] ?? PlatformSetting::getActiveGateway());
            if (!in_array($chosenGateway, ['STRIPE', 'PAYSTACK', 'FLUTTERWAVE'])) {
                $chosenGateway = PlatformSetting::getActiveGateway();
            }

            $reference = 'DP-' . strtoupper(Str::random(6));
            $callbackUrl = route('bookings.callback', ['reference' => $reference]);
            $cancelUrl = route('bookings.callback', ['reference' => $reference, 'cancelled' => 1]);

            // Initialize hosted payment through unified gateway manager
            $paymentResult = $this->paymentManager->initializePayment([
                'amount' => $pricing['total'],
                'currency' => $pricing['currency'],
                'email' => $client->email,
                'name' => $client->name,
                'phone' => $client->phone,
                'reference' => $reference,
                'title' => $service->title,
                'callback_url' => $callbackUrl,
                'cancel_url' => $cancelUrl,
                'metadata' => [
                    'client_id' => $client->id,
                    'artisan_profile_id' => $artisan->id,
                    'service_id' => $service->id,
                ],
            ], $chosenGateway);

            $booking = Booking::create([
                'booking_reference' => $reference,
                'client_id' => $client->id,
                'artisan_profile_id' => $artisan->id,
                'service_id' => $service->id,
                'scheduled_start_at' => $scheduledStart,
                'scheduled_end_at' => $scheduledEnd,
                'service_address' => $data['service_address'] ?? $artisan->city,
                'client_notes' => $data['client_notes'] ?? null,
                'currency' => $pricing['currency'],
                'subtotal_amount' => $pricing['subtotal'],
                'platform_fee_amount' => $pricing['platform_fee'],
                'total_amount' => $pricing['total'],
                'status' => 'PENDING_PAYMENT',
            ]);

            // Record PENDING Escrow Hold Transaction until gateway callback verifies payment
            Transaction::create([
                'booking_id' => $booking->id,
                'artisan_profile_id' => $artisan->id,
                'type' => 'ESCROW_HOLD',
                'amount' => $pricing['total'],
                'currency' => $pricing['currency'],
                'gateway' => $chosenGateway,
                'gateway_reference' => $paymentResult['gateway_reference'] ?? $reference,
                'stripe_payment_intent_id' => $chosenGateway === 'STRIPE' ? ($paymentResult['gateway_reference'] ?? null) : null,
                'status' => 'PENDING',
            ]);

            // Attach transient gateway properties
            $booking->redirect_url = $paymentResult['redirect_url'] ?? null;
            $booking->requires_redirect = (bool) ($paymentResult['requires_redirect'] ?? false);
            $booking->payment_gateway = $chosenGateway;

            return $booking;
        });
    }

    /**
     * Verify a hosted booking payment on callback and activate escrow hold.
     */
    public function verifyBookingPayment(Booking $booking, string $verifyIdentifier): bool
    {
        return DB::transaction(function () use ($booking, $verifyIdentifier) {
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'PENDING_PAYMENT') {
                return in_array($locked->status, ['PENDING_ACCEPTANCE', 'CONFIRMED', 'IN_PROGRESS', 'COMPLETED'], true);
            }

            $tx = Transaction::where('booking_id', $locked->id)
                ->where('type', 'ESCROW_HOLD')
                ->latest()
                ->first();

            $gateway = $tx?->gateway ?: PlatformSetting::getActiveGateway();
            $verified = $this->paymentManager->verifyPayment($gateway, $verifyIdentifier);

            $raw = $verified['raw']['data'] ?? ($verified['raw'] ?? []);
            $refMatch = empty($verified['reference']) || $verified['reference'] === $locked->booking_reference;
            if ($gateway === 'FLUTTERWAVE' && ! empty($raw['tx_ref'])) {
                $refMatch = $raw['tx_ref'] === $locked->booking_reference;
            }
            if ($gateway === 'PAYSTACK' && ! empty($verified['gateway_reference'])) {
                $refMatch = $verified['gateway_reference'] === $locked->booking_reference;
            }

            $isPaid = ! empty($verified['success'])
                && $refMatch
                && strtoupper($verified['currency'] ?? 'EUR') === strtoupper($locked->currency)
                && (((float) ($verified['amount'] ?? 0) + 0.001) >= (float) $locked->total_amount);

            if (! $isPaid) {
                if ($tx) {
                    $tx->update(['status' => 'FAILED']);
                }
                $locked->update(['status' => 'PAYMENT_FAILED']);
                return false;
            }

            $gatewayRef = (string) ($verified['gateway_reference'] ?? ($tx?->gateway_reference ?? $locked->booking_reference));

            if ($tx) {
                $tx->update([
                    'status' => 'SUCCEEDED',
                    'gateway_reference' => $gatewayRef,
                    'stripe_payment_intent_id' => $gateway === 'STRIPE' ? $gatewayRef : $tx->stripe_payment_intent_id,
                ]);
            }

            $locked->update(['status' => 'PENDING_ACCEPTANCE']);

            return true;
        });
    }

    /**
     * Mark an unconfirmed booking payment as failed/canceled.
     */
    public function failBookingPayment(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== 'PENDING_PAYMENT') {
                return;
            }

            Transaction::where('booking_id', $locked->id)
                ->where('type', 'ESCROW_HOLD')
                ->where('status', 'PENDING')
                ->update(['status' => 'FAILED']);

            $locked->update(['status' => 'PAYMENT_FAILED']);
        });
    }

    /**
     * Artisan responds to incoming booking (ACCEPT, DECLINE, RESCHEDULE).
     */
    public function artisanRespond(Booking $booking, string $action, ?string $proposedStartAt = null): Booking
    {
        return DB::transaction(function () use ($booking, $action, $proposedStartAt) {
            if ($action === 'ACCEPT') {
                $booking->update(['status' => 'CONFIRMED']);
            } elseif ($action === 'DECLINE') {
                $booking->update(['status' => 'CANCELED']);

                $origTx = Transaction::where('booking_id', $booking->id)
                    ->where('type', 'ESCROW_HOLD')
                    ->latest()
                    ->first();

                $gateway = $origTx?->gateway ?: PlatformSetting::getActiveGateway();

                // Process refund via respective gateway
                $this->paymentManager->refundPayment(
                    $gateway,
                    $origTx?->gateway_reference ?? $booking->booking_reference,
                    (float) $booking->total_amount,
                    $booking->currency,
                    'Artisan declined booking'
                );

                Transaction::create([
                    'booking_id' => $booking->id,
                    'artisan_profile_id' => $booking->artisan_profile_id,
                    'type' => 'REFUND',
                    'amount' => $booking->total_amount,
                    'currency' => $booking->currency,
                    'gateway' => $gateway,
                    'gateway_reference' => 'ref_' . uniqid(),
                    'status' => 'SUCCEEDED',
                ]);
            } elseif ($action === 'RESCHEDULE' && $proposedStartAt) {
                $booking->update([
                    'status' => 'RESCHEDULE_REQUESTED',
                    'scheduled_start_at' => Carbon::parse($proposedStartAt),
                ]);
            }

            return $booking->fresh();
        });
    }

    /**
     * Complete service and release funds from escrow.
     */
    public function completeBooking(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking) {
            $booking->update([
                'status' => 'COMPLETED',
                'completed_at' => now(),
            ]);

            $origTx = Transaction::where('booking_id', $booking->id)
                ->where('type', 'ESCROW_HOLD')
                ->latest()
                ->first();

            $gateway = $origTx?->gateway ?: PlatformSetting::getActiveGateway();

            // Release funds through gateway payout/transfer
            $payoutResult = $this->paymentManager->payoutArtisan(
                $gateway,
                [
                    'stripe_connect_id' => $booking->artisanProfile->stripe_connect_id,
                    'paystack_recipient_code' => $booking->artisanProfile->paystack_recipient_code,
                    'bank_account_number' => $booking->artisanProfile->payout_account_number,
                    'bank_code' => $booking->artisanProfile->payout_bank_code,
                    'user_id' => $booking->artisanProfile->user_id,
                ],
                (float) $booking->subtotal_amount,
                $booking->currency
            );

            $transferId = $payoutResult['transfer_id'] ?? ('rel_' . uniqid());

            Transaction::create([
                'booking_id' => $booking->id,
                'artisan_profile_id' => $booking->artisan_profile_id,
                'type' => 'ESCROW_RELEASE',
                'amount' => $booking->subtotal_amount,
                'currency' => $booking->currency,
                'gateway' => $gateway,
                'gateway_reference' => $transferId,
                'stripe_transfer_id' => $gateway === 'STRIPE' ? $transferId : null,
                'status' => 'SUCCEEDED',
            ]);

            return $booking->fresh();
        });
    }

    /**
     * Open a dispute, immediately freezing escrow release.
     */
    public function openDispute(Booking $booking, User $openedBy, string $reason, string $description, ?array $evidenceUrls = null): Dispute
    {
        return DB::transaction(function () use ($booking, $openedBy, $reason, $description, $evidenceUrls) {
            $booking->update(['status' => 'DISPUTED']);

            return Dispute::create([
                'booking_id' => $booking->id,
                'opened_by_user_id' => $openedBy->id,
                'reason' => $reason,
                'description' => $description,
                'evidence_urls' => $evidenceUrls,
                'status' => 'OPEN',
            ]);
        });
    }

    /**
     * Automatically release escrow after 48 hours post-scheduled appointment if no dispute.
     */
    public function autoReleaseEscrow(): int
    {
        $threshold = now()->subHours(48);

        $eligibleBookings = Booking::whereIn('status', ['CONFIRMED', 'IN_PROGRESS'])
            ->where('scheduled_start_at', '<=', $threshold)
            ->whereDoesntHave('dispute')
            ->get();

        $count = 0;
        foreach ($eligibleBookings as $booking) {
            $this->completeBooking($booking);
            $count++;
        }

        return $count;
    }
}
