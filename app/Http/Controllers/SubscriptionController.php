<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
use App\Models\WaitlistEntry;
use App\Services\AffiliateService;
use App\Services\CurrencyService;
use App\Services\Payment\PaymentManager;
use App\Services\SubscriptionCheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class SubscriptionController extends Controller
{
    public function __construct(
        protected PaymentManager $paymentManager,
        protected SubscriptionCheckoutService $checkoutService
    ) {}

    /**
     * View Client / Vendor Membership Status.
     */
    public function show(Request $request): Response
    {
        $user = Auth::user();
        $subscription = $user->subscriptions()->latest()->first();

        $hasWaitlistDiscount = false;

        $initialInterval = in_array($request->query('interval'), ['MONTHLY', 'ANNUAL'])
            ? $request->query('interval')
            : ($subscription?->plan_interval ?? 'MONTHLY');

        $requestedTier = in_array($request->query('tier'), [Subscription::TIER_STANDARD_VENDOR, Subscription::TIER_PRO_BUSINESS])
            ? $request->query('tier')
            : null;

        if ($subscription && $subscription->isActive()) {
            $otherTier = $subscription->tier === Subscription::TIER_PRO_BUSINESS
                ? Subscription::TIER_STANDARD_VENDOR
                : Subscription::TIER_PRO_BUSINESS;

            $initialTier = ($requestedTier && ($requestedTier !== $subscription->tier || $initialInterval !== $subscription->plan_interval))
                ? $requestedTier
                : $otherTier;
        } else {
            $initialTier = $requestedTier ?? Subscription::TIER_STANDARD_VENDOR;
        }

        $currency = CurrencyService::resolve($request)['currency'];

        return Inertia::render('Subscription/Show', [
            'subscription' => $subscription ? [
                'id' => $subscription->id,
                'tier' => $subscription->tier ?? Subscription::TIER_STANDARD_VENDOR,
                'currency' => $subscription->currency ?? 'EUR',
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
            'initialTier' => $initialTier,
            'initialInterval' => $initialInterval,
            'hasWaitlistDiscount' => false,
            'couponCode' => null,
            'activeGateway' => PlatformSetting::getActiveGatewayForCurrency($currency),
            'enabledGateways' => PlatformSetting::getEnabledGateways($currency),
            'allEnabledGateways' => PlatformSetting::getEnabledGateways(),
            'eurToNgnRate' => CurrencyService::getEurToNgnRate(),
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
            'currency' => 'nullable|in:EUR,NGN',
        ]);

        $user = Auth::user();
        $tier = $validated['tier'] ?? Subscription::TIER_STANDARD_VENDOR;
        $currency = CurrencyService::normalizeCurrency($validated['currency'] ?? CurrencyService::resolve($request)['currency']);
        $chosenGateway = strtoupper($validated['gateway'] ?? PlatformSetting::getActiveGatewayForCurrency($currency));

        if (! PlatformSetting::gatewaySupportsCurrency($chosenGateway, $currency)) {
            return redirect()->back()->withErrors([
                'gateway' => __(':gateway does not accept :currency payments. Please select another payment gateway.', [
                    'gateway' => $chosenGateway,
                    'currency' => $currency,
                ]),
            ]);
        }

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

        $hasUnusedDiscount = false;

        $plan = Subscription::PLANS[$tier];
        $baseEurAmount = (float) ($validated['plan_interval'] === 'ANNUAL' ? $plan['eur_annual'] : $plan['eur_monthly']);
        $chargeAmount = CurrencyService::convertFromEur($baseEurAmount, $currency);

        $existing = $user->subscriptions()->first();
        if ($existing && $existing->isActive() && $existing->tier === $tier && $existing->plan_interval === $validated['plan_interval']) {
            return redirect()->back()->withErrors([
                'tier' => 'You are already subscribed to this plan and billing interval.',
            ]);
        }

        $isNewMonthlyTrial = ! $existing && $validated['plan_interval'] === 'MONTHLY';
        $trialDays = $isNewMonthlyTrial ? 3 : 0;
        $verificationAmount = $isNewMonthlyTrial
            ? ($chosenGateway === 'STRIPE' ? 0.00 : CurrencyService::convertFromEur(1.00, $currency))
            : $chargeAmount;

        $reference = strtolower($chosenGateway) . '_sub_' . Str::random(16);

        $checkout = SubscriptionCheckout::create([
            'user_id' => $user->id,
            'reference' => $reference,
            'tier' => $tier,
            'plan_interval' => $validated['plan_interval'],
            'gateway' => $chosenGateway,
            'amount' => $chargeAmount,
            'verification_amount' => $verificationAmount,
            'currency' => $currency,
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
                'verification_amount' => $verificationAmount,
                'currency' => $currency,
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
                $checkout->reference,
                $checkout->currency ?: 'EUR'
            );
        } catch (PaymentGatewayException $e) {
            $checkout->update(['status' => 'FAILED']);

            return redirect()->route('subscription.show')->withErrors([
                'gateway' => $e->getMessage(),
            ]);
        }

        $currencyMatch = strtoupper($verification['currency'] ?? $checkout->currency) === strtoupper($checkout->currency);

        if (empty($verification['success']) || ! $currencyMatch || ($checkout->is_trial && empty($verification['token']))) {
            $checkout->update(['status' => 'FAILED']);

            return redirect()->route('subscription.show')->withErrors([
                'gateway' => 'Payment or card authorization could not be verified. Your plan was not upgraded.',
            ]);
        }

        $activatedSub = $this->checkoutService->finalizeCheckout($checkout, $verification);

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
