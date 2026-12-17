<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Dispute;
use App\Models\PlatformSetting;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\BookingAcceptedNotification;
use App\Notifications\BookingCompletedArtisanNotification;
use App\Notifications\BookingCompletedClientNotification;
use App\Notifications\BookingConfirmedClientNotification;
use App\Notifications\BookingDeclinedNotification;
use App\Notifications\NewBookingOrderArtisanNotification;
use App\Services\Payment\PaymentManager;
use App\Support\SafeNotifier;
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
     * Calculate pricing breakdown using the vendor's listed EUR rate, quantity, admin escrow fee, and checkout currency.
     */
    public function calculatePricing(User $client, Service $service, int $quantity = 1, ?string $targetCurrency = null): array
    {
        $qty = max(1, min(50, $quantity));
        $artisan = $service->artisanProfile;
        $isPhysicalStore = $artisan && $artisan->isPhysicalStore();
        $clientFeePercent = $isPhysicalStore
            ? PlatformSetting::getPhysicalStoreFeePercent()
            : PlatformSetting::getClientBookingFeePercent();

        $baseUnitPriceEur = round((float) $service->price_amount, 2);
        $baseSubtotalEur = round($baseUnitPriceEur * $qty, 2);
        $basePlatformFeeEur = round($baseSubtotalEur * ($clientFeePercent / 100), 2);
        $baseTotalEur = round($baseSubtotalEur + $basePlatformFeeEur, 2);

        $currency = CurrencyService::normalizeCurrency($targetCurrency);
        $rate = $currency === 'NGN' ? CurrencyService::getEurToNgnRate() : 1.0;

        $unitPrice = CurrencyService::convertFromEur($baseUnitPriceEur, $currency, $rate);
        $subtotal = CurrencyService::convertFromEur($baseSubtotalEur, $currency, $rate);
        $platformFee = CurrencyService::convertFromEur($basePlatformFeeEur, $currency, $rate);
        $total = round($subtotal + $platformFee, 2);

        return [
            'is_subscriber' => false,
            'is_physical_store' => $isPhysicalStore,
            'quantity' => $qty,
            'unit_price' => $unitPrice,
            'currency' => $currency,
            'eur_exchange_rate' => $rate,
            'subtotal' => $subtotal,
            'platform_fee' => $platformFee,
            'platform_fee_percent' => $clientFeePercent,
            'total' => $total,
            'base_unit_price_eur' => $baseUnitPriceEur,
            'base_subtotal_eur' => $baseSubtotalEur,
            'base_platform_fee_eur' => $basePlatformFeeEur,
            'base_total_eur' => $baseTotalEur,
            'savings' => 0,
        ];
    }

    /**
     * Create a new escrow-protected booking or physical-store order across Stripe, Paystack, or Flutterwave.
     */
    public function createBooking(User $client, array $data): Booking
    {
        return DB::transaction(function () use ($client, $data) {
            $service = Service::with('artisanProfile')->findOrFail($data['service_id']);
            $artisan = $service->artisanProfile;

            if ((int) $artisan->user_id === (int) $client->id) {
                throw ValidationException::withMessages([
                    'service_id' => __('You cannot book your own service or storefront.'),
                ]);
            }

            $quantity = max(1, min(50, (int) ($data['quantity'] ?? 1)));
            $targetCurrency = CurrencyService::normalizeCurrency($data['currency'] ?? null);
            $pricing = $this->calculatePricing($client, $service, $quantity, $targetCurrency);

            $fulfillmentType = strtoupper((string) ($data['fulfillment_type'] ?? ''));
            if (! in_array($fulfillmentType, ['HOME_VISIT', 'PICKUP', 'DELIVERY'], true)) {
                $fulfillmentType = $artisan->isPhysicalStore()
                    ? ($artisan->offers_pickup ? 'PICKUP' : 'DELIVERY')
                    : 'HOME_VISIT';
            }
            if ($fulfillmentType === 'PICKUP' && (! $artisan->isPhysicalStore() || ! $artisan->offers_pickup)) {
                throw ValidationException::withMessages([
                    'fulfillment_type' => __('Store pickup is not enabled for this business.'),
                ]);
            }

            $scheduledStart = ! empty($data['scheduled_start_at'])
                ? Carbon::parse($data['scheduled_start_at'])
                : $artisan->resolveNextAvailableSlot();
            $slotError = $artisan->validateBookingSlot($scheduledStart);
            if ($slotError !== null) {
                throw ValidationException::withMessages([
                    'scheduled_start_at' => $slotError,
                ]);
            }

            $scheduledEnd = !empty($data['scheduled_end_at']) 
                ? Carbon::parse($data['scheduled_end_at']) 
                : $scheduledStart->copy()->addMinutes($service->duration_minutes ?? 60);

            $chosenGateway = strtoupper($data['gateway'] ?? PlatformSetting::getActiveGatewayForCurrency($pricing['currency']));
            if (!in_array($chosenGateway, ['STRIPE', 'PAYSTACK', 'FLUTTERWAVE'])) {
                $chosenGateway = PlatformSetting::getActiveGatewayForCurrency($pricing['currency']);
            }
            if (! PlatformSetting::gatewaySupportsCurrency($chosenGateway, $pricing['currency'])) {
                throw new PaymentGatewayException(__(':gateway does not accept :currency payments at checkout. Please select another payment gateway.', [
                    'gateway' => $chosenGateway,
                    'currency' => $pricing['currency'],
                ]));
            }

            $resolvedAddress = trim((string) ($data['service_address'] ?? ''));
            if ($fulfillmentType === 'PICKUP') {
                $storeAddr = trim(collect([$artisan->address_line, $artisan->city, $artisan->country])->filter()->implode(', '));
                $resolvedAddress = 'Store Pickup: ' . ($storeAddr ?: $artisan->city);
            } elseif ($resolvedAddress === '') {
                $resolvedAddress = $artisan->city;
            }

            $reference = 'DP-' . strtoupper(Str::random(6));
            $callbackUrl = route('bookings.callback', ['reference' => $reference]);
            $cancelUrl = route('bookings.callback', ['reference' => $reference, 'cancelled' => 1]);
            $checkoutTitle = $quantity > 1 ? "{$service->title} (×{$quantity})" : $service->title;

            // Initialize hosted payment through unified gateway manager
            $paymentResult = $this->paymentManager->initializePayment([
                'amount' => $pricing['total'],
                'currency' => $pricing['currency'],
                'email' => $client->email,
                'name' => $client->name,
                'phone' => $client->phone,
                'reference' => $reference,
                'title' => $checkoutTitle,
                'callback_url' => $callbackUrl,
                'cancel_url' => $cancelUrl,
                'metadata' => [
                    'client_id' => $client->id,
                    'artisan_profile_id' => $artisan->id,
                    'service_id' => $service->id,
                    'quantity' => $quantity,
                    'fulfillment_type' => $fulfillmentType,
                ],
            ], $chosenGateway);

            $booking = Booking::create([
                'booking_reference' => $reference,
                'client_id' => $client->id,
                'artisan_profile_id' => $artisan->id,
                'service_id' => $service->id,
                'scheduled_start_at' => $scheduledStart,
                'scheduled_end_at' => $scheduledEnd,
                'service_address' => $resolvedAddress,
                'fulfillment_type' => $fulfillmentType,
                'quantity' => $quantity,
                'client_notes' => $data['client_notes'] ?? null,
                'currency' => $pricing['currency'],
                'eur_exchange_rate' => $pricing['eur_exchange_rate'],
                'subtotal_amount' => $pricing['subtotal'],
                'platform_fee_amount' => $pricing['platform_fee'],
                'total_amount' => $pricing['total'],
                'base_subtotal_eur' => $pricing['base_subtotal_eur'],
                'base_platform_fee_eur' => $pricing['base_platform_fee_eur'],
                'base_total_eur' => $pricing['base_total_eur'],
                'status' => 'PENDING_PAYMENT',
            ]);

            // Record PENDING Escrow Hold Transaction until gateway callback verifies payment
            Transaction::create([
                'booking_id' => $booking->id,
                'artisan_profile_id' => $artisan->id,
                'type' => 'ESCROW_HOLD',
                'amount' => $pricing['total'],
                'currency' => $pricing['currency'],
                'base_amount_eur' => $pricing['base_total_eur'],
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
        $newlyConfirmed = false;

        $confirmed = DB::transaction(function () use ($booking, $verifyIdentifier, &$newlyConfirmed) {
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
            $newlyConfirmed = true;

            return true;
        });

        if ($confirmed && $newlyConfirmed) {
            $fresh = Booking::with(['client', 'artisanProfile.user', 'service'])->find($booking->id);
            if ($fresh) {
                SafeNotifier::send($fresh->client, new BookingConfirmedClientNotification($fresh));
                SafeNotifier::send($fresh->artisanProfile?->user, new NewBookingOrderArtisanNotification($fresh));
            }
        }

        return $confirmed;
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
        $notificationAction = null;

        $updated = DB::transaction(function () use ($booking, $action, $proposedStartAt, &$notificationAction) {
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            if ($action === 'ACCEPT') {
                if (! in_array($locked->status, ['CONFIRMED', 'COMPLETED', 'CANCELED'], true)) {
                    $locked->update(['status' => 'CONFIRMED']);
                    $notificationAction = 'ACCEPT';
                }
            } elseif ($action === 'DECLINE') {
                if ($locked->status !== 'CANCELED' && $locked->status !== 'COMPLETED') {
                    $locked->update(['status' => 'CANCELED']);

                    $origTx = Transaction::where('booking_id', $locked->id)
                        ->where('type', 'ESCROW_HOLD')
                        ->latest()
                        ->first();

                    $gateway = $origTx?->gateway ?: PlatformSetting::getActiveGateway();

                    // Process refund via respective gateway
                    $this->paymentManager->refundPayment(
                        $gateway,
                        $origTx?->gateway_reference ?? $locked->booking_reference,
                        (float) $locked->total_amount,
                        $locked->currency,
                        'Artisan declined booking'
                    );

                    Transaction::create([
                        'booking_id' => $locked->id,
                        'artisan_profile_id' => $locked->artisan_profile_id,
                        'type' => 'REFUND',
                        'amount' => $locked->total_amount,
                        'currency' => $locked->currency,
                        'base_amount_eur' => $locked->base_total_eur ?? $locked->total_amount,
                        'gateway' => $gateway,
                        'gateway_reference' => 'ref_' . uniqid(),
                        'status' => 'SUCCEEDED',
                    ]);

                    $notificationAction = 'DECLINE';
                }
            } elseif ($action === 'RESCHEDULE' && $proposedStartAt) {
                $locked->update([
                    'status' => 'RESCHEDULE_REQUESTED',
                    'scheduled_start_at' => Carbon::parse($proposedStartAt),
                ]);
            }

            return $locked->fresh(['client', 'artisanProfile.user', 'service']);
        });

        if ($notificationAction === 'ACCEPT') {
            SafeNotifier::send($updated->client, new BookingAcceptedNotification($updated));
        } elseif ($notificationAction === 'DECLINE') {
            SafeNotifier::send($updated->client, new BookingDeclinedNotification($updated));
        }

        return $updated;
    }

    /**
     * Complete service and release held escrow funds into the artisan's withdrawable balance.
     */
    public function completeBooking(Booking $booking): Booking
    {
        $newlyCompleted = false;

        $completed = DB::transaction(function () use ($booking, &$newlyCompleted) {
            $locked = Booking::with('artisanProfile')
                ->where('id', $booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'COMPLETED') {
                return $locked;
            }

            if (! in_array($locked->status, ['CONFIRMED', 'IN_PROGRESS'], true)) {
                throw new PaymentGatewayException(__('This booking cannot be marked complete from its current status.'));
            }

            $locked->update([
                'status' => 'COMPLETED',
                'completed_at' => now(),
            ]);

            $origTx = Transaction::where('booking_id', $locked->id)
                ->where('type', 'ESCROW_HOLD')
                ->latest()
                ->first();

            $gateway = $origTx?->gateway ?: PlatformSetting::getActiveGateway();

            $alreadyReleased = Transaction::where('booking_id', $locked->id)
                ->where('type', 'ESCROW_RELEASE')
                ->where('status', 'SUCCEEDED')
                ->exists();

            if (! $alreadyReleased) {
                Transaction::create([
                    'booking_id' => $locked->id,
                    'artisan_profile_id' => $locked->artisan_profile_id,
                    'type' => 'ESCROW_RELEASE',
                    'amount' => $locked->subtotal_amount,
                    'currency' => $locked->currency,
                    'base_amount_eur' => $locked->base_subtotal_eur ?? $locked->subtotal_amount,
                    'gateway' => $gateway,
                    'gateway_reference' => 'rel_' . uniqid(),
                    'status' => 'SUCCEEDED',
                ]);
            }

            $newlyCompleted = true;

            return $locked->fresh(['client', 'artisanProfile.user', 'service']);
        });

        if ($newlyCompleted) {
            SafeNotifier::send($completed->client, new BookingCompletedClientNotification($completed));
            SafeNotifier::send($completed->artisanProfile?->user, new BookingCompletedArtisanNotification($completed));
        }

        return $completed;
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
