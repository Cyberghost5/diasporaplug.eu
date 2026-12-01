<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\WaitlistEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SubscriptionController extends Controller
{
    /**
     * View Client / Vendor Membership Status.
     */
    public function show(Request $request): Response
    {
        $user = Auth::user();
        $subscription = $user->subscriptions()->latest()->first();

        // Check if eligible for launch 30% discount
        $waitlist = WaitlistEntry::where('email', strtolower($user->email))->first();
        $hasWaitlistDiscount = $waitlist && !$waitlist->discount_redeemed;

        return Inertia::render('Subscription/Show', [
            'subscription' => $subscription ? [
                'id' => $subscription->id,
                'tier' => $subscription->tier ?? Subscription::TIER_STANDARD_VENDOR,
                'currency' => 'EUR',
                'gateway' => $subscription->gateway ?? 'STRIPE',
                'status' => $subscription->status,
                'plan_interval' => $subscription->plan_interval,
                'current_period_end' => $subscription->current_period_end ? $subscription->current_period_end->toFormattedDateString() : null,
                'trial_ends_at' => $subscription->trial_ends_at ? $subscription->trial_ends_at->toFormattedDateString() : null,
                'is_active' => $subscription->isActive(),
            ] : null,
            'plans' => Subscription::PLANS,
            'initialTier' => in_array($request->query('tier'), [Subscription::TIER_STANDARD_VENDOR, Subscription::TIER_PRO_BUSINESS])
                ? $request->query('tier')
                : ($subscription?->tier === Subscription::TIER_PRO_BUSINESS ? Subscription::TIER_PRO_BUSINESS : Subscription::TIER_STANDARD_VENDOR),
            'initialInterval' => in_array($request->query('interval'), ['MONTHLY', 'ANNUAL'])
                ? $request->query('interval')
                : ($subscription?->plan_interval ?? 'MONTHLY'),
            'hasWaitlistDiscount' => $hasWaitlistDiscount,
            'couponCode' => $hasWaitlistDiscount ? 'WAITLIST30' : null,
            'activeGateway' => PlatformSetting::getActiveGateway(),
            'enabledGateways' => PlatformSetting::getEnabledGateways(),
        ]);
    }

    /**
     * Subscribe, Upgrade, or Downgrade Vendor Membership (Monthly or Annual in EUR).
     */
    public function subscribe(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tier' => 'nullable|in:FREE_ACCESS,STANDARD_VENDOR,PRO_BUSINESS',
            'plan_interval' => 'required|in:MONTHLY,ANNUAL',
            'gateway' => 'nullable|in:STRIPE,PAYSTACK,FLUTTERWAVE',
        ]);

        $user = Auth::user();
        $tier = $validated['tier'] ?? Subscription::TIER_STANDARD_VENDOR;
        $chosenGateway = $validated['gateway'] ?? PlatformSetting::getActiveGateway();

        // Free Access cancellation/downgrade
        if ($tier === Subscription::TIER_FREE_ACCESS) {
            $user->subscriptions()->where('status', 'ACTIVE')->update([
                'status' => 'CANCELED',
                'canceled_at' => now(),
            ]);

            if ($user->artisanProfile) {
                $user->artisanProfile->update(['is_featured' => false]);
            }

            return redirect()->back()->with('status', 'Switched to Free Access plan.');
        }

        // Check for launch discount
        $waitlist = WaitlistEntry::where('email', strtolower($user->email))->first();
        if ($waitlist) {
            $waitlist->update([
                'discount_redeemed' => true,
                'redeemed_by_user_id' => $user->id,
            ]);
        }

        $existing = $user->subscriptions()->first();
        $isNewMonthlySubscriber = !$existing && $validated['plan_interval'] === 'MONTHLY';
        $trialEndsAt = $isNewMonthlySubscriber ? now()->addDays(3) : $existing?->trial_ends_at;

        $priceKey = strtolower($tier) . '_' . strtolower($validated['plan_interval']) . '_eur';

        // Create or update subscription (supports seamless upgrade & downgrade)
        Subscription::updateOrCreate(
            ['user_id' => $user->id],
            [
                'tier' => $tier,
                'region' => 'EUR',
                'gateway' => $chosenGateway,
                'stripe_subscription_id' => strtolower($chosenGateway) . '_sub_' . Str::random(16),
                'stripe_price_id' => $priceKey,
                'plan_interval' => $validated['plan_interval'],
                'status' => 'ACTIVE',
                'current_period_start' => now(),
                'current_period_end' => $validated['plan_interval'] === 'ANNUAL' ? now()->addYear() : now()->addMonth(),
                'trial_ends_at' => $trialEndsAt,
                'canceled_at' => null,
            ]
        );

        // Sync featured placement for Pro Business vendors
        if ($user->artisanProfile) {
            $user->artisanProfile->update([
                'is_featured' => $tier === Subscription::TIER_PRO_BUSINESS,
            ]);
        }

        $planName = Subscription::PLANS[$tier]['name'] ?? 'Vendor';
        $trialMsg = $isNewMonthlySubscriber ? ' Includes your 3-day free trial and 30% off your first 3 months!' : '';

        return redirect()->back()->with('status', "{$planName} plan activated!{$trialMsg}");
    }

    /**
     * Cancel Membership.
     */
    public function cancel(): RedirectResponse
    {
        $user = Auth::user();
        $subscription = $user->subscriptions()->where('status', 'ACTIVE')->first();

        if ($subscription) {
            $subscription->update([
                'status' => 'CANCELED',
                'canceled_at' => now(),
            ]);
        }

        if ($user->artisanProfile) {
            $user->artisanProfile->update(['is_featured' => false]);
        }

        return redirect()->back()->with('status', 'Membership canceled. You will retain plan benefits until the end of your billing period.');
    }
}
