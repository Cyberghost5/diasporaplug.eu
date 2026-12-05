<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\ArtisanProfile;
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
            'confirm_permanent_switch.accepted' => 'You must confirm that switching to an Artisan account is permanent and cannot be reverted to a Client account.',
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

        return redirect()->route('artisan.onboarding')->with('status', 'Vendor profile initialized! Complete your storefront setup and KYC verification below.');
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
            'id_doc.required' => 'Please upload your Government-Issued Photo ID before submitting for compliance review.',
            'address_doc.required' => 'Please upload your Proof of European Residential Address before submitting for compliance review.',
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

        return redirect()->route('artisan.dashboard')->with('status', 'KYC documents successfully uploaded and queued for Super Admin review!');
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
        ]);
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
