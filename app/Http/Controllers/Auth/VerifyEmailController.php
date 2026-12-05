<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AffiliateService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $fallback = $request->user()->isArtisan()
            ? ($request->user()->artisanProfile?->kyc_status === 'NOT_SUBMITTED' ? route('artisan.onboarding', absolute: false) : route('artisan.dashboard', absolute: false))
            : route('dashboard', absolute: false);

        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended($fallback.'?verified=1');
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
            AffiliateService::handleUserEmailVerified($request->user());
        }

        return redirect()->intended($fallback.'?verified=1');
    }
}
