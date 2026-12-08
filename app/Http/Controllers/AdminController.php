<?php

namespace App\Http\Controllers;

use App\Models\ArtisanProfile;
use App\Models\Booking;
use App\Models\Category;
use App\Models\CmsContent;
use App\Models\Dispute;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\ArtisanKycApprovedNotification;
use App\Notifications\ArtisanKycRejectedNotification;
use App\Services\AffiliateService;
use App\Services\CurrencyService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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

        $totalGmv = Booking::whereIn('status', ['COMPLETED', 'CONFIRMED'])
            ->selectRaw('COALESCE(SUM(COALESCE(base_total_eur, total_amount)), 0) as total_eur')
            ->value('total_eur');
        $totalEscrowHeld = Booking::where('status', 'CONFIRMED')
            ->selectRaw('COALESCE(SUM(COALESCE(base_total_eur, total_amount)), 0) as total_eur')
            ->value('total_eur');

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
            'is_active' => (bool) $a->is_active,
            'is_suspended' => (bool) $a->user?->is_suspended,
            'kyc_document_path' => $a->kyc_id_doc_path,
            'proof_of_address_path' => $a->kyc_address_doc_path,
            'kyc_id_document' => $this->formatKycDocumentMeta($a, $a->kyc_id_doc_path, 'id'),
            'kyc_address_document' => $this->formatKycDocumentMeta($a, $a->kyc_address_doc_path, 'selfie'),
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
     * Stream an Artisan KYC document inline for preview in the browser (image or PDF).
     */
    public function viewKycDocument(ArtisanProfile $artisan, string $type): BinaryFileResponse
    {
        $doc = $this->resolveKycDocument($artisan, $type);

        return response()->file($doc['full_path'], [
            'Content-Type' => $doc['mime'],
            'Content-Disposition' => 'inline; filename="' . $doc['download_name'] . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Force-download an Artisan KYC document.
     */
    public function downloadKycDocument(ArtisanProfile $artisan, string $type): BinaryFileResponse
    {
        $doc = $this->resolveKycDocument($artisan, $type);

        return response()->download($doc['full_path'], $doc['download_name'], [
            'Content-Type' => $doc['mime'],
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Build structured metadata for an Artisan KYC document.
     */
    protected function formatKycDocumentMeta(ArtisanProfile $artisan, ?string $path, string $type): ?array
    {
        if (empty($path)) {
            return null;
        }

        $resolvedPath = $this->findExistingKycPath($path);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return [
            'name' => basename($path),
            'exists' => $resolvedPath !== null,
            'extension' => $ext,
            'is_image' => in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
            'is_pdf' => $ext === 'pdf',
            'view_url' => route('admin.kyc.document.view', ['artisan' => $artisan->id, 'type' => $type]),
            'download_url' => route('admin.kyc.document.download', ['artisan' => $artisan->id, 'type' => $type]),
        ];
    }

    /**
     * Resolve full filesystem path, MIME type, and safe download filename for a KYC document.
     */
    protected function resolveKycDocument(ArtisanProfile $artisan, string $type): array
    {
        $path = match ($type) {
            'id' => $artisan->kyc_id_doc_path,
            'selfie', 'address' => $artisan->kyc_address_doc_path,
            default => abort(404),
        };

        if (empty($path)) {
            abort(404, 'No KYC document has been uploaded.');
        }

        $fullPath = $this->findExistingKycPath($path);
        if (! $fullPath) {
            abort(404, 'KYC document file was not found in storage.');
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mimeMap = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
        ];
        $mime = $mimeMap[$ext] ?? (mime_content_type($fullPath) ?: 'application/octet-stream');

        $slug = Str::slug($artisan->business_name ?: 'artisan');
        $docLabel = $type === 'id' ? 'government-id' : 'selfie-verification';
        $downloadName = $ext ? "{$slug}-{$docLabel}.{$ext}" : "{$slug}-{$docLabel}";

        return [
            'full_path' => $fullPath,
            'mime' => $mime,
            'download_name' => $downloadName,
        ];
    }

    /**
     * Locate an existing KYC file across private local, public, or legacy storage roots.
     */
    protected function findExistingKycPath(string $path): ?string
    {
        if (str_contains($path, '..')) {
            return null;
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->path($path);
            }
        }

        $legacyPath = storage_path('app/' . ltrim($path, '/'));
        if (is_file($legacyPath)) {
            return $legacyPath;
        }

        return null;
    }

    /**
     * Approve Artisan KYC.
     */
    public function approveKyc(ArtisanProfile $artisan): RedirectResponse
    {
        $artisan->loadMissing('user');

        $artisan->update([
            'kyc_status' => 'APPROVED',
            'is_featured' => true,
        ]);

        AffiliateService::handleArtisanQualified($artisan, 'KYC_APPROVED');

        if ($artisan->user) {
            $artisan->user->notify(new ArtisanKycApprovedNotification($artisan));
        }

        return redirect()->back()->with('status', "KYC approved for {$artisan->business_name}. Approval email sent and artisan is now officially verified.");
    }

    /**
     * Reject Artisan KYC.
     */
    public function rejectKyc(Request $request, ArtisanProfile $artisan): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $artisan->loadMissing('user');

        $artisan->update([
            'kyc_status' => 'REJECTED',
            'kyc_rejection_reason' => $validated['reason'] ?? null,
        ]);

        if ($artisan->user) {
            $artisan->user->notify(new ArtisanKycRejectedNotification($artisan, $validated['reason'] ?? null));
        }

        return redirect()->back()->with('status', "KYC submission rejected for {$artisan->business_name} and notification email sent.");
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
                    'artisan_profile_id' => $booking->artisan_profile_id,
                    'type' => 'REFUND',
                    'amount' => $booking->total_amount,
                    'currency' => $booking->currency,
                    'base_amount_eur' => $booking->base_total_eur ?? $booking->total_amount,
                    'status' => 'SUCCEEDED',
                    'gateway_reference' => 'ref_adm_' . uniqid(),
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
                    'artisan_profile_id' => $booking->artisan_profile_id,
                    'type' => 'ESCROW_RELEASE',
                    'amount' => $booking->subtotal_amount,
                    'currency' => $booking->currency,
                    'base_amount_eur' => $booking->base_subtotal_eur ?? $booking->subtotal_amount,
                    'status' => 'SUCCEEDED',
                    'gateway_reference' => 'esc_adm_rel_' . uniqid(),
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
                $halfBaseSubtotal = round(($booking->base_subtotal_eur ?? $booking->subtotal_amount) / 2, 2);
                $halfBaseTotal = round(($booking->base_total_eur ?? $booking->total_amount) / 2, 2);

                Transaction::create([
                    'booking_id' => $booking->id,
                    'artisan_profile_id' => $booking->artisan_profile_id,
                    'type' => 'REFUND',
                    'amount' => $halfTotal,
                    'currency' => $booking->currency,
                    'base_amount_eur' => $halfBaseTotal,
                    'status' => 'SUCCEEDED',
                    'gateway_reference' => 'ref_split_' . uniqid(),
                ]);

                Transaction::create([
                    'booking_id' => $booking->id,
                    'artisan_profile_id' => $booking->artisan_profile_id,
                    'type' => 'ESCROW_RELEASE',
                    'amount' => $halfSubtotal,
                    'currency' => $booking->currency,
                    'base_amount_eur' => $halfBaseSubtotal,
                    'status' => 'SUCCEEDED',
                    'gateway_reference' => 'esc_split_' . uniqid(),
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

        $query = User::with(['artisanProfile', 'adminRole', 'subscriptions' => fn($q) => $q->where('status', 'ACTIVE')])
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

        $users = $query->paginate(20)->withQueryString()->through(function ($u) {
            $activeSub = $u->subscriptions->sortByDesc('id')->first();
            $plan = $activeSub ? (Subscription::PLANS[$activeSub->tier] ?? null) : null;

            return [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role,
                'avatar_url' => $u->avatar_url,
                'admin_role_name' => $u->isAdmin() ? ($u->adminRole?->name ?? 'Super Admin') : null,
                'phone' => $u->phone,
                'is_suspended' => (bool) $u->is_suspended,
                'has_active_subscription' => $u->subscriptions->isNotEmpty(),
                'subscription_tier_name' => $plan['name'] ?? ($u->subscriptions->isNotEmpty() ? $activeSub->tier : 'Free Explorer'),
                'subscription_expires_at' => $activeSub?->current_period_end?->format('M j, Y'),
                'business_name' => $u->artisanProfile?->business_name,
                'kyc_status' => $u->artisanProfile?->kyc_status,
                'is_directory_visible' => $u->artisanProfile ? (bool) $u->artisanProfile->is_active : null,
                'created_at' => $u->created_at->format('M j, Y'),
            ];
        });

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $role,
            ],
        ]);
    }

    /**
     * Individual user inspection page (profile, subscriptions & expiration, transactions, bookings, KYC).
     */
    public function showUser(User $user): Response
    {
        $user->load(['artisanProfile.categories']);

        $subscriptions = $user->subscriptions()
            ->latest()
            ->get()
            ->map(function (Subscription $sub) {
                $plan = Subscription::PLANS[$sub->tier] ?? null;
                $planPrice = $plan
                    ? ($sub->plan_interval === 'ANNUAL' ? $plan['eur_annual'] : $plan['eur_monthly'])
                    : null;

                $expiresAt = $sub->current_period_end;
                $daysRemaining = $expiresAt
                    ? (int) now()->startOfDay()->diffInDays($expiresAt->copy()->startOfDay(), false)
                    : null;

                return [
                    'id' => $sub->id,
                    'tier' => $sub->tier,
                    'tier_name' => $plan['name'] ?? $sub->tier,
                    'plan_interval' => $sub->plan_interval,
                    'status' => $sub->status,
                    'gateway' => $sub->gateway ?? 'STRIPE',
                    'stripe_subscription_id' => $sub->stripe_subscription_id,
                    'plan_price_eur' => $planPrice !== null ? (float) $planPrice : null,
                    'monthly_equivalent_eur' => $sub->monthlyEquivalentEur(),
                    'current_period_start' => $sub->current_period_start?->format('M j, Y H:i'),
                    'current_period_end' => $expiresAt?->format('M j, Y H:i'),
                    'current_period_end_date' => $expiresAt?->format('M j, Y'),
                    'current_period_end_human' => $expiresAt?->diffForHumans(),
                    'days_remaining' => $daysRemaining,
                    'is_expired' => $expiresAt ? $expiresAt->isPast() : false,
                    'trial_ends_at' => $sub->trial_ends_at?->format('M j, Y'),
                    'canceled_at' => $sub->canceled_at?->format('M j, Y H:i'),
                    'created_at' => $sub->created_at->format('M j, Y H:i'),
                ];
            })
            ->values();

        $activeSub = $user->activeSubscription();
        $activeSubFormatted = $activeSub
            ? $subscriptions->firstWhere('id', $activeSub->id)
            : null;

        $artisanProfile = $user->artisanProfile;

        $bookings = Booking::with(['client:id,name,email', 'artisanProfile:id,business_name,slug', 'service:id,title'])
            ->where(function ($q) use ($user, $artisanProfile) {
                $q->where('client_id', $user->id);
                if ($artisanProfile) {
                    $q->orWhere('artisan_profile_id', $artisanProfile->id);
                }
            })
            ->latest()
            ->limit(30)
            ->get();

        $bookingIds = Booking::where('client_id', $user->id)
            ->when($artisanProfile, fn($q) => $q->orWhere('artisan_profile_id', $artisanProfile->id))
            ->pluck('id');

        $transactions = Transaction::with([
            'booking:id,booking_reference,client_id,artisan_profile_id,service_id',
            'booking.service:id,title',
            'booking.client:id,name',
            'booking.artisanProfile:id,business_name',
            'artisanProfile:id,business_name',
        ])
            ->where(function ($q) use ($bookingIds, $artisanProfile) {
                if ($bookingIds->isNotEmpty()) {
                    $q->whereIn('booking_id', $bookingIds);
                }
                if ($artisanProfile) {
                    $q->orWhere('artisan_profile_id', $artisanProfile->id);
                }
                if ($bookingIds->isEmpty() && ! $artisanProfile) {
                    $q->whereRaw('1 = 0');
                }
            })
            ->latest()
            ->limit(50)
            ->get()
            ->map(function (Transaction $t) use ($user) {
                $booking = $t->booking;
                $counterparty = null;
                if ($booking) {
                    $counterparty = $booking->client_id === $user->id
                        ? ($booking->artisanProfile?->business_name ?? 'Artisan')
                        : ($booking->client?->name ?? 'Client');
                }

                return [
                    'id' => $t->id,
                    'type' => $t->type,
                    'amount' => (int) $t->amount,
                    'currency' => $t->currency ?? 'EUR',
                    'status' => $t->status,
                    'gateway' => $t->gateway ?? 'STRIPE',
                    'gateway_reference' => $t->gateway_reference ?: $t->stripe_payment_intent_id ?: $t->stripe_transfer_id,
                    'booking_reference' => $booking?->booking_reference,
                    'service_title' => $booking?->service?->title,
                    'counterparty' => $counterparty,
                    'created_at' => $t->created_at->format('M j, Y H:i'),
                ];
            })
            ->values();

        $formattedBookings = $bookings->map(function (Booking $b) use ($user) {
            $isClient = $b->client_id === $user->id;

            return [
                'id' => $b->id,
                'reference' => $b->booking_reference,
                'role_in_booking' => $isClient ? 'Client' : 'Artisan',
                'counterparty' => $isClient
                    ? ($b->artisanProfile?->business_name ?? 'Artisan')
                    : ($b->client?->name ?? 'Client'),
                'service_title' => $b->service?->title ?? 'Custom Booking',
                'total_amount' => (int) $b->total_amount,
                'platform_fee_amount' => (int) $b->platform_fee_amount,
                'currency' => $b->currency ?? 'EUR',
                'status' => $b->status,
                'scheduled_start_at' => $b->scheduled_start_at?->format('M j, Y H:i'),
                'completed_at' => $b->completed_at?->format('M j, Y H:i'),
                'created_at' => $b->created_at->format('M j, Y'),
            ];
        })->values();

        $totalSpentEur = (int) Booking::where('client_id', $user->id)
            ->whereNotIn('status', ['CANCELED', 'REFUNDED'])
            ->sum('total_amount');

        $totalEarnedEur = $artisanProfile
            ? (int) Transaction::where('artisan_profile_id', $artisanProfile->id)
                ->whereIn('type', ['ESCROW_RELEASE', 'PAYOUT'])
                ->where('status', 'SUCCEEDED')
                ->sum('amount')
            : 0;

        return Inertia::render('Admin/UserShow', [
            'user' => [
                'id' => $user->id,
                'uuid' => $user->uuid,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'avatar_url' => $user->avatar_url,
                'preferred_currency' => $user->preferred_currency ?? 'EUR',
                'preferred_locale' => $user->preferred_locale,
                'oauth_provider' => $user->oauth_provider,
                'email_verified_at' => $user->email_verified_at?->format('M j, Y H:i'),
                'is_suspended' => (bool) $user->is_suspended,
                'created_at' => $user->created_at->format('M j, Y H:i'),
                'created_at_human' => $user->created_at->diffForHumans(),
                'artisan_profile' => $artisanProfile ? [
                    'id' => $artisanProfile->id,
                    'business_name' => $artisanProfile->business_name,
                    'slug' => $artisanProfile->slug,
                    'city' => $artisanProfile->city,
                    'country' => $artisanProfile->country,
                    'business_registration_number' => $artisanProfile->business_registration_number,
                    'kyc_status' => $artisanProfile->kyc_status,
                    'is_active' => (bool) $artisanProfile->is_active,
                    'kyc_rejection_reason' => $artisanProfile->kyc_rejection_reason,
                    'average_rating' => $artisanProfile->average_rating,
                    'categories' => $artisanProfile->categories->pluck('name')->values(),
                    'kyc_id_document' => $this->formatKycDocumentMeta($artisanProfile, $artisanProfile->kyc_id_doc_path, 'id'),
                    'kyc_address_document' => $this->formatKycDocumentMeta($artisanProfile, $artisanProfile->kyc_address_doc_path, 'selfie'),
                ] : null,
            ],
            'activeSubscription' => $activeSubFormatted,
            'subscriptions' => $subscriptions,
            'transactions' => $transactions,
            'bookings' => $formattedBookings,
            'stats' => [
                'total_spent_eur' => $totalSpentEur,
                'total_earned_eur' => $totalEarnedEur,
                'bookings_count' => $formattedBookings->count(),
                'transactions_count' => $transactions->count(),
                'subscriptions_count' => $subscriptions->count(),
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
     * Impersonate a non-admin user account while retaining the admin's return session.
     */
    public function impersonateUser(Request $request, User $user): RedirectResponse
    {
        $admin = $request->user();
        if (! $admin || ! $admin->isAdmin() || $admin->is_suspended) {
            abort(403, 'Unauthorized access.');
        }

        if ($request->session()->has('impersonator_id')) {
            return redirect()->back()->withErrors(['error' => 'Exit the current impersonation session before impersonating another user.']);
        }

        if ($user->id === $admin->id) {
            return redirect()->back()->withErrors(['error' => 'You cannot impersonate your own admin account.']);
        }

        if ($user->isAdmin()) {
            return redirect()->back()->withErrors(['error' => 'Administrator accounts cannot be impersonated.']);
        }

        $request->session()->put([
            'impersonator_id' => $admin->id,
            'impersonator_name' => $admin->name,
            'impersonator_return_url' => route('admin.users.show', $user->id),
        ]);

        Log::info('Admin user impersonation started', [
            'admin_id' => $admin->id,
            'target_user_id' => $user->id,
            'target_role' => $user->role,
            'ip' => $request->ip(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        $destination = match (true) {
            $user->role === 'AFFILIATE' => route('affiliate.dashboard'),
            $user->isArtisan() => route('artisan.dashboard'),
            default => route('dashboard'),
        };

        return redirect()->to($destination)->with('status', __('You are now impersonating :name.', ['name' => $user->name]));
    }

    /**
     * Exit active impersonation and restore the original admin session.
     */
    public function stopImpersonation(Request $request): RedirectResponse
    {
        $impersonatorId = $request->session()->get('impersonator_id');
        if (! $impersonatorId) {
            return redirect()->route('dashboard');
        }

        $returnUrl = $request->session()->get('impersonator_return_url');
        $targetUser = $request->user();

        $admin = User::with('adminRole')->find($impersonatorId);
        if (
            ! $admin
            || ! $admin->isAdmin()
            || $admin->is_suspended
            || ($admin->admin_role_id !== null && (! $admin->adminRole || ! $admin->adminRole->is_active))
        ) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => __('Your admin session is no longer active.'),
            ]);
        }

        $request->session()->forget(['impersonator_id', 'impersonator_name', 'impersonator_return_url']);

        Log::info('Admin user impersonation stopped', [
            'admin_id' => $admin->id,
            'target_user_id' => $targetUser?->id,
            'ip' => $request->ip(),
        ]);

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->to($returnUrl ?: route('admin.users'))
            ->with('status', __('Returned to your Admin account.'));
    }

    /**
     * Allow or disallow an artisan profile from appearing in the Explore Directory.
     */
    public function toggleArtisanDirectoryVisibility(ArtisanProfile $artisan): RedirectResponse
    {
        $artisan->update(['is_active' => ! $artisan->is_active]);

        $statusStr = $artisan->is_active
            ? "is now allowed to appear in the Explore Directory."
            : "has been hidden from the Explore Directory.";

        return redirect()->back()->with('status', "Storefront {$artisan->business_name} {$statusStr}");
    }

    /**
     * Allow or disallow a user's artisan profile from appearing in the Explore Directory.
     */
    public function toggleUserDirectoryVisibility(User $user): RedirectResponse
    {
        $artisan = $user->artisanProfile;

        if (! $artisan) {
            return redirect()->back()->withErrors(['error' => 'This user does not have an artisan storefront profile.']);
        }

        return $this->toggleArtisanDirectoryVisibility($artisan);
    }

    /**
     * Manually update or grant a user's membership subscription tier.
     */
    public function updateUserSubscription(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'tier' => ['required', Rule::in([
                Subscription::TIER_FREE_ACCESS,
                Subscription::TIER_STANDARD_VENDOR,
                Subscription::TIER_PRO_BUSINESS,
            ])],
            'plan_interval' => ['nullable', Rule::in(['MONTHLY', 'ANNUAL'])],
            'duration_preset' => ['nullable', Rule::in(['1_MONTH', '3_MONTHS', '1_YEAR', 'LIFETIME', 'CUSTOM'])],
            'custom_expires_at' => ['nullable', 'required_if:duration_preset,CUSTOM', 'date', 'after:now'],
        ]);

        $tier = $validated['tier'];
        $interval = $validated['plan_interval'] ?? 'MONTHLY';
        $preset = $validated['duration_preset'] ?? ($interval === 'ANNUAL' ? '1_YEAR' : '1_MONTH');

        DB::transaction(function () use ($user, $tier, $interval, $preset, $validated) {
            // Supersede any existing active subscriptions so old periods / billing tokens stop
            $user->subscriptions()
                ->where('status', 'ACTIVE')
                ->update([
                    'status' => 'CANCELED',
                    'canceled_at' => now(),
                ]);

            if ($tier !== Subscription::TIER_FREE_ACCESS) {
                $periodEnd = match ($preset) {
                    '3_MONTHS' => now()->addMonths(3),
                    '1_YEAR' => now()->addYear(),
                    'LIFETIME' => null,
                    'CUSTOM' => Carbon::parse($validated['custom_expires_at'])->endOfDay(),
                    default => now()->addMonth(),
                };

                Subscription::create([
                    'user_id' => $user->id,
                    'tier' => $tier,
                    'region' => 'EUR',
                    'gateway' => 'ADMIN_GRANT',
                    'stripe_subscription_id' => 'adm_' . Str::lower(Str::random(14)),
                    'stripe_price_id' => strtolower($tier) . '_' . strtolower($interval) . '_admin',
                    'plan_interval' => $interval,
                    'status' => 'ACTIVE',
                    'current_period_start' => now(),
                    'current_period_end' => $periodEnd,
                    'next_charge_amount' => null,
                ]);
            }

            if ($user->artisanProfile) {
                $user->artisanProfile->update([
                    'is_featured' => $tier === Subscription::TIER_PRO_BUSINESS,
                ]);
            }
        });

        Log::info('Admin updated user membership tier', [
            'admin_id' => Auth::id(),
            'target_user_id' => $user->id,
            'tier' => $tier,
            'interval' => $interval,
            'duration_preset' => $preset,
        ]);

        $planName = Subscription::PLANS[$tier]['name'] ?? $tier;
        return redirect()->back()->with('status', "{$user->name}'s membership updated to {$planName}.");
    }

    /**
     * Artisan service categories manager (CRUD).
     */
    public function categories(): Response
    {
        $categories = Category::withCount('services')
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get()
            ->map(fn(Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'tagline' => $c->tagline,
                'icon' => $c->icon,
                'description' => $c->description,
                'sort_order' => (int) $c->sort_order,
                'starting_price' => (int) $c->starting_price,
                'is_active' => (bool) $c->is_active,
                'services_count' => (int) $c->services_count,
                'created_at' => $c->created_at?->format('M j, Y'),
            ])
            ->values();

        return Inertia::render('Admin/Categories', [
            'categories' => $categories,
        ]);
    }

    /**
     * Create a new artisan service category.
     */
    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $this->validateCategoryData($request);
        $category = Category::create($data);

        return redirect()->back()->with('status', "Category '{$category->name}' created.");
    }

    /**
     * Update an existing artisan service category.
     */
    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validateCategoryData($request, $category);
        $category->update($data);

        return redirect()->back()->with('status', "Category '{$category->name}' updated.");
    }

    /**
     * Toggle active visibility for a category.
     */
    public function toggleCategoryStatus(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);
        $state = $category->is_active ? 'activated' : 'hidden';

        return redirect()->back()->with('status', "Category '{$category->name}' {$state}.");
    }

    /**
     * Delete an artisan service category.
     */
    public function deleteCategory(Category $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete();

        return redirect()->back()->with('status', "Category '{$name}' deleted.");
    }

    /**
     * Shared category validation & unique slug normalization.
     */
    protected function validateCategoryData(Request $request, ?Category $existing = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => [
                'nullable',
                'string',
                'max:120',
                Rule::unique('categories', 'slug')->ignore($existing?->id),
            ],
            'tagline' => ['nullable', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'starting_price' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['boolean'],
        ]);

        $rawSlug = trim((string) ($validated['slug'] ?? ''));
        $baseSlug = Str::slug($rawSlug !== '' ? $rawSlug : $validated['name']);
        if ($baseSlug === '') {
            $baseSlug = 'category-' . Str::random(5);
        }

        $slug = $baseSlug;
        $counter = 2;
        while (
            Category::where('slug', $slug)
                ->when($existing, fn($q) => $q->where('id', '!=', $existing->id))
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return [
            'name' => trim($validated['name']),
            'slug' => $slug,
            'tagline' => ! empty($validated['tagline']) ? trim($validated['tagline']) : null,
            'icon' => ! empty($validated['icon']) ? trim($validated['icon']) : 'Sparkles',
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'starting_price' => (int) ($validated['starting_price'] ?? 25),
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ];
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
            'contactSettings' => PlatformSetting::getContactAndSocialSettings(),
        ]);
    }

    /**
     * Save editable Contact Support, WhatsApp & Social Media settings from Admin CMS.
     */
    public function updateContactSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'support_email' => 'required|email|max:191',
            'whatsapp_direct_contact' => 'nullable|string|max:255',
            'whatsapp_channel_url' => 'nullable|url|max:500',
            'support_hours' => 'nullable|string|max:150',
            'social_instagram' => 'nullable|url|max:500',
            'social_facebook' => 'nullable|url|max:500',
            'social_x' => 'nullable|url|max:500',
            'social_tiktok' => 'nullable|url|max:500',
            'social_youtube' => 'nullable|url|max:500',
            'social_linkedin' => 'nullable|url|max:500',
        ]);

        foreach (array_keys(PlatformSetting::CONTACT_SETTING_DEFAULTS) as $key) {
            PlatformSetting::set(
                $key,
                trim((string) ($validated[$key] ?? '')),
                'contact',
                'Public support contact & social channel configuration'
            );
        }

        return redirect()->back()->with('status', __('Contact support & social links updated!'));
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

        $stripeWebhook = PlatformSetting::get('stripe_webhook_secret') ?: config('services.stripe.webhook_secret');
        $flutterwaveWebhookHash = PlatformSetting::get('flutterwave_webhook_hash') ?: config('services.flutterwave.webhook_hash');

        $gateways = [
            'stripe' => [
                'enabled' => (bool) PlatformSetting::get('stripe_enabled', true),
                'currencies' => PlatformSetting::getGatewayCurrencies('STRIPE'),
                'publishable_key' => PlatformSetting::get('stripe_publishable_key') ?: config('services.stripe.key'),
                'secret_key_configured' => !empty($stripeSecret),
                'secret_key_preview' => $this->maskSecret($stripeSecret),
                'webhook_secret' => $this->maskSecret($stripeWebhook),
                'webhook_url' => route('webhooks.stripe'),
            ],
            'paystack' => [
                'enabled' => (bool) PlatformSetting::get('paystack_enabled', true),
                'currencies' => PlatformSetting::getGatewayCurrencies('PAYSTACK'),
                'public_key' => PlatformSetting::get('paystack_public_key') ?: config('services.paystack.public_key'),
                'secret_key_configured' => !empty($paystackSecret),
                'secret_key_preview' => $this->maskSecret($paystackSecret),
                'webhook_url' => route('webhooks.paystack'),
            ],
            'flutterwave' => [
                'enabled' => (bool) PlatformSetting::get('flutterwave_enabled', true),
                'currencies' => PlatformSetting::getGatewayCurrencies('FLUTTERWAVE'),
                'public_key' => PlatformSetting::get('flutterwave_public_key') ?: config('services.flutterwave.public_key'),
                'secret_key_configured' => !empty($flutterwaveSecret),
                'secret_key_preview' => $this->maskSecret($flutterwaveSecret),
                'encryption_key' => PlatformSetting::get('flutterwave_encryption_key'),
                'webhook_hash' => $this->maskSecret($flutterwaveWebhookHash),
                'webhook_url' => route('webhooks.flutterwave'),
            ],
        ];

        return Inertia::render('Admin/Settings', [
            'activeGateway' => $activeGateway,
            'gateways' => $gateways,
            'enabledGatewaysList' => PlatformSetting::getEnabledGateways(),
            'clientBookingFeePercent' => PlatformSetting::getClientBookingFeePercent(),
            'physicalStoreFeePercent' => PlatformSetting::getPhysicalStoreFeePercent(),
            'eurToNgnRate' => PlatformSetting::getEurToNgnRate(),
        ]);
    }

    /**
     * Check current live market EUR <-> NGN rate via free public FX APIs.
     */
    public function fetchLiveEurNgnRate(): JsonResponse
    {
        try {
            $live = CurrencyService::fetchLiveEurToNgnRate();

            return response()->json([
                'success' => true,
                ...$live,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => __('Unable to fetch the live EUR/NGN exchange rate right now. Please try again shortly.'),
            ], 502);
        }
    }

    /**
     * Update Payment Gateway configuration and Active Gateway selection.
     */
    public function updateGatewaySettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'active_payment_gateway' => 'required|in:STRIPE,PAYSTACK,FLUTTERWAVE',
            'client_booking_fee_percent' => 'nullable|numeric|min:0|max:50',
            'physical_store_fee_percent' => 'nullable|numeric|min:0|max:50',
            'eur_to_ngn_rate' => 'nullable|numeric|min:1|max:1000000',
            'stripe_enabled' => 'nullable|boolean',
            'paystack_enabled' => 'nullable|boolean',
            'flutterwave_enabled' => 'nullable|boolean',
            'stripe_currencies' => 'nullable|array|min:1',
            'stripe_currencies.*' => 'in:EUR,NGN',
            'paystack_currencies' => 'nullable|array|min:1',
            'paystack_currencies.*' => 'in:EUR,NGN',
            'flutterwave_currencies' => 'nullable|array|min:1',
            'flutterwave_currencies.*' => 'in:EUR,NGN',
            'stripe_publishable_key' => 'nullable|string|max:255',
            'stripe_secret_key' => 'nullable|string|max:255',
            'stripe_webhook_secret' => 'nullable|string|max:255',
            'paystack_public_key' => 'nullable|string|max:255',
            'paystack_secret_key' => 'nullable|string|max:255',
            'flutterwave_public_key' => 'nullable|string|max:255',
            'flutterwave_secret_key' => 'nullable|string|max:255',
            'flutterwave_encryption_key' => 'nullable|string|max:255',
            'flutterwave_webhook_hash' => 'nullable|string|max:255',
        ]);

        // Save active gateway selection & client booking fee
        PlatformSetting::set('active_payment_gateway', $validated['active_payment_gateway'], 'payment', 'Primary platform checkout payment gateway');

        if (array_key_exists('client_booking_fee_percent', $validated) && $validated['client_booking_fee_percent'] !== null) {
            PlatformSetting::set(
                'client_booking_fee_percent',
                (string) $validated['client_booking_fee_percent'],
                'pricing',
                'Platform booking protection fee percentage for Free Access clients'
            );
        }

        if (array_key_exists('physical_store_fee_percent', $validated) && $validated['physical_store_fee_percent'] !== null) {
            PlatformSetting::set(
                'physical_store_fee_percent',
                (string) $validated['physical_store_fee_percent'],
                'pricing',
                'Platform protection fee percentage for Physical Store & Food Shop orders'
            );
        }

        if (array_key_exists('eur_to_ngn_rate', $validated) && $validated['eur_to_ngn_rate'] !== null) {
            PlatformSetting::set(
                'eur_to_ngn_rate',
                (string) round((float) $validated['eur_to_ngn_rate'], 4),
                'currency',
                'Admin-configured exchange rate from 1 EUR to NGN'
            );
        }

        // Save enabled status
        PlatformSetting::set('stripe_enabled', $request->boolean('stripe_enabled', true));
        PlatformSetting::set('paystack_enabled', $request->boolean('paystack_enabled', true));
        PlatformSetting::set('flutterwave_enabled', $request->boolean('flutterwave_enabled', true));

        // Save allowed checkout currencies per gateway
        foreach (['stripe', 'paystack', 'flutterwave'] as $gwKey) {
            $param = "{$gwKey}_currencies";
            if (! empty($validated[$param]) && is_array($validated[$param])) {
                $clean = collect($validated[$param])
                    ->map(fn ($c) => strtoupper((string) $c))
                    ->filter(fn ($c) => in_array($c, ['EUR', 'NGN'], true))
                    ->unique()
                    ->values()
                    ->implode(',');
                if ($clean !== '') {
                    PlatformSetting::set($param, $clean, 'currency', "Supported checkout currencies for {$gwKey}");
                }
            }
        }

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
            'flutterwave_webhook_hash' => true,
        ];

        foreach ($keysToSave as $k => $isSecret) {
            if (!empty($validated[$k]) && !str_contains($validated[$k], '••••')) {
                PlatformSetting::set($k, trim($validated[$k]), 'payment', null, $isSecret);
            }
        }

        $names = [
            'STRIPE' => 'Stripe Connect',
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
