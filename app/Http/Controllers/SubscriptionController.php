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
     * View Client Membership Status.
     */
    public function show(): Response
    {
        $user = Auth::user();
        $subscription = $user->subscriptions()->latest()->first();

        // Check if eligible for waitlist 30% discount
        $waitlist = WaitlistEntry::where('email', strtolower($user->email))->first();
        $hasWaitlistDiscount = $waitlist && !$waitlist->discount_redeemed;

        return Inertia::render('Subscription/Show', [
            'subscription' => $subscription ? [
                'id' => $subscription->id,
                'status' => $subscription->status,
                'plan_interval' => $subscription->plan_interval,
                'current_period_end' => $subscription->current_period_end ? $subscription->current_period_end->toFormattedDateString() : null,
                'is_active' => $subscription->isActive(),
            ] : null,
            'hasWaitlistDiscount' => $hasWaitlistDiscount,
            'couponCode' => $hasWaitlistDiscount ? 'WAITLIST30' : null,
        ]);
    }

    /**
     * Subscribe to Membership (Monthly or Annual).
     */
    public function subscribe(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan_interval' => 'required|in:MONTHLY,ANNUAL',
            'gateway' => 'nullable|in:STRIPE,PAYSTACK,FLUTTERWAVE',
        ]);

        $user = Auth::user();
        $chosenGateway = $validated['gateway'] ?? PlatformSetting::getActiveGateway();

        // Check for waitlist discount
        $waitlist = WaitlistEntry::where('email', strtolower($user->email))->first();
        if ($waitlist) {
            $waitlist->update([
                'discount_redeemed' => true,
                'redeemed_by_user_id' => $user->id,
            ]);
        }

        // Create or update subscription
        Subscription::updateOrCreate(
            ['user_id' => $user->id],
            [
                'gateway' => $chosenGateway,
                'stripe_subscription_id' => strtolower($chosenGateway) . '_sub_' . Str::random(16),
                'stripe_price_id' => $validated['plan_interval'] === 'ANNUAL' ? 'price_annual_99' : 'price_monthly_9',
                'plan_interval' => $validated['plan_interval'],
                'status' => 'ACTIVE',
                'current_period_start' => now(),
                'current_period_end' => $validated['plan_interval'] === 'ANNUAL' ? now()->addYear() : now()->addMonth(),
            ]
        );

        return redirect()->back()->with('status', 'Founding Membership activated! You now enjoy 0% booking fees and member discount rates.');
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

        return redirect()->back()->with('status', 'Membership canceled. You will retain member benefits until the end of your billing period.');
    }
}
