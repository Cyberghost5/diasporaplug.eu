<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
use App\Models\WaitlistEntry;
use App\Services\AffiliateService;
use App\Services\Payment\PaymentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class SubscriptionController extends Controller
{
    public function __construct(
        protected PaymentManager $paymentManager
    ) {}

    /**
     * View Client / Vendor Membership Status.
     */
    public function show(Request $request): Response
    {
        $user = Auth::user();
        $subscription = $user->subscriptions()->latest()->first();

        $waitlist = WaitlistEntry::where('email', strtolower($user->email))->first();
        $hasWaitlistDiscount = $waitlist && ! $waitlist->discount_redeemed;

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
                'trial_charged_at' => $subscription->trial_charged_at ? $subscription->trial_charged_at->toFormattedDateString() : null,
                'card_brand' => $subscription->card_brand,
                'card_last4' => $subscription->card_last4,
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
     * Initiate Hosted Checkout / Card Binding for a Vendor Membership plan.
     * Subscriptions are NEVER activated until checkout + card binding verify on callback.
     */
    public function subscribe(Request $request): SymfonyResponse
    {
        $validated = $request->validate([
            'tier' => 'nullable|in:FREE_ACCESS,STANDARD_VENDOR,PRO_BUSINESS',
            'plan_interval' => 'required|in:MONTHLY,ANNUAL',
            'gateway' => 'nullable|in:STRIPE,PAYSTACK,FLUTTERWAVE',
        ]);

        $user = Auth::user();
        $tier = $validated['tier'] ?? Subscription::TIER_STANDARD_VENDOR;
        $chosenGateway = strtoupper($validated['gateway'] ?? PlatformSetting::getActiveGateway());

        if ($user->isClient() && $tier !== Subscription::TIER_FREE_ACCESS) {
            return redirect()->back()->withErrors([
                'tier' => 'Paid vendor listing plans are exclusively for Artisan & Business accounts. Upgrade to a Vendor account first.',
            ]);
        }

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

        $waitlist = WaitlistEntry::where('email', strtolower($user->email))->first();
        $hasUnusedDiscount = $waitlist && ! $waitlist->discount_redeemed;

        $plan = Subscription::PLANS[$tier];
        $baseAmount = (float) ($validated['plan_interval'] === 'ANNUAL' ? $plan['eur_annual'] : $plan['eur_monthly']);
        $chargeAmount = $hasUnusedDiscount ? round($baseAmount * 0.70, 2) : $baseAmount;

        $existing = $user->subscriptions()->first();
        $isNewMonthlyTrial = ! $existing && $validated['plan_interval'] === 'MONTHLY';
        $trialDays = $isNewMonthlyTrial ? 3 : 0;
        $verificationAmount = $isNewMonthlyTrial ? ($chosenGateway === 'STRIPE' ? 0.00 : 1.00) : $chargeAmount;

        $reference = strtolower($chosenGateway) . '_sub_' . Str::random(16);

        $checkout = SubscriptionCheckout::create([
            'user_id' => $user->id,
            'reference' => $reference,
            'tier' => $tier,
            'plan_interval' => $validated['plan_interval'],
            'gateway' => $chosenGateway,
            'amount' => $chargeAmount,
            'verification_amount' => $verificationAmount,
            'currency' => 'EUR',
            'is_trial' => $isNewMonthlyTrial,
            'trial_days' => $trialDays,
            'redeem_waitlist' => $hasUnusedDiscount,
            'status' => 'PENDING',
        ]);

        $callbackUrl = route('subscription.callback', ['reference' => $reference]);
        $cancelUrl = route('subscription.callback', ['reference' => $reference, 'cancelled' => 1]);

        try {
            $paymentResult = $this->paymentManager->initializeSubscriptionCheckout([
                'amount' => $chargeAmount,
                'currency' => 'EUR',
                'email' => $user->email,
                'name' => $user->name,
                'phone' => $user->phone,
                'customer_id' => $existing?->gateway === $chosenGateway ? $existing->gateway_customer_id : null,
                'reference' => $reference,
                'title' => "DiasporaPlug {$plan['name']} ({$validated['plan_interval']})",
                'callback_url' => $callbackUrl,
                'cancel_url' => $cancelUrl,
                'is_trial' => $isNewMonthlyTrial,
                'metadata' => [
                    'user_id' => $user->id,
                    'tier' => $tier,
                    'plan_interval' => $validated['plan_interval'],
                    'is_trial' => $isNewMonthlyTrial ? '1' : '0',
                ],
            ], $chosenGateway);
        } catch (PaymentGatewayException $e) {
            $checkout->update(['status' => 'FAILED']);

            return redirect()->back()->withErrors([
                'gateway' => $e->getMessage(),
            ]);
        }

        $redirectUrl = $paymentResult['redirect_url'] ?? null;
        if (empty($redirectUrl)) {
            $checkout->update(['status' => 'FAILED']);

            return redirect()->back()->withErrors([
                'gateway' => 'Unable to open hosted payment checkout. Your plan was not changed.',
            ]);
        }

        $checkout->update([
            'gateway_session_id' => $paymentResult['gateway_reference'] ?? null,
            'gateway_customer_id' => $paymentResult['customer_id'] ?? null,
        ]);

        return Inertia::location($redirectUrl);
    }

    /**
     * Verify Payment / Card Binding on return from Gateway Checkout and activate subscription.
     */
    public function callback(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $reference = (string) ($request->query('reference') ?: $request->query('tx_ref') ?: '');

        $checkout = SubscriptionCheckout::where('reference', $reference)
            ->where('user_id', $user->id)
            ->first();

        if (! $checkout) {
            return redirect()->route('subscription.show')->withErrors([
                'gateway' => 'Invalid or expired checkout reference. Your plan was not changed.',
            ]);
        }

        if ($checkout->status === 'COMPLETED') {
            return redirect()->route('subscription.show')->with('status', 'Your vendor plan is already active.');
        }

        $statusParam = strtolower((string) $request->query('status', ''));
        if ($request->boolean('cancelled') || in_array($statusParam, ['cancelled', 'canceled', 'failed', 'error'], true)) {
            $checkout->update(['status' => 'FAILED']);

            return redirect()->route('subscription.show')->withErrors([
                'gateway' => 'Payment or card binding was canceled. Your plan has not been changed.',
            ]);
        }

        $verifyIdentifier = match ($checkout->gateway) {
            'STRIPE' => (string) ($request->query('session_id') ?: $checkout->gateway_session_id ?: $checkout->reference),
            'PAYSTACK' => (string) ($request->query('trxref') ?: $request->query('reference') ?: $checkout->reference),
            'FLUTTERWAVE' => (string) ($request->query('transaction_id') ?: $checkout->reference),
            default => $checkout->reference,
        };

        try {
            $verification = $this->paymentManager->verifySubscriptionCheckout(
                $checkout->gateway,
                $verifyIdentifier,
                (bool) $checkout->is_trial,
                (float) $checkout->verification_amount,
                $checkout->reference
            );
        } catch (PaymentGatewayException $e) {
            $checkout->update(['status' => 'FAILED']);

            return redirect()->route('subscription.show')->withErrors([
                'gateway' => $e->getMessage(),
            ]);
        }

        if (empty($verification['success']) || ($checkout->is_trial && empty($verification['token']))) {
            $checkout->update(['status' => 'FAILED']);

            return redirect()->route('subscription.show')->withErrors([
                'gateway' => 'Payment or card authorization could not be verified. Your plan was not upgraded.',
            ]);
        }

        $activatedSub = DB::transaction(function () use ($checkout, $user, $verification) {
            $locked = SubscriptionCheckout::where('id', $checkout->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'COMPLETED') {
                return $user->subscriptions()->first();
            }

            if ($locked->redeem_waitlist) {
                WaitlistEntry::where('email', strtolower($user->email))
                    ->where('discount_redeemed', false)
                    ->update([
                        'discount_redeemed' => true,
                        'redeemed_by_user_id' => $user->id,
                    ]);
            }

            $priceKey = strtolower($locked->tier) . '_' . strtolower($locked->plan_interval) . '_eur';

            $subscription = Subscription::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'tier' => $locked->tier,
                    'region' => 'EUR',
                    'gateway' => $locked->gateway,
                    'gateway_customer_id' => $verification['customer_id'] ?? $locked->gateway_customer_id,
                    'gateway_payment_method_token' => $verification['token'] ?? null,
                    'gateway_customer_email' => $verification['customer_email'] ?? $user->email,
                    'card_brand' => $verification['card_brand'] ?? null,
                    'card_last4' => $verification['card_last4'] ?? null,
                    'stripe_subscription_id' => $verification['gateway_reference'] ?? $locked->reference,
                    'stripe_price_id' => $priceKey,
                    'plan_interval' => $locked->plan_interval,
                    'status' => 'ACTIVE',
                    'current_period_start' => now(),
                    'current_period_end' => $locked->plan_interval === 'ANNUAL' ? now()->addYear() : now()->addMonth(),
                    'trial_ends_at' => $locked->is_trial ? now()->addDays($locked->trial_days) : null,
                    'next_charge_amount' => $locked->amount,
                    'trial_charged_at' => $locked->is_trial ? null : now(),
                    'canceled_at' => null,
                ]
            );

            if ($user->artisanProfile) {
                $user->artisanProfile->update([
                    'is_featured' => $locked->tier === Subscription::TIER_PRO_BUSINESS,
                ]);
                AffiliateService::handleArtisanQualified($user->artisanProfile, 'SUBSCRIPTION_ACTIVE');
            }

            $locked->update([
                'status' => 'COMPLETED',
                'completed_at' => now(),
            ]);

            return $subscription;
        });

        $planName = Subscription::PLANS[$checkout->tier]['name'] ?? 'Vendor';
        $cardSuffix = ($activatedSub && $activatedSub->card_last4)
            ? " (card ending in {$activatedSub->card_last4} bound)"
            : '';
        $trialMsg = $checkout->is_trial
            ? " Your {$checkout->trial_days}-day trial is active{$cardSuffix} and automatic billing starts when the trial ends."
            : '';

        return redirect()->route('subscription.show')->with('status', "{$planName} plan activated!{$trialMsg}");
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
