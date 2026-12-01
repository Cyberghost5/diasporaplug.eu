<?php

namespace App\Http\Controllers;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\CmsContent;
use App\Models\Dispute;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    /**
     * Admin Executive Dashboard with platform-wide KPIs.
     */
    public function dashboard(): Response
    {
        $activeSubscriptions = Subscription::where('status', 'ACTIVE')->get();
        $activeSubscribersCount = $activeSubscriptions->count();
        $monthlyRecurringRevenue = round($activeSubscriptions->sum(fn($sub) => $sub->monthlyEquivalentEur()), 2);

        $totalGmv = Booking::whereIn('status', ['COMPLETED', 'CONFIRMED'])->sum('total_amount');
        $totalEscrowHeld = Booking::where('status', 'CONFIRMED')->sum('total_amount');

        $pendingKycCount = ArtisanProfile::where('kyc_status', 'PENDING')->count();
        $openDisputesCount = Dispute::whereIn('status', ['OPEN', 'UNDER_REVIEW'])->count();

        $metrics = [
            'total_gmv' => (float) $totalGmv,
            'escrow_held' => (float) $totalEscrowHeld,
            'mrr' => (float) $monthlyRecurringRevenue,
            'active_subscribers' => $activeSubscribersCount,
            'total_users' => User::count(),
            'total_clients' => User::where('role', 'CLIENT')->count(),
            'total_artisans' => ArtisanProfile::count(),
            'pending_kyc_count' => $pendingKycCount,
            'open_disputes_count' => $openDisputesCount,
            'total_bookings' => Booking::count(),
        ];

        $recentBookings = Booking::with(['client', 'artisanProfile', 'service'])
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn($b) => [
                'id' => $b->id,
                'reference' => $b->booking_reference,
                'client_name' => $b->client?->name ?? 'Client',
                'artisan_business' => $b->artisanProfile?->business_name ?? 'Artisan',
                'service' => $b->service?->title ?? 'Service',
                'amount' => $b->total_amount,
                'currency' => $b->currency,
                'status' => $b->status,
                'created_at' => $b->created_at->format('M j, Y'),
            ]);

        $pendingKycList = ArtisanProfile::with(['user', 'categories'])
            ->where('kyc_status', 'PENDING')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn($a) => [
                'id' => $a->id,
                'business_name' => $a->business_name,
                'owner_name' => $a->user?->name,
                'email' => $a->user?->email,
                'city' => $a->city,
                'country' => $a->country,
                'category' => $a->categories->pluck('name')->implode(', ') ?: 'General Artisan',
                'created_at' => $a->created_at->format('M j, Y'),
            ]);

        $recentDisputes = Dispute::with(['booking.client', 'booking.artisanProfile'])
            ->whereIn('status', ['OPEN', 'UNDER_REVIEW'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn($d) => [
                'id' => $d->id,
                'booking_reference' => $d->booking->booking_reference,
                'client_name' => $d->booking->client?->name,
                'artisan_business' => $d->booking->artisanProfile?->business_name,
                'reason' => $d->reason,
                'amount' => $d->booking->total_amount,
                'status' => $d->status,
                'created_at' => $d->created_at->diffForHumans(),
            ]);

        $recentTransactions = Transaction::latest()
            ->limit(6)
            ->get()
            ->map(fn($t) => [
                'id' => $t->id,
                'type' => $t->type,
                'amount' => $t->amount,
                'currency' => $t->currency,
                'status' => $t->status,
                'created_at' => $t->created_at->format('H:i, M j'),
            ]);

        return Inertia::render('Admin/Dashboard', [
            'metrics' => $metrics,
            'recentBookings' => $recentBookings,
            'pendingKycList' => $pendingKycList,
            'recentDisputes' => $recentDisputes,
            'recentTransactions' => $recentTransactions,
        ]);
    }

    /**
     * KYC verification queue with document preview & approval controls.
     */
    public function kyc(Request $request): Response
    {
        $filterStatus = $request->query('status', 'ALL');

        $query = ArtisanProfile::with(['user', 'categories'])->latest();

        if ($filterStatus !== 'ALL') {
            $query->where('kyc_status', $filterStatus);
        }

        $artisans = $query->paginate(15)->through(fn($a) => [
            'id' => $a->id,
            'business_name' => $a->business_name,
            'slug' => $a->slug,
            'owner_name' => $a->user?->name,
            'owner_email' => $a->user?->email,
            'phone' => $a->user?->phone,
            'city' => $a->city,
            'country' => $a->country,
            'business_registration_number' => $a->business_registration_number,
            'kyc_status' => $a->kyc_status,
            'kyc_document_path' => $a->kyc_id_doc_path,
            'proof_of_address_path' => $a->kyc_address_doc_path,
            'kyc_verified_at' => $a->kyc_status === 'APPROVED' ? $a->updated_at->format('M j, Y') : null,
            'categories' => $a->categories->pluck('name'),
            'average_rating' => $a->average_rating,
            'created_at' => $a->created_at->format('M j, Y'),
        ]);

        return Inertia::render('Admin/KycQueue', [
            'artisans' => $artisans,
            'filterStatus' => $filterStatus,
            'counts' => [
                'pending' => ArtisanProfile::where('kyc_status', 'PENDING')->count(),
                'approved' => ArtisanProfile::where('kyc_status', 'APPROVED')->count(),
                'rejected' => ArtisanProfile::where('kyc_status', 'REJECTED')->count(),
            ],
        ]);
    }

    /**
     * Approve Artisan KYC.
     */
    public function approveKyc(ArtisanProfile $artisan): RedirectResponse
    {
        $artisan->update([
            'kyc_status' => 'APPROVED',
            'is_featured' => true,
        ]);

        return redirect()->back()->with('status', "KYC approved for {$artisan->business_name}. Artisan is now officially verified.");
    }

    /**
     * Reject Artisan KYC.
     */
    public function rejectKyc(Request $request, ArtisanProfile $artisan): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $artisan->update([
            'kyc_status' => 'REJECTED',
            'kyc_rejection_reason' => $validated['reason'] ?? null,
        ]);

        return redirect()->back()->with('status', "KYC submission rejected for {$artisan->business_name}.");
    }

    /**
     * Dispute resolution queue.
     */
    public function disputes(): Response
    {
        $disputes = Dispute::with([
            'booking.client',
            'booking.artisanProfile.user',
            'booking.service',
            'openedByUser',
            'resolvedByAdmin',
        ])
        ->latest()
        ->get()
        ->map(fn($d) => [
            'id' => $d->id,
            'booking_id' => $d->booking_id,
            'booking_reference' => $d->booking->booking_reference,
            'service_title' => $d->booking->service?->title ?? 'Custom Booking',
            'client_name' => $d->booking->client?->name,
            'client_email' => $d->booking->client?->email,
            'artisan_business' => $d->booking->artisanProfile?->business_name,
            'artisan_email' => $d->booking->artisanProfile?->user?->email,
            'total_amount' => $d->booking->total_amount,
            'subtotal_amount' => $d->booking->subtotal_amount,
            'currency' => $d->booking->currency,
            'opened_by' => $d->openedByUser?->name,
            'reason' => $d->reason,
            'description' => $d->description,
            'evidence_urls' => $d->evidence_urls ?? [],
            'status' => $d->status,
            'admin_resolution_notes' => $d->admin_resolution_notes,
            'resolved_by' => $d->resolvedByAdmin?->name,
            'created_at' => $d->created_at->format('M j, Y H:i'),
            'updated_at' => $d->updated_at->format('M j, Y H:i'),
        ]);

        return Inertia::render('Admin/Disputes', [
            'disputes' => $disputes,
        ]);
    }

    /**
     * Arbitrate and resolve an open dispute.
     */
    public function resolveDispute(Request $request, Dispute $dispute): RedirectResponse
    {
        $validated = $request->validate([
            'resolution' => 'required|in:REFUND_CLIENT,RELEASE_ARTISAN,SPLIT',
            'admin_notes' => 'required|string|min:5|max:2000',
        ]);

        $booking = $dispute->booking;

        DB::transaction(function () use ($dispute, $booking, $validated) {
            $adminId = Auth::id();

            if ($validated['resolution'] === 'REFUND_CLIENT') {
                // Refund 100% back to client
                Transaction::create([
                    'booking_id' => $booking->id,
                    'user_id' => $booking->client_id,
                    'type' => 'REFUND',
                    'amount' => $booking->total_amount,
                    'currency' => $booking->currency,
                    'status' => 'SUCCEEDED',
                    'gateway_transaction_id' => 'ref_adm_' . uniqid(),
                ]);

                $booking->update(['status' => 'REFUNDED']);
                $dispute->update([
                    'status' => 'RESOLVED_REFUND',
                    'admin_resolution_notes' => $validated['admin_notes'],
                    'resolved_by_admin_id' => $adminId,
                ]);
            } elseif ($validated['resolution'] === 'RELEASE_ARTISAN') {
                // Escrow release 100% to artisan
                Transaction::create([
                    'booking_id' => $booking->id,
                    'user_id' => $booking->artisanProfile->user_id,
                    'type' => 'ESCROW_RELEASE',
                    'amount' => $booking->subtotal_amount,
                    'currency' => $booking->currency,
                    'status' => 'SUCCEEDED',
                    'gateway_transaction_id' => 'esc_adm_rel_' . uniqid(),
                ]);

                $booking->update([
                    'status' => 'COMPLETED',
                    'completed_at' => now(),
                ]);

                $dispute->update([
                    'status' => 'RESOLVED_RELEASE',
                    'admin_resolution_notes' => $validated['admin_notes'],
                    'resolved_by_admin_id' => $adminId,
                ]);
            } elseif ($validated['resolution'] === 'SPLIT') {
                // 50% refund to client, 50% payout to artisan
                $halfSubtotal = round($booking->subtotal_amount / 2, 2);
                $halfTotal = round($booking->total_amount / 2, 2);

                Transaction::create([
                    'booking_id' => $booking->id,
                    'user_id' => $booking->client_id,
                    'type' => 'REFUND',
                    'amount' => $halfTotal,
                    'currency' => $booking->currency,
                    'status' => 'SUCCEEDED',
                    'gateway_transaction_id' => 'ref_split_' . uniqid(),
                ]);

                Transaction::create([
                    'booking_id' => $booking->id,
                    'user_id' => $booking->artisanProfile->user_id,
                    'type' => 'ESCROW_RELEASE',
                    'amount' => $halfSubtotal,
                    'currency' => $booking->currency,
                    'status' => 'SUCCEEDED',
                    'gateway_transaction_id' => 'esc_split_' . uniqid(),
                ]);

                $booking->update(['status' => 'REFUNDED']);
                $dispute->update([
                    'status' => 'RESOLVED_SPLIT',
                    'admin_resolution_notes' => $validated['admin_notes'],
                    'resolved_by_admin_id' => $adminId,
                ]);
            }
        });

        return redirect()->back()->with('status', 'Dispute arbitrated and financial settlement completed.');
    }

    /**
     * User management directory.
     */
    public function users(Request $request): Response
    {
        $search = $request->query('search');
        $role = $request->query('role');

        $query = User::with(['artisanProfile', 'subscriptions' => fn($q) => $q->where('status', 'ACTIVE')])
            ->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($role && in_array($role, ['CLIENT', 'ARTISAN', 'ADMIN'])) {
            $query->where('role', $role);
        }

        $users = $query->paginate(20)->withQueryString()->through(fn($u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'role' => $u->role,
            'phone' => $u->phone,
            'is_suspended' => (bool) $u->is_suspended,
            'has_active_subscription' => $u->subscriptions->isNotEmpty(),
            'business_name' => $u->artisanProfile?->business_name,
            'kyc_status' => $u->artisanProfile?->kyc_status,
            'created_at' => $u->created_at->format('M j, Y'),
        ]);

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $role,
            ],
        ]);
    }

    /**
     * Toggle user suspension.
     */
    public function toggleUserSuspension(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return redirect()->back()->withErrors(['error' => 'You cannot suspend your own admin account.']);
        }

        $user->update(['is_suspended' => ! $user->is_suspended]);

        $statusStr = $user->is_suspended ? 'suspended' : 're-activated';
        return redirect()->back()->with('status', "User {$user->name} has been {$statusStr}.");
    }

    /**
     * Platform CMS content manager (FAQs & Banners).
     */
    public function cms(): Response
    {
        $contents = CmsContent::orderBy('sort_order', 'asc')
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('Admin/Cms', [
            'contents' => $contents,
        ]);
    }

    /**
     * Create or update CMS entry.
     */
    public function saveCms(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id' => 'nullable|exists:cms_contents,id',
            'type' => 'required|in:FAQ,BANNER,SETTING',
            'key' => 'nullable|string|max:100',
            'title' => 'required|string|max:255',
            'body' => 'nullable|string',
            'link_url' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);

        if (! empty($validated['id'])) {
            $cms = CmsContent::findOrFail($validated['id']);
            $cms->update($validated);
        } else {
            CmsContent::create($validated);
        }

        return redirect()->back()->with('status', 'CMS content saved successfully.');
    }

    /**
     * Delete CMS entry.
     */
    public function deleteCms(CmsContent $cms): RedirectResponse
    {
        $cms->delete();
        return redirect()->back()->with('status', 'CMS item removed.');
    }

    /**
     * Payment Gateway Configuration & Settings Dashboard.
     */
    public function settings(): Response
    {
        $activeGateway = PlatformSetting::getActiveGateway();

        $stripeSecret = PlatformSetting::get('stripe_secret_key') ?: config('services.stripe.secret');
        $paystackSecret = PlatformSetting::get('paystack_secret_key') ?: config('services.paystack.secret_key');
        $flutterwaveSecret = PlatformSetting::get('flutterwave_secret_key') ?: config('services.flutterwave.secret_key');

        $gateways = [
            'stripe' => [
                'enabled' => (bool) PlatformSetting::get('stripe_enabled', true),
                'publishable_key' => PlatformSetting::get('stripe_publishable_key') ?: config('services.stripe.key'),
                'secret_key_configured' => !empty($stripeSecret),
                'secret_key_preview' => $this->maskSecret($stripeSecret),
                'webhook_secret' => PlatformSetting::get('stripe_webhook_secret'),
            ],
            'paystack' => [
                'enabled' => (bool) PlatformSetting::get('paystack_enabled', true),
                'public_key' => PlatformSetting::get('paystack_public_key') ?: config('services.paystack.public_key'),
                'secret_key_configured' => !empty($paystackSecret),
                'secret_key_preview' => $this->maskSecret($paystackSecret),
            ],
            'flutterwave' => [
                'enabled' => (bool) PlatformSetting::get('flutterwave_enabled', true),
                'public_key' => PlatformSetting::get('flutterwave_public_key') ?: config('services.flutterwave.public_key'),
                'secret_key_configured' => !empty($flutterwaveSecret),
                'secret_key_preview' => $this->maskSecret($flutterwaveSecret),
                'encryption_key' => PlatformSetting::get('flutterwave_encryption_key'),
            ],
        ];

        return Inertia::render('Admin/Settings', [
            'activeGateway' => $activeGateway,
            'gateways' => $gateways,
            'enabledGatewaysList' => PlatformSetting::getEnabledGateways(),
        ]);
    }

    /**
     * Update Payment Gateway configuration and Active Gateway selection.
     */
    public function updateGatewaySettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'active_payment_gateway' => 'required|in:STRIPE,PAYSTACK,FLUTTERWAVE',
            'stripe_enabled' => 'nullable|boolean',
            'paystack_enabled' => 'nullable|boolean',
            'flutterwave_enabled' => 'nullable|boolean',
            'stripe_publishable_key' => 'nullable|string|max:255',
            'stripe_secret_key' => 'nullable|string|max:255',
            'stripe_webhook_secret' => 'nullable|string|max:255',
            'paystack_public_key' => 'nullable|string|max:255',
            'paystack_secret_key' => 'nullable|string|max:255',
            'flutterwave_public_key' => 'nullable|string|max:255',
            'flutterwave_secret_key' => 'nullable|string|max:255',
            'flutterwave_encryption_key' => 'nullable|string|max:255',
        ]);

        // Save active gateway selection
        PlatformSetting::set('active_payment_gateway', $validated['active_payment_gateway'], 'payment', 'Primary platform checkout payment gateway');

        // Save enabled status
        PlatformSetting::set('stripe_enabled', $request->boolean('stripe_enabled', true));
        PlatformSetting::set('paystack_enabled', $request->boolean('paystack_enabled', true));
        PlatformSetting::set('flutterwave_enabled', $request->boolean('flutterwave_enabled', true));

        // Save credentials only if provided and not masked
        $keysToSave = [
            'stripe_publishable_key' => false,
            'stripe_secret_key' => true,
            'stripe_webhook_secret' => true,
            'paystack_public_key' => false,
            'paystack_secret_key' => true,
            'flutterwave_public_key' => false,
            'flutterwave_secret_key' => true,
            'flutterwave_encryption_key' => true,
        ];

        foreach ($keysToSave as $k => $isSecret) {
            if (!empty($validated[$k]) && !str_contains($validated[$k], '••••')) {
                PlatformSetting::set($k, trim($validated[$k]), 'payment', null, $isSecret);
            }
        }

        $names = [
            'STRIPE' => 'Stripe Escrow',
            'PAYSTACK' => 'Paystack',
            'FLUTTERWAVE' => 'Flutterwave',
        ];
        $activeName = $names[$validated['active_payment_gateway']] ?? $validated['active_payment_gateway'];

        return redirect()->back()->with('status', "Payment settings updated! Active payment gateway is now set to {$activeName}.");
    }

    protected function maskSecret(?string $value): ?string
    {
        if (empty($value)) return null;
        if (strlen($value) <= 8) return '••••••••';
        return substr($value, 0, 4) . '••••••••' . substr($value, -4);
    }
}
