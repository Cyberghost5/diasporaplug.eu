<?php

namespace App\Services;

use App\Models\Affiliate;
use App\Models\AffiliateReferral;
use App\Models\ArtisanProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class AffiliateService
{
    public const COOKIE_NAME = 'dp_affiliate_ref';
    public const COOKIE_MINUTES = 60 * 24 * 30; // 30 days

    /**
     * Track a click on /affiliate/{code}, persist attribution cookie & session.
     */
    public static function trackVisit(string $code, Request $request): ?Affiliate
    {
        $affiliate = Affiliate::whereRaw('LOWER(code) = ?', [strtolower(trim($code))])
            ->where('is_active', true)
            ->first();

        if (! $affiliate) {
            return null;
        }

        // Prevent affiliate from inflating clicks while logged in as themselves
        $currentUser = $request->user();
        if (! $currentUser || $currentUser->id !== $affiliate->user_id) {
            $affiliate->increment('clicks_count');
        }

        if ($request->hasSession()) {
            $request->session()->put('affiliate_ref', $affiliate->code);
        }

        Cookie::queue(self::COOKIE_NAME, $affiliate->code, self::COOKIE_MINUTES);

        return $affiliate;
    }

    /**
     * Record affiliate attribution upon user registration (standard or Google OAuth).
     */
    public static function recordRegistration(User $user, Request $request): ?AffiliateReferral
    {
        $code = null;

        if ($request->hasSession()) {
            $code = $request->session()->get('affiliate_ref');
        }

        if (empty($code)) {
            $code = $request->cookie(self::COOKIE_NAME);
        }

        if (empty($code) || ! is_string($code)) {
            return null;
        }

        $affiliate = Affiliate::whereRaw('LOWER(code) = ?', [strtolower(trim($code))])
            ->where('is_active', true)
            ->first();

        if (! $affiliate || $affiliate->user_id === $user->id) {
            return null;
        }

        $existing = AffiliateReferral::where('referred_user_id', $user->id)->first();
        if ($existing) {
            return $existing;
        }

        $referredRole = $user->isArtisan() ? 'ARTISAN' : 'CLIENT';
        $commission = $referredRole === 'ARTISAN'
            ? $affiliate->effectiveArtisanCommissionEur()
            : $affiliate->effectiveClientCommissionEur();

        $referral = AffiliateReferral::create([
            'affiliate_id' => $affiliate->id,
            'referred_user_id' => $user->id,
            'referred_role' => $referredRole,
            'status' => AffiliateReferral::STATUS_PENDING,
            'commission_amount_eur' => $commission,
        ]);

        // If Client is already verified on signup (e.g. Google OAuth), mark commission approved right away
        if ($referredRole === 'CLIENT' && $user->email_verified_at !== null) {
            self::approveReferral($referral, 'EMAIL_VERIFIED');
        }

        if ($request->hasSession()) {
            $request->session()->forget('affiliate_ref');
        }
        Cookie::queue(Cookie::forget(self::COOKIE_NAME));

        return $referral;
    }

    /**
     * Mark client referral commission eligible when email is verified.
     */
    public static function handleUserEmailVerified(User $user): void
    {
        $referral = AffiliateReferral::where('referred_user_id', $user->id)
            ->where('status', AffiliateReferral::STATUS_PENDING)
            ->first();

        if (! $referral || $referral->referred_role !== 'CLIENT') {
            return;
        }

        self::approveReferral($referral, 'EMAIL_VERIFIED');
    }

    /**
     * Update pending referral rate & role when an invited Client upgrades to Artisan.
     */
    public static function handleUserBecameArtisan(User $user): void
    {
        $referral = AffiliateReferral::with('affiliate')
            ->where('referred_user_id', $user->id)
            ->where('status', AffiliateReferral::STATUS_PENDING)
            ->first();

        if (! $referral || ! $referral->affiliate) {
            return;
        }

        $referral->update([
            'referred_role' => 'ARTISAN',
            'commission_amount_eur' => $referral->affiliate->effectiveArtisanCommissionEur(),
        ]);
    }

    /**
     * Mark artisan referral commission eligible upon KYC approval or paid vendor subscription.
     */
    public static function handleArtisanQualified(ArtisanProfile $profile, string $trigger): void
    {
        $referral = AffiliateReferral::with('affiliate')
            ->where('referred_user_id', $profile->user_id)
            ->where('status', AffiliateReferral::STATUS_PENDING)
            ->first();

        if (! $referral || ! $referral->affiliate) {
            return;
        }

        $referral->referred_role = 'ARTISAN';
        $referral->commission_amount_eur = $referral->affiliate->effectiveArtisanCommissionEur();

        self::approveReferral($referral, $trigger);
    }

    protected static function approveReferral(AffiliateReferral $referral, string $trigger): void
    {
        if ($referral->status !== AffiliateReferral::STATUS_PENDING) {
            return;
        }

        $referral->update([
            'referred_role' => $referral->referred_role,
            'commission_amount_eur' => $referral->commission_amount_eur,
            'status' => AffiliateReferral::STATUS_APPROVED,
            'conversion_trigger' => $trigger,
            'approved_at' => now(),
        ]);
    }
}
