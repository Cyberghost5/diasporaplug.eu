<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Booking;
use App\Models\PlatformSetting;
use App\Models\Service;
use App\Services\EscrowBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class BookingController extends Controller
{
    public function __construct(
        protected EscrowBookingService $escrowService
    ) {}

    /**
     * Booking & Escrow Checkout Screen.
     */
    public function checkout(Request $request, Service $service): Response|RedirectResponse
    {
        $service->load('artisanProfile');
        $pricing = $this->escrowService->calculatePricing(Auth::user(), $service);

        return Inertia::render('Bookings/Checkout', [
            'service' => [
                'id' => $service->id,
                'title' => $service->title,
                'description' => $service->description,
                'duration' => $service->duration,
                'price_amount' => $service->price_amount,
                'currency' => $service->currency,
            ],
            'artisan' => [
                'id' => $service->artisanProfile->id,
                'business_name' => $service->artisanProfile->business_name,
                'city' => $service->artisanProfile->city,
                'avatar' => $service->artisanProfile->user?->avatar_url,
            ],
            'pricing' => $pricing,
            'activeGateway' => PlatformSetting::getActiveGateway(),
            'enabledGateways' => PlatformSetting::getEnabledGateways(),
            'prefill' => [
                'date' => $request->query('date'),
                'time' => $request->query('time'),
                'address' => $request->query('address'),
            ],
        ]);
    }

    /**
     * Store new escrow-protected booking.
     */
    public function store(Request $request): SymfonyResponse
    {
        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'scheduled_start_at' => 'required|date|after:now',
            'scheduled_end_at' => 'nullable|date|after:scheduled_start_at',
            'service_address' => 'required|string|max:255',
            'client_notes' => 'nullable|string|max:1000',
            'gateway' => 'nullable|string|in:STRIPE,PAYSTACK,FLUTTERWAVE',
        ]);

        try {
            $booking = $this->escrowService->createBooking(Auth::user(), $validated);
        } catch (PaymentGatewayException $e) {
            return redirect()->back()->withInput()->withErrors([
                'gateway' => $e->getMessage(),
            ]);
        }

        if (!empty($booking->requires_redirect) && !empty($booking->redirect_url)) {
            return Inertia::location($booking->redirect_url);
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
            ->latest()
            ->get()
            ->map(fn($b) => [
                'id' => $b->id,
                'reference' => $b->booking_reference,
                'artisan_name' => $b->artisanProfile->business_name,
                'service_title' => $b->service?->title ?? 'Custom Service',
                'scheduled_start_at' => $b->scheduled_start_at ? $b->scheduled_start_at->toFormattedDateString() : 'Pending',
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
                'client_notes' => $booking->client_notes,
                'currency' => $booking->currency,
                'subtotal_amount' => $booking->subtotal_amount,
                'platform_fee_amount' => $booking->platform_fee_amount,
                'total_amount' => $booking->total_amount,
                'status' => $booking->status,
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
