<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\ArtisanProfile;
use App\Models\AvailabilitySchedule;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Service;
use App\Models\Transaction;
use App\Services\AffiliateService;
use App\Services\EscrowBookingService;
use App\Services\Payment\PaymentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ArtisanController extends Controller
{
    public function __construct(
        protected EscrowBookingService $escrowService,
        protected PaymentManager $paymentManager
    ) {}

    /**
     * Upgrade a Free Access Client account into an Artisan/Vendor account and open KYC onboarding.
     */
    public function becomeVendor(Request $request): RedirectResponse
    {
        $request->validate([
            'confirm_permanent_switch' => 'accepted',
        ], [
            'confirm_permanent_switch.accepted' => __('You must confirm that switching to an Artisan account is permanent and cannot be reverted to a Client account.'),
        ]);

        $user = Auth::user();

        if ($user->isClient()) {
            $user->update(['role' => 'ARTISAN']);
            AffiliateService::handleUserBecameArtisan($user);
        }

        if (! $user->artisanProfile) {
            ArtisanProfile::create([
                'user_id' => $user->id,
                'business_name' => $user->name . ' Services',
                'slug' => \Illuminate\Support\Str::slug($user->name . '-services') . '-' . \Illuminate\Support\Str::random(5),
                'city' => 'Paris',
                'country' => 'France',
                'country_code' => 'FR',
                'currency' => 'EUR',
                'kyc_status' => 'NOT_SUBMITTED',
            ]);
        }

        return redirect()->route('artisan.onboarding')->with('status', __('Vendor profile initialized! Complete your storefront setup and KYC verification below.'));
    }

    /**
     * Artisan Onboarding & KYC Wizard.
     */
    public function onboarding(): Response|RedirectResponse
    {
        $user = Auth::user();
        if (!$user->isArtisan()) {
            return redirect()->route('dashboard');
        }

        $profile = $user->artisanProfile ?? ArtisanProfile::create([
            'user_id' => $user->id,
            'business_name' => $user->name . ' Services',
            'city' => 'Paris',
            'kyc_status' => 'NOT_SUBMITTED',
        ]);

        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        return Inertia::render('Artisan/Onboarding', [
            'profile' => $profile,
            'categories' => $categories,
        ]);
    }

    /**
     * Handle KYC Document Upload & Profile Setup.
     */
    public function submitKyc(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $profile = $user->artisanProfile;

        if (!$profile) {
            return redirect()->route('dashboard');
        }

        $request->validate([
            'business_name' => 'required|string|max:150',
            'category_id' => 'required|exists:categories,id',
            'city' => 'required|string|max:100',
            'bio' => 'required|string|max:1000',
            'hourly_rate' => 'required|numeric|min:15|max:500',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'remove_avatar' => 'nullable|boolean',
            'id_doc' => [
                Rule::requiredIf(empty($profile->kyc_id_doc_path)),
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:10240',
            ],
            'address_doc' => [
                Rule::requiredIf(empty($profile->kyc_address_doc_path)),
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:10240',
            ],
        ], [
            'id_doc.required' => __('Please upload your Government-Issued Photo ID before submitting for compliance review.'),
            'address_doc.required' => __('Please upload your Proof of European Residential Address before submitting for compliance review.'),
        ]);

        $idPath = $profile->kyc_id_doc_path;
        if ($request->hasFile('id_doc')) {
            $idPath = $request->file('id_doc')->store('kyc_private/id_docs', 'local');
        }

        $addressPath = $profile->kyc_address_doc_path;
        if ($request->hasFile('address_doc')) {
            $addressPath = $request->file('address_doc')->store('kyc_private/address_docs', 'local');
        }

        $profile->update([
            'business_name' => $request->business_name,
            'city' => $request->city,
            'bio' => $request->bio,
            'hourly_rate' => (int) $request->hourly_rate,
            'member_discount_rate' => (int) round($request->hourly_rate * 0.85),
            'kyc_id_doc_path' => $idPath,
            'kyc_address_doc_path' => $addressPath,
            'kyc_status' => 'PENDING',
        ]);

        if ($request->boolean('remove_avatar')) {
            $user->removeAvatar();
        } elseif ($request->hasFile('avatar')) {
            $user->updateAvatarFromUpload($request->file('avatar'));
        }

        // Attach default service if none exists
        if ($profile->services()->count() === 0) {
            Service::create([
                'artisan_profile_id' => $profile->id,
                'category_id' => $request->category_id,
                'title' => 'Standard Service Consultation & Delivery',
                'description' => $request->bio,
                'pricing_type' => 'HOURLY',
                'price_amount' => (int) $request->hourly_rate,
                'currency' => $profile->currency ?? 'EUR',
                'duration' => '60 mins',
                'duration_minutes' => 60,
                'is_active' => true,
            ]);
        }

        return redirect()->route('artisan.dashboard')->with('status', __('KYC documents successfully uploaded and queued for Super Admin review!'));
    }

    /**
     * Artisan Provider Dashboard.
     */
    public function dashboard(): Response|RedirectResponse
    {
        $user = Auth::user();
        if (!$user->isArtisan()) {
            return redirect()->route('dashboard');
        }

        $profile = $user->artisanProfile;

        if (!$profile || $profile->kyc_status === 'NOT_SUBMITTED') {
            return redirect()->route('artisan.onboarding');
        }

        $pendingBookingsCount = Booking::where('artisan_profile_id', $profile->id)
            ->where('status', 'PENDING_ACCEPTANCE')
            ->count();

        // Calculate Escrow Pending
        $escrowPending = Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'ESCROW_HOLD')
            ->where('status', 'SUCCEEDED')
            ->whereHas('booking', fn($q) => $q->whereIn('status', ['PENDING_ACCEPTANCE', 'CONFIRMED', 'IN_PROGRESS', 'DISPUTED']))
            ->sum('amount');

        // Calculate Available Balance (Released minus Payouts)
        $released = Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'ESCROW_RELEASE')
            ->where('status', 'SUCCEEDED')
            ->sum('amount');

        $payouts = Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'PAYOUT')
            ->where('status', 'SUCCEEDED')
            ->sum('amount');

        $availableBalance = max(0, $released - $payouts);

        $activeSub = $user->activeSubscription();

        return Inertia::render('Artisan/Dashboard', [
            'profile' => [
                'business_name' => $profile->business_name,
                'slug' => $profile->slug,
                'city' => $profile->city,
                'country' => $profile->country,
                'kyc_status' => $profile->kyc_status,
                'is_active' => (bool) $profile->is_active,
                'average_rating' => $profile->average_rating,
                'total_reviews' => $profile->total_reviews,
                'hourly_rate' => $profile->hourly_rate,
                'currency' => $profile->currency,
            ],
            'subscription' => $activeSub ? [
                'tier' => $activeSub->tier,
                'plan_interval' => $activeSub->plan_interval,
                'status' => $activeSub->status,
                'is_pro' => $activeSub->isPro(),
            ] : null,
            'pendingBookingsCount' => $pendingBookingsCount,
            'escrowPendingAmount' => $escrowPending,
            'availableBalance' => $availableBalance,
        ]);
    }

    /**
     * Order Management Dashboard.
     */
    public function orders(): Response|RedirectResponse
    {
        $user = Auth::user();
        if (!$user->isArtisan()) {
            return redirect()->route('dashboard');
        }

        $profile = $user->artisanProfile;

        $orders = Booking::with(['client', 'service', 'review', 'dispute'])
            ->where('artisan_profile_id', $profile->id)
            ->latest()
            ->get()
            ->map(fn($b) => [
                'id' => $b->id,
                'reference' => $b->booking_reference,
                'client_name' => $b->client?->name ?? 'Diaspora Client',
                'service_title' => $b->service?->title ?? 'Custom Booking',
                'scheduled_start_at' => $b->scheduled_start_at ? $b->scheduled_start_at->toDayDateTimeString() : null,
                'service_address' => $b->service_address,
                'client_notes' => $b->client_notes,
                'currency' => $b->currency,
                'total_amount' => $b->total_amount,
                'subtotal_amount' => $b->subtotal_amount,
                'status' => $b->status,
                'can_respond' => $b->status === 'PENDING_ACCEPTANCE',
                'can_complete' => in_array($b->status, ['CONFIRMED', 'IN_PROGRESS']),
                'has_dispute' => $b->dispute !== null,
                'can_dispute' => in_array($b->status, ['PENDING_ACCEPTANCE', 'CONFIRMED', 'IN_PROGRESS', 'COMPLETED']) && $b->dispute === null,
                'review' => $b->review ? [
                    'id' => $b->review->id,
                    'rating' => $b->review->rating,
                    'comment' => $b->review->comment,
                    'artisan_reply' => $b->review->artisan_reply,
                ] : null,
            ]);

        return Inertia::render('Artisan/Orders', [
            'orders' => $orders,
            'profile' => [
                'business_name' => $profile->business_name,
                'currency' => $profile->currency,
            ],
        ]);
    }

    /**
     * Respond to an Order (ACCEPT, DECLINE, RESCHEDULE).
     */
    public function respondToOrder(Request $request, string $reference): RedirectResponse
    {
        $profile = Auth::user()->artisanProfile;

        $booking = Booking::where('booking_reference', $reference)
            ->where('artisan_profile_id', $profile->id)
            ->firstOrFail();

        $validated = $request->validate([
            'action' => 'required|in:ACCEPT,DECLINE,RESCHEDULE',
            'proposed_start_at' => 'nullable|date|after:now',
        ]);

        try {
            $this->escrowService->artisanRespond($booking, $validated['action'], $validated['proposed_start_at'] ?? null);
        } catch (PaymentGatewayException $e) {
            return redirect()->back()->withErrors([
                'gateway' => $e->getMessage(),
            ]);
        }

        $actionText = $validated['action'] === 'ACCEPT' 
            ? 'accepted! Client notified.' 
            : ($validated['action'] === 'DECLINE' ? 'declined and refunded to client.' : 'rescheduled.');

        return redirect()->back()->with('status', "Booking has been {$actionText}");
    }

    /**
     * Earnings Ledger & Stripe Payouts.
     */
    public function earnings(): Response|RedirectResponse
    {
        $user = Auth::user();
        if (!$user->isArtisan()) {
            return redirect()->route('dashboard');
        }

        $profile = $user->artisanProfile;
        if (! $profile || ! $profile->isApproved()) {
            return redirect()->route('artisan.dashboard')->withErrors([
                'kyc' => __('KYC verification approval is required before managing payouts.'),
            ]);
        }

        $released = Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'ESCROW_RELEASE')
            ->where('status', 'SUCCEEDED')
            ->sum('amount');

        $payouts = Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'PAYOUT')
            ->where('status', 'SUCCEEDED')
            ->sum('amount');

        $escrowPending = Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'ESCROW_HOLD')
            ->where('status', 'SUCCEEDED')
            ->whereHas('booking', fn($q) => $q->whereIn('status', ['PENDING_ACCEPTANCE', 'CONFIRMED', 'IN_PROGRESS', 'DISPUTED']))
            ->sum('amount');

        $availableBalance = max(0, $released - $payouts);

        $transactions = Transaction::where('artisan_profile_id', $profile->id)
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn($t) => [
                'id' => $t->id,
                'type' => $t->type,
                'amount' => $t->amount,
                'currency' => $t->currency,
                'status' => $t->status,
                'date' => $t->created_at->toFormattedDateString(),
            ]);

        return Inertia::render('Artisan/Earnings', [
            'availableBalance' => $availableBalance,
            'escrowPending' => $escrowPending,
            'totalEarnings' => $released,
            'currency' => $profile->currency ?? 'EUR',
            'transactions' => $transactions,
            'stripeConnected' => (bool) $profile->stripe_connect_id,
            'stripeConnectId' => $profile->stripe_connect_id,
        ]);
    }

    /**
     * Save or update Stripe Connect Express payout account ID.
     */
    public function updatePayoutSettings(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user->isArtisan() || ! $user->artisanProfile) {
            return redirect()->route('dashboard');
        }

        if (! $user->artisanProfile->isApproved()) {
            return redirect()->route('artisan.dashboard')->withErrors([
                'kyc' => __('KYC verification approval is required before managing payouts.'),
            ]);
        }

        $validated = $request->validate([
            'stripe_connect_id' => 'required|string|min:6|max:120',
        ]);

        $user->artisanProfile->update([
            'stripe_connect_id' => trim($validated['stripe_connect_id']),
            'stripe_payouts_enabled' => true,
        ]);

        return redirect()->back()->with('status', __('Stripe Connect payout account saved!'));
    }

    /**
     * Artisan Services & Packages Catalog Console.
     */
    public function services(): Response|RedirectResponse
    {
        $user = Auth::user();
        if (! $user->isArtisan() || ! $user->artisanProfile) {
            return redirect()->route('dashboard');
        }

        $profile = $user->artisanProfile;
        if (! $profile->isApproved()) {
            return redirect()->route('artisan.dashboard')->withErrors([
                'kyc' => __('KYC verification approval is required before managing services.'),
            ]);
        }

        $services = $profile->services()
            ->with('category')
            ->latest()
            ->get()
            ->map(fn($s) => [
                'id' => $s->id,
                'category_id' => $s->category_id,
                'category_name' => $s->category?->name ?? 'Specialist',
                'category_slug' => $s->category?->slug ?? '',
                'title' => $s->title,
                'description' => $s->description,
                'pricing_type' => $s->pricing_type,
                'price_amount' => $s->price_amount,
                'currency' => $s->currency,
                'duration' => $s->duration,
                'duration_minutes' => $s->duration_minutes,
                'is_active' => (bool) $s->is_active,
            ]);

        $categories = Category::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']);

        return Inertia::render('Artisan/Services', [
            'services' => $services,
            'categories' => $categories,
            'profile' => [
                'business_name' => $profile->business_name,
                'currency' => $profile->currency ?? 'EUR',
            ],
        ]);
    }

    public function storeService(Request $request): RedirectResponse
    {
        $profile = Auth::user()->artisanProfile;
        if (! $profile) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'pricing_type' => 'required|in:FIXED,HOURLY,STARTING_AT',
            'price_amount' => 'required|integer|min:5|max:50000',
            'duration_minutes' => 'required|integer|min:15|max:1440',
        ]);

        $minutes = (int) $validated['duration_minutes'];
        $durationLabel = $minutes >= 60 && $minutes % 60 === 0
            ? ($minutes / 60) . ($minutes === 60 ? ' hour' : ' hours')
            : $minutes . ' mins';

        Service::create([
            'artisan_profile_id' => $profile->id,
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'pricing_type' => $validated['pricing_type'],
            'price_amount' => (int) $validated['price_amount'],
            'currency' => $profile->currency ?? 'EUR',
            'duration' => $durationLabel,
            'duration_minutes' => $minutes,
            'is_active' => true,
        ]);

        return redirect()->back()->with('status', __('Service package added to your storefront!'));
    }

    public function updateService(Request $request, Service $service): RedirectResponse
    {
        $profile = Auth::user()->artisanProfile;
        if (! $profile || (int) $service->artisan_profile_id !== (int) $profile->id) {
            abort(403);
        }

        if ($request->has('toggle_active')) {
            $service->update(['is_active' => ! $service->is_active]);
            return redirect()->back()->with('status', __('Service status updated.'));
        }

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'pricing_type' => 'required|in:FIXED,HOURLY,STARTING_AT',
            'price_amount' => 'required|integer|min:5|max:50000',
            'duration_minutes' => 'required|integer|min:15|max:1440',
            'is_active' => 'sometimes|boolean',
        ]);

        $minutes = (int) $validated['duration_minutes'];
        $durationLabel = $minutes >= 60 && $minutes % 60 === 0
            ? ($minutes / 60) . ($minutes === 60 ? ' hour' : ' hours')
            : $minutes . ' mins';

        $service->update([
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'pricing_type' => $validated['pricing_type'],
            'price_amount' => (int) $validated['price_amount'],
            'duration' => $durationLabel,
            'duration_minutes' => $minutes,
            'is_active' => $validated['is_active'] ?? $service->is_active,
        ]);

        return redirect()->back()->with('status', __('Service package updated.'));
    }

    public function deleteService(Service $service): RedirectResponse
    {
        $profile = Auth::user()->artisanProfile;
        if (! $profile || (int) $service->artisan_profile_id !== (int) $profile->id) {
            abort(403);
        }

        if (Booking::where('service_id', $service->id)->exists()) {
            $service->update(['is_active' => false]);
            return redirect()->back()->with('status', __('Service has existing bookings and was paused instead of deleted.'));
        }

        $service->delete();

        return redirect()->back()->with('status', __('Service package removed.'));
    }

    /**
     * Availability Schedule & Blocked Dates Console.
     */
    public function schedule(): Response|RedirectResponse
    {
        $user = Auth::user();
        if (! $user->isArtisan() || ! $user->artisanProfile) {
            return redirect()->route('dashboard');
        }

        $profile = $user->artisanProfile;
        if (! $profile->isApproved()) {
            return redirect()->route('artisan.dashboard')->withErrors([
                'kyc' => __('KYC verification approval is required before managing your availability schedule.'),
            ]);
        }

        $schedules = $profile->availabilitySchedules()
            ->orderBy('day_of_week')
            ->orderBy('specific_date')
            ->get()
            ->map(fn($s) => [
                'id' => $s->id,
                'day_of_week' => $s->day_of_week,
                'specific_date' => $s->specific_date?->format('Y-m-d'),
                'start_time' => $s->start_time ? substr((string) $s->start_time, 0, 5) : '09:00',
                'end_time' => $s->end_time ? substr((string) $s->end_time, 0, 5) : '18:00',
                'is_blocked' => (bool) $s->is_blocked,
            ]);

        return Inertia::render('Artisan/Schedule', [
            'schedules' => $schedules,
            'profile' => [
                'business_name' => $profile->business_name,
            ],
        ]);
    }

    public function saveSchedule(Request $request): RedirectResponse
    {
        $profile = Auth::user()->artisanProfile;
        if (! $profile) {
            return redirect()->route('dashboard');
        }

        if (! $profile->isApproved()) {
            return redirect()->route('artisan.dashboard')->withErrors([
                'kyc' => __('KYC verification approval is required before managing your availability schedule.'),
            ]);
        }

        $validated = $request->validate([
            'mode' => 'required|in:weekly,block_date',
            'day_of_week' => 'required_if:mode,weekly|nullable|integer|min:0|max:6',
            'specific_date' => 'required_if:mode,block_date|nullable|date|after_or_equal:today',
            'start_time' => 'required_if:mode,weekly|nullable|date_format:H:i',
            'end_time' => 'required_if:mode,weekly|nullable|date_format:H:i|after:start_time',
            'is_blocked' => 'sometimes|boolean',
        ]);

        if ($validated['mode'] === 'weekly') {
            AvailabilitySchedule::updateOrCreate(
                [
                    'artisan_profile_id' => $profile->id,
                    'day_of_week' => (int) $validated['day_of_week'],
                    'specific_date' => null,
                ],
                [
                    'start_time' => $validated['start_time'],
                    'end_time' => $validated['end_time'],
                    'is_blocked' => (bool) ($validated['is_blocked'] ?? false),
                ]
            );
        } else {
            AvailabilitySchedule::updateOrCreate(
                [
                    'artisan_profile_id' => $profile->id,
                    'specific_date' => $validated['specific_date'],
                ],
                [
                    'day_of_week' => null,
                    'start_time' => '00:00',
                    'end_time' => '23:59',
                    'is_blocked' => true,
                ]
            );
        }

        return redirect()->back()->with('status', __('Availability schedule saved!'));
    }

    public function deleteSchedule(AvailabilitySchedule $schedule): RedirectResponse
    {
        $profile = Auth::user()->artisanProfile;
        if (! $profile || (int) $schedule->artisan_profile_id !== (int) $profile->id) {
            abort(403);
        }

        $schedule->delete();

        return redirect()->back()->with('status', __('Schedule entry removed.'));
    }

    /**
     * Request Payout to Bank via Stripe Connect.
     */
    public function requestPayout(Request $request): RedirectResponse
    {
        $profile = Auth::user()->artisanProfile;

        $released = Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'ESCROW_RELEASE')
            ->where('status', 'SUCCEEDED')
            ->sum('amount');

        $payouts = Transaction::where('artisan_profile_id', $profile->id)
            ->where('type', 'PAYOUT')
            ->where('status', 'SUCCEEDED')
            ->sum('amount');

        $availableBalance = max(0, $released - $payouts);

        if ($availableBalance < 20) {
            return redirect()->back()->withErrors(['amount' => 'Minimum withdrawal amount is €20.00 equivalent.']);
        }

        $gateway = \App\Models\PlatformSetting::getActiveGateway();
        $currency = $profile->currency ?? 'EUR';

        try {
            $payoutResult = $this->paymentManager->payoutArtisan(
                $gateway,
                [
                    'stripe_connect_id' => $profile->stripe_connect_id,
                    'user_id' => $profile->user_id,
                ],
                (float) $availableBalance,
                $currency
            );
        } catch (PaymentGatewayException $e) {
            return redirect()->back()->withErrors([
                'gateway' => $e->getMessage(),
            ]);
        }

        $transferId = $payoutResult['transfer_id'] ?? ('po_' . uniqid());

        Transaction::create([
            'artisan_profile_id' => $profile->id,
            'type' => 'PAYOUT',
            'amount' => $availableBalance,
            'currency' => $currency,
            'gateway' => $gateway,
            'gateway_reference' => $transferId,
            'stripe_transfer_id' => $gateway === 'STRIPE' ? $transferId : null,
            'status' => 'SUCCEEDED',
        ]);

        return redirect()->back()->with('status', 'Payout of ' . $currency . $availableBalance . ' successfully transferred to your connected bank account.');
    }
}
