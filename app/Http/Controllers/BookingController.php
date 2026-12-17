<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Message;
use App\Models\PlatformSetting;
use App\Models\Service;
use App\Services\CurrencyService;
use App\Services\EscrowBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class BookingController extends Controller
{
    public function __construct(
        protected EscrowBookingService $escrowService
    ) {}

    /**
     * Authenticated Client Dashboard with real bookings, escrow summary, and categories.
     */
    public function clientDashboard(): Response|RedirectResponse
    {
        $user = Auth::user();

        if ($user->isArtisan()) {
            return redirect()->route('artisan.dashboard');
        }

        $paidBookingsQuery = Booking::where('client_id', $user->id)
            ->whereNotIn('status', ['PENDING_PAYMENT', 'PAYMENT_FAILED']);

        $recentBookings = (clone $paidBookingsQuery)
            ->with(['artisanProfile', 'service'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'reference' => $b->booking_reference,
                'service_title' => $b->service?->title ?? 'Custom Service',
                'artisan_name' => $b->artisanProfile?->business_name ?? 'Artisan',
                'artisan_city' => $b->artisanProfile?->city ?? '',
                'scheduled_start_at' => $b->scheduled_start_at?->toFormattedDateString(),
                'total_amount' => $b->total_amount,
                'currency' => $b->currency,
                'status' => $b->status,
            ]);

        $unreadMessages = Message::whereNull('read_at')
            ->where('sender_id', '!=', $user->id)
            ->whereHas('conversation', fn ($q) => $q->where('client_id', $user->id))
            ->count();

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->limit(4)
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'slug' => $c->slug,
                'name' => $c->name,
                'icon' => $c->icon,
            ]);

        return Inertia::render('Dashboard', [
            'bookings' => $recentBookings,
            'stats' => [
                'total_bookings' => (clone $paidBookingsQuery)->count(),
                'active_escrow_count' => (clone $paidBookingsQuery)
                    ->whereIn('status', ['PENDING_ACCEPTANCE', 'CONFIRMED', 'IN_PROGRESS'])
                    ->count(),
                'completed_bookings' => (clone $paidBookingsQuery)
                    ->where('status', 'COMPLETED')
                    ->count(),
                'unread_messages' => $unreadMessages,
            ],
            'categories' => $categories,
        ]);
    }

    /**
     * Booking & Escrow Checkout Screen.
     */
    public function checkout(Request $request, Service $service): Response|RedirectResponse
    {
        $service->load('artisanProfile');
        $profile = $service->artisanProfile;

        if ((int) $profile->user_id === (int) Auth::id()) {
            return redirect()->route('artisan.dashboard')->withErrors([
                'error' => __('You cannot book your own service or storefront.'),
            ]);
        }

        $qty = max(1, min(50, (int) $request->query('qty', 1)));
        $currency = CurrencyService::resolve($request)['currency'];
        $pricing = $this->escrowService->calculatePricing(Auth::user(), $service, $qty, $currency);

        $defaultSlot = $profile->resolveNextAvailableSlot();

        return Inertia::render('Bookings/Checkout', [
            'service' => [
                'id' => $service->id,
                'title' => $service->title,
                'description' => $service->description,
                'duration' => $service->duration,
                'price_amount' => $service->price_amount,
                'pricing_type' => $service->pricing_type,
                'currency' => $service->currency,
            ],
            'artisan' => [
                'id' => $profile->id,
                'business_name' => $profile->business_name,
                'business_type' => $profile->business_type ?? 'MOBILE_ARTISAN',
                'is_physical_store' => $profile->isPhysicalStore(),
                'city' => $profile->city,
                'country' => $profile->country,
                'address_line' => $profile->address_line,
                'offers_pickup' => (bool) $profile->offers_pickup,
                'offers_delivery' => (bool) $profile->offers_delivery,
                'avatar' => $profile->user?->avatar_url,
            ],
            'pricing' => $pricing,
            'schedule' => $profile->getScheduleSnapshot(),
            'activeGateway' => PlatformSetting::getActiveGatewayForCurrency($currency),
            'enabledGateways' => PlatformSetting::getEnabledGateways($currency),
            'allEnabledGateways' => PlatformSetting::getEnabledGateways(),
            'prefill' => [
                'date' => $request->query('date') ?: $defaultSlot->format('Y-m-d'),
                'time' => $request->query('time') ?: $defaultSlot->format('H:i'),
                'address' => $request->query('address'),
                'qty' => $qty,
                'fulfillment' => $request->query('fulfillment'),
            ],
        ]);
    }

    /**
     * Store new escrow-protected booking or store order.
     */
    public function store(Request $request): SymfonyResponse
    {
        $serviceForRule = Service::with('artisanProfile')->find($request->input('service_id'));
        $isPhysicalStore = (bool) ($serviceForRule?->artisanProfile?->isPhysicalStore());

        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'scheduled_start_at' => [
                Rule::requiredIf(! $isPhysicalStore),
                'nullable',
                'date',
                'after:now',
            ],
            'scheduled_end_at' => 'nullable|date|after:scheduled_start_at',
            'fulfillment_type' => 'nullable|in:HOME_VISIT,PICKUP,DELIVERY',
            'quantity' => 'nullable|integer|min:1|max:50',
            'service_address' => [
                Rule::requiredIf(fn () => strtoupper((string) $request->input('fulfillment_type')) !== 'PICKUP'),
                'nullable',
                'string',
                'max:255',
            ],
            'client_notes' => 'nullable|string|max:1000',
            'gateway' => 'nullable|string|in:STRIPE,PAYSTACK,FLUTTERWAVE',
            'currency' => 'nullable|string|in:EUR,NGN',
        ]);

        if (empty($validated['currency'])) {
            $validated['currency'] = CurrencyService::resolve($request)['currency'];
        }

        try {
            $booking = $this->escrowService->createBooking(Auth::user(), $validated);
        } catch (PaymentGatewayException $e) {
            return redirect()->back()->withInput()->withErrors([
                'gateway' => $e->getMessage(),
            ]);
        }

        if (empty($booking->requires_redirect) || empty($booking->redirect_url)) {
            $this->escrowService->failBookingPayment($booking);

            return redirect()->back()->withInput()->withErrors([
                'gateway' => __('Unable to open hosted payment checkout. Your booking was not placed.'),
            ]);
        }

        return Inertia::location($booking->redirect_url);
    }

    /**
     * Verify hosted booking payment on return from Stripe, Paystack, or Flutterwave.
     */
    public function callback(Request $request): RedirectResponse
    {
        $reference = (string) ($request->query('reference') ?: $request->query('tx_ref') ?: '');

        $booking = Booking::where('booking_reference', $reference)
            ->where('client_id', Auth::id())
            ->first();

        if (! $booking) {
            return redirect()->route('bookings.index')->withErrors([
                'gateway' => __('Invalid or expired booking payment reference.'),
            ]);
        }

        if ($booking->status !== 'PENDING_PAYMENT') {
            if (in_array($booking->status, ['PENDING_ACCEPTANCE', 'CONFIRMED', 'IN_PROGRESS', 'COMPLETED'], true)) {
                return redirect()->route('bookings.show', $booking->booking_reference)
                    ->with('status', __('Booking confirmed! Secure Payment Protection is active.'));
            }

            return redirect()->route('bookings.checkout', $booking->service_id)->withErrors([
                'gateway' => __('Payment was not completed for this booking.'),
            ]);
        }

        $statusParam = strtolower((string) $request->query('status', ''));
        if ($request->boolean('cancelled') || in_array($statusParam, ['cancelled', 'canceled', 'failed', 'error'], true)) {
            $this->escrowService->failBookingPayment($booking);

            return redirect()->route('bookings.checkout', $booking->service_id)->withErrors([
                'gateway' => __('Payment was canceled or not completed. Your booking was not placed.'),
            ]);
        }

        $holdTx = $booking->transactions()->where('type', 'ESCROW_HOLD')->latest()->first();
        $gateway = $holdTx?->gateway ?: PlatformSetting::getActiveGateway();

        $verifyIdentifier = match ($gateway) {
            'STRIPE' => (string) ($request->query('session_id') ?: $holdTx?->gateway_reference ?: $booking->booking_reference),
            'PAYSTACK' => (string) ($request->query('trxref') ?: $request->query('reference') ?: $booking->booking_reference),
            'FLUTTERWAVE' => (string) ($request->query('transaction_id') ?: $booking->booking_reference),
            default => $booking->booking_reference,
        };

        try {
            $verified = $this->escrowService->verifyBookingPayment($booking, $verifyIdentifier);
        } catch (PaymentGatewayException $e) {
            $this->escrowService->failBookingPayment($booking);

            return redirect()->route('bookings.checkout', $booking->service_id)->withErrors([
                'gateway' => $e->getMessage(),
            ]);
        }

        if (! $verified) {
            return redirect()->route('bookings.checkout', $booking->service_id)->withErrors([
                'gateway' => __('Payment could not be verified with the gateway. Your booking was not placed.'),
            ]);
        }

        return redirect()->route('bookings.show', $booking->booking_reference)
            ->with('status', __('Booking initiated! Secure Payment Protection is active (funds held safely until job completion).'));
    }

    /**
     * Client Bookings List.
     */
    public function index(Request $request): Response
    {
        $user = Auth::user();

        $bookings = Booking::with(['artisanProfile', 'service', 'dispute'])
            ->where('client_id', $user->id)
            ->whereNotIn('status', ['PENDING_PAYMENT', 'PAYMENT_FAILED'])
            ->latest()
            ->get()
            ->map(fn($b) => [
                'id' => $b->id,
                'reference' => $b->booking_reference,
                'artisan_name' => $b->artisanProfile->business_name,
                'service_title' => $b->service?->title ?? 'Custom Service',
                'scheduled_start_at' => $b->scheduled_start_at ? $b->scheduled_start_at->toFormattedDateString() : 'Pending',
                'fulfillment_type' => $b->fulfillment_type ?? 'HOME_VISIT',
                'quantity' => (int) ($b->quantity ?? 1),
                'total_amount' => $b->total_amount,
                'currency' => $b->currency,
                'status' => $b->status,
                'can_complete' => in_array($b->status, ['CONFIRMED', 'IN_PROGRESS']),
                'has_dispute' => $b->dispute !== null,
                'can_dispute' => in_array($b->status, ['PENDING_ACCEPTANCE', 'CONFIRMED', 'IN_PROGRESS', 'COMPLETED']) && $b->dispute === null,
            ]);

        return Inertia::render('Bookings/Index', [
            'bookings' => $bookings,
        ]);
    }

    /**
     * Single Booking Details & Escrow Console.
     */
    public function show(string $reference): Response
    {
        $booking = Booking::with(['artisanProfile.user', 'service', 'transactions', 'review', 'dispute'])
            ->where('booking_reference', $reference)
            ->firstOrFail();

        return Inertia::render('Bookings/Show', [
            'booking' => [
                'id' => $booking->id,
                'reference' => $booking->booking_reference,
                'scheduled_start_at' => $booking->scheduled_start_at ? $booking->scheduled_start_at->toDayDateTimeString() : '',
                'service_address' => $booking->service_address,
                'fulfillment_type' => $booking->fulfillment_type ?? 'HOME_VISIT',
                'quantity' => (int) ($booking->quantity ?? 1),
                'client_notes' => $booking->client_notes,
                'currency' => $booking->currency,
                'subtotal_amount' => $booking->subtotal_amount,
                'platform_fee_amount' => $booking->platform_fee_amount,
                'total_amount' => $booking->total_amount,
                'status' => $booking->status,
                'can_complete' => (int) $booking->client_id === (int) Auth::id() && in_array($booking->status, ['CONFIRMED', 'IN_PROGRESS'], true),
                'completed_at' => $booking->completed_at ? $booking->completed_at->toFormattedDateString() : null,
                'service_title' => $booking->service?->title,
                'artisan' => [
                    'id' => $booking->artisanProfile->id,
                    'business_name' => $booking->artisanProfile->business_name,
                    'owner_name' => $booking->artisanProfile->user?->name,
                    'city' => $booking->artisanProfile->city,
                    'slug' => $booking->artisanProfile->slug,
                ],
                'has_dispute' => $booking->dispute !== null,
                'dispute' => $booking->dispute ? [
                    'reason' => $booking->dispute->reason,
                    'description' => $booking->dispute->description,
                    'status' => $booking->dispute->status,
                    'created_at' => $booking->dispute->created_at->toFormattedDateString(),
                ] : null,
                'has_review' => $booking->review !== null,
                'review' => $booking->review ? [
                    'id' => $booking->review->id,
                    'rating' => $booking->review->rating,
                    'comment' => $booking->review->comment,
                    'artisan_reply' => $booking->review->artisan_reply,
                    'created_at' => $booking->review->created_at->toFormattedDateString(),
                ] : null,
            ],
            'transactions' => $booking->transactions->map(fn($t) => [
                'id' => $t->id,
                'type' => $t->type,
                'amount' => $t->amount,
                'currency' => $t->currency,
                'status' => $t->status,
                'created_at' => $t->created_at->toFormattedDateString(),
            ]),
        ]);
    }

    /**
     * Confirm Service Completed & Release Escrow.
     */
    public function complete(string $reference): RedirectResponse
    {
        $booking = Booking::where('booking_reference', $reference)
            ->where('client_id', Auth::id())
            ->firstOrFail();

        try {
            $this->escrowService->completeBooking($booking);
        } catch (PaymentGatewayException $e) {
            return redirect()->back()->withErrors([
                'gateway' => $e->getMessage(),
            ]);
        }

        return redirect()->back()->with('status', __('Service marked complete! Protected payment released to artisan.'));
    }

    /**
     * Report an Issue / Open a Dispute (available to both booking client and artisan).
     */
    public function dispute(Request $request, string $reference): RedirectResponse
    {
        $user = Auth::user();

        $booking = Booking::with(['artisanProfile', 'dispute'])
            ->where('booking_reference', $reference)
            ->firstOrFail();

        $isClient = (int) $booking->client_id === (int) $user->id;
        $isArtisan = $booking->artisanProfile && (int) $booking->artisanProfile->user_id === (int) $user->id;

        if (! $isClient && ! $isArtisan) {
            abort(403, 'Unauthorized to report an issue for this booking.');
        }

        if ($booking->dispute !== null || $booking->status === 'DISPUTED') {
            return redirect()->back()->with('status', __('A dispute is already open for this booking.'));
        }

        if (! in_array($booking->status, ['PENDING_ACCEPTANCE', 'CONFIRMED', 'IN_PROGRESS', 'COMPLETED'])) {
            return redirect()->back()->withErrors([
                'dispute' => __('Issues cannot be reported on canceled or refunded bookings.'),
            ]);
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:150',
            'description' => 'required|string|min:10|max:2000',
        ]);

        $this->escrowService->openDispute($booking, $user, $validated['reason'], $validated['description']);

        return redirect()->back()->with('status', __('Issue reported and dispute opened. Payment settlement is paused pending Admin review.'));
    }
}
