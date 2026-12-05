<?php

namespace App\Http\Controllers;

use App\Models\Affiliate;
use App\Models\AffiliateReferral;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class AdminAffiliateController extends Controller
{
    /**
     * Admin Affiliate Partners, EUR Commission Pricing & Referrals Console.
     */
    public function index(): Response
    {
        $affiliates = Affiliate::with([
            'user:id,name,email,phone,role,is_suspended',
            'referrals:id,affiliate_id,referred_role,status,commission_amount_eur',
        ])
            ->latest()
            ->get()
            ->map(function (Affiliate $a) {
                $refs = $a->referrals;

                return [
                    'id' => $a->id,
                    'user_id' => $a->user_id,
                    'name' => $a->user?->name ?? 'Affiliate',
                    'email' => $a->user?->email ?? '',
                    'phone' => $a->user?->phone,
                    'user_role' => $a->user?->role ?? 'AFFILIATE',
                    'code' => $a->code,
                    'invite_url' => url('/affiliate/' . $a->code),
                    'client_commission_eur' => $a->client_commission_eur !== null ? number_format((float) $a->client_commission_eur, 2, '.', '') : null,
                    'artisan_commission_eur' => $a->artisan_commission_eur !== null ? number_format((float) $a->artisan_commission_eur, 2, '.', '') : null,
                    'effective_client_commission_eur' => number_format($a->effectiveClientCommissionEur(), 2, '.', ''),
                    'effective_artisan_commission_eur' => number_format($a->effectiveArtisanCommissionEur(), 2, '.', ''),
                    'clicks_count' => (int) $a->clicks_count,
                    'total_referrals' => $refs->count(),
                    'client_referrals' => $refs->where('referred_role', 'CLIENT')->count(),
                    'artisan_referrals' => $refs->where('referred_role', 'ARTISAN')->count(),
                    'pending_earnings_eur' => number_format((float) $refs->where('status', 'PENDING')->sum('commission_amount_eur'), 2, '.', ''),
                    'approved_earnings_eur' => number_format((float) $refs->where('status', 'APPROVED')->sum('commission_amount_eur'), 2, '.', ''),
                    'paid_earnings_eur' => number_format((float) $refs->where('status', 'PAID')->sum('commission_amount_eur'), 2, '.', ''),
                    'is_active' => (bool) $a->is_active,
                    'notes' => $a->notes,
                    'created_at' => $a->created_at?->format('M j, Y'),
                ];
            })
            ->values();

        $referrals = AffiliateReferral::with([
            'affiliate:id,user_id,code',
            'affiliate.user:id,name',
            'referredUser:id,name,email,role',
        ])
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (AffiliateReferral $r) => [
                'id' => $r->id,
                'affiliate_name' => $r->affiliate?->user?->name ?? 'Affiliate',
                'affiliate_code' => $r->affiliate?->code ?? '',
                'referred_user_id' => $r->referred_user_id,
                'referred_name' => $r->referredUser?->name ?? 'Member',
                'referred_email' => $r->referredUser?->email ?? '',
                'referred_role' => $r->referred_role,
                'status' => $r->status,
                'commission_amount_eur' => number_format((float) $r->commission_amount_eur, 2, '.', ''),
                'conversion_trigger' => $r->conversion_trigger,
                'approved_at' => $r->approved_at?->format('M j, Y H:i'),
                'paid_at' => $r->paid_at?->format('M j, Y H:i'),
                'created_at' => $r->created_at->format('M j, Y H:i'),
            ])
            ->values();

        $promotableUsers = User::whereDoesntHave('affiliate')
            ->whereIn('role', ['CLIENT', 'ARTISAN'])
            ->orderBy('name')
            ->limit(200)
            ->get(['id', 'name', 'email', 'role']);

        return Inertia::render('Admin/Affiliates', [
            'affiliates' => $affiliates,
            'referrals' => $referrals,
            'promotableUsers' => $promotableUsers,
            'settings' => [
                'default_client_commission_eur' => number_format(Affiliate::defaultClientCommissionEur(), 2, '.', ''),
                'default_artisan_commission_eur' => number_format(Affiliate::defaultArtisanCommissionEur(), 2, '.', ''),
            ],
        ]);
    }

    /**
     * Save global default EUR reward prices set by Admin.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'default_client_commission_eur' => ['required', 'numeric', 'min:0', 'max:10000'],
            'default_artisan_commission_eur' => ['required', 'numeric', 'min:0', 'max:10000'],
        ]);

        PlatformSetting::set(
            'affiliate_default_client_commission_eur',
            number_format((float) $validated['default_client_commission_eur'], 2, '.', ''),
            'affiliate',
            'Default EUR commission per verified invited Client'
        );

        PlatformSetting::set(
            'affiliate_default_artisan_commission_eur',
            number_format((float) $validated['default_artisan_commission_eur'], 2, '.', ''),
            'affiliate',
            'Default EUR commission per qualified invited Artisan'
        );

        return redirect()->back()->with('status', 'Global affiliate commission prices updated.');
    }

    /**
     * Create a new Affiliate account or promote an existing User to Affiliate.
     */
    public function store(Request $request): RedirectResponse
    {
        $mode = $request->input('mode', 'new');

        if ($mode === 'promote') {
            $validated = $request->validate([
                'user_id' => ['required', 'integer', 'exists:users,id', 'unique:affiliates,user_id'],
                'code' => ['nullable', 'alpha_dash', 'min:3', 'max:60', 'unique:affiliates,code'],
                'client_commission_eur' => ['nullable', 'numeric', 'min:0', 'max:10000'],
                'artisan_commission_eur' => ['nullable', 'numeric', 'min:0', 'max:10000'],
                'notes' => ['nullable', 'string', 'max:1000'],
                'is_active' => ['boolean'],
            ]);

            $targetUser = User::findOrFail($validated['user_id']);
            if ($targetUser->isAdmin()) {
                return redirect()->back()->withErrors(['user_id' => 'Admin accounts cannot be promoted to affiliate.']);
            }

            $code = $this->resolveUniqueCode($validated['code'] ?? null, $targetUser->name);

            Affiliate::create([
                'user_id' => $targetUser->id,
                'code' => $code,
                'client_commission_eur' => $validated['client_commission_eur'] ?? null,
                'artisan_commission_eur' => $validated['artisan_commission_eur'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            ]);

            return redirect()->back()->with('status', "{$targetUser->name} promoted to Affiliate (/affiliate/{$code}).");
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:191', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', Password::defaults()],
            'code' => ['nullable', 'alpha_dash', 'min:3', 'max:60', 'unique:affiliates,code'],
            'client_commission_eur' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'artisan_commission_eur' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ]);

        $code = $this->resolveUniqueCode($validated['code'] ?? null, $validated['name']);

        DB::transaction(function () use ($validated, $code) {
            $user = User::create([
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'phone' => ! empty($validated['phone']) ? trim($validated['phone']) : null,
                'password' => Hash::make($validated['password']),
                'role' => 'AFFILIATE',
                'email_verified_at' => now(),
                'preferred_currency' => 'EUR',
            ]);

            Affiliate::create([
                'user_id' => $user->id,
                'code' => $code,
                'client_commission_eur' => $validated['client_commission_eur'] ?? null,
                'artisan_commission_eur' => $validated['artisan_commission_eur'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            ]);
        });

        return redirect()->back()->with('status', "Affiliate account created (/affiliate/{$code}).");
    }

    /**
     * Update an existing Affiliate profile & custom commission prices.
     */
    public function update(Request $request, Affiliate $affiliate): RedirectResponse
    {
        $user = $affiliate->user;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:191',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', Password::defaults()],
            'code' => [
                'required',
                'alpha_dash',
                'min:3',
                'max:60',
                Rule::unique('affiliates', 'code')->ignore($affiliate->id),
            ],
            'client_commission_eur' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'artisan_commission_eur' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ]);

        DB::transaction(function () use ($user, $affiliate, $validated) {
            $userData = [
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'phone' => ! empty($validated['phone']) ? trim($validated['phone']) : null,
            ];

            if (! empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }

            $user->update($userData);

            $affiliate->update([
                'code' => strtolower(trim($validated['code'])),
                'client_commission_eur' => $validated['client_commission_eur'] ?? null,
                'artisan_commission_eur' => $validated['artisan_commission_eur'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            ]);
        });

        return redirect()->back()->with('status', "Affiliate '{$affiliate->user->name}' updated.");
    }

    /**
     * Enable or pause an affiliate partner.
     */
    public function toggle(Affiliate $affiliate): RedirectResponse
    {
        $affiliate->update(['is_active' => ! $affiliate->is_active]);
        $state = $affiliate->is_active ? 'activated' : 'paused';

        return redirect()->back()->with('status', "Affiliate '{$affiliate->code}' {$state}.");
    }

    /**
     * Mark a single approved referral commission as Paid.
     */
    public function markReferralPaid(AffiliateReferral $referral): RedirectResponse
    {
        if ($referral->status !== AffiliateReferral::STATUS_APPROVED) {
            return redirect()->back()->withErrors(['error' => 'Only approved commissions can be marked as paid.']);
        }

        $referral->update([
            'status' => AffiliateReferral::STATUS_PAID,
            'paid_at' => now(),
        ]);

        return redirect()->back()->with('status', 'Referral commission marked as paid.');
    }

    /**
     * Batch-settle all Approved commissions for an Affiliate as Paid.
     */
    public function settleApproved(Affiliate $affiliate): RedirectResponse
    {
        $approvedQuery = $affiliate->referrals()->where('status', AffiliateReferral::STATUS_APPROVED);
        $total = (float) $approvedQuery->sum('commission_amount_eur');
        $count = $approvedQuery->count();

        if ($count === 0) {
            return redirect()->back()->withErrors(['error' => 'No approved commissions awaiting payout for this affiliate.']);
        }

        $approvedQuery->update([
            'status' => AffiliateReferral::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $formatted = number_format($total, 2, '.', '');

        return redirect()->back()->with('status', "Settled {$count} referral(s) (€{$formatted}) for {$affiliate->user->name}.");
    }

    protected function resolveUniqueCode(?string $requestedCode, string $fallbackName): string
    {
        $base = Str::slug(trim((string) $requestedCode) !== '' ? $requestedCode : $fallbackName);
        if (strlen($base) < 3) {
            $base = 'partner-' . Str::lower(Str::random(4));
        }

        $code = $base;
        $counter = 2;

        while (Affiliate::whereRaw('LOWER(code) = ?', [strtolower($code)])->exists()) {
            $code = "{$base}-{$counter}";
            $counter++;
        }

        return $code;
    }
}
