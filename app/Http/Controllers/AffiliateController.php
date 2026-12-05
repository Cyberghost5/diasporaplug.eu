<?php

namespace App\Http\Controllers;

use App\Services\AffiliateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AffiliateController extends Controller
{
    /**
     * Public invite link handler: /affiliate/{code}.
     * Tracks click, sets 30-day attribution cookie/session, and redirects to signup.
     */
    public function track(Request $request, string $code): RedirectResponse
    {
        AffiliateService::trackVisit($code, $request);

        $role = $request->query('role');
        $params = in_array($role, ['CLIENT', 'ARTISAN'], true) ? ['role' => $role] : [];

        return redirect()->route('register', $params);
    }

    /**
     * Private Affiliate Partner portal: /affiliate.
     */
    public function dashboard(): Response
    {
        $user = Auth::user();
        $affiliate = $user?->affiliate;

        if (! $user || ! $affiliate || ! $affiliate->is_active || $user->is_suspended) {
            abort(403, 'Affiliate portal access is unavailable or inactive.');
        }

        $referrals = $affiliate->referrals()
            ->with('referredUser:id,name,email_verified_at,created_at')
            ->latest()
            ->get();

        $formattedReferrals = $referrals->map(function ($r) {
            return [
                'id' => $r->id,
                'referred_name' => $r->referredUser?->name ?? 'Invited Member',
                'referred_role' => $r->referred_role,
                'status' => $r->status,
                'commission_amount_eur' => number_format((float) $r->commission_amount_eur, 2, '.', ''),
                'conversion_trigger' => $r->conversion_trigger,
                'approved_at' => $r->approved_at?->format('M j, Y H:i'),
                'paid_at' => $r->paid_at?->format('M j, Y H:i'),
                'created_at' => $r->created_at->format('M j, Y H:i'),
            ];
        })->values();

        return Inertia::render('Affiliate/Dashboard', [
            'affiliate' => [
                'id' => $affiliate->id,
                'code' => $affiliate->code,
                'invite_url' => url('/affiliate/' . $affiliate->code),
                'invite_artisan_url' => url('/affiliate/' . $affiliate->code . '?role=ARTISAN'),
                'invite_client_url' => url('/affiliate/' . $affiliate->code . '?role=CLIENT'),
                'client_commission_eur' => number_format($affiliate->effectiveClientCommissionEur(), 2, '.', ''),
                'artisan_commission_eur' => number_format($affiliate->effectiveArtisanCommissionEur(), 2, '.', ''),
                'clicks_count' => (int) $affiliate->clicks_count,
                'is_active' => (bool) $affiliate->is_active,
            ],
            'stats' => [
                'total_referrals' => $referrals->count(),
                'client_referrals' => $referrals->where('referred_role', 'CLIENT')->count(),
                'artisan_referrals' => $referrals->where('referred_role', 'ARTISAN')->count(),
                'pending_count' => $referrals->where('status', 'PENDING')->count(),
                'approved_count' => $referrals->where('status', 'APPROVED')->count(),
                'paid_count' => $referrals->where('status', 'PAID')->count(),
                'pending_earnings_eur' => number_format((float) $referrals->where('status', 'PENDING')->sum('commission_amount_eur'), 2, '.', ''),
                'approved_earnings_eur' => number_format((float) $referrals->where('status', 'APPROVED')->sum('commission_amount_eur'), 2, '.', ''),
                'paid_earnings_eur' => number_format((float) $referrals->where('status', 'PAID')->sum('commission_amount_eur'), 2, '.', ''),
            ],
            'referrals' => $formattedReferrals,
        ]);
    }
}
