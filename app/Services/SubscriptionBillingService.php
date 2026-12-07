<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use App\Models\Subscription;
use App\Services\Payment\PaymentManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubscriptionBillingService
{
    public function __construct(
        protected PaymentManager $paymentManager
    ) {}

    /**
     * Charge a due 3-day trial subscription once its trial period ends.
     */
    public function chargeDueTrial(Subscription $subscription): bool
    {
        return $this->processCharge($subscription, isTrialEnd: true);
    }

    /**
     * Charge an active recurring subscription once its current_period_end passes.
     */
    public function renewDuePeriod(Subscription $subscription): bool
    {
        return $this->processCharge($subscription, isTrialEnd: false);
    }

    protected function processCharge(Subscription $subscription, bool $isTrialEnd): bool
    {
        return DB::transaction(function () use ($subscription, $isTrialEnd): bool {
            $locked = Subscription::with('user.artisanProfile')
                ->where('id', $subscription->id)
                ->lockForUpdate()
                ->first();

            if (! $locked || $locked->status !== 'ACTIVE' || $locked->canceled_at !== null) {
                return false;
            }

            if ($isTrialEnd) {
                if (! $locked->trial_ends_at || $locked->trial_ends_at->isFuture() || $locked->trial_charged_at !== null) {
                    return false;
                }
            } else {
                if ($locked->tier === Subscription::TIER_FREE_ACCESS) {
                    return false;
                }
                if (! $locked->current_period_end || $locked->current_period_end->isFuture()) {
                    return false;
                }
                if ($locked->trial_ends_at && $locked->trial_charged_at === null) {
                    return false;
                }
            }

            $plan = Subscription::PLANS[$locked->tier] ?? null;
            $subCurrency = CurrencyService::normalizeCurrency($locked->currency ?: 'EUR');
            $standardEurAmount = $plan
                ? (float) ($locked->plan_interval === 'ANNUAL' ? $plan['eur_annual'] : $plan['eur_monthly'])
                : 2.99;
            $standardAmount = CurrencyService::convertFromEur($standardEurAmount, $subCurrency);

            $amount = $isTrialEnd
                ? (float) ($locked->next_charge_amount ?: $standardAmount)
                : $standardAmount;

            if ($amount <= 0 || empty($locked->gateway_payment_method_token)) {
                $this->markPastDue($locked);
                return false;
            }

            $gateway = $locked->gateway ?: 'STRIPE';
            $refPrefix = strtolower($gateway) . ($isTrialEnd ? '_trial_due_' : '_renew_');
            $descriptionPrefix = $plan['name'] ?? 'Vendor';
            $descriptionSuffix = $isTrialEnd ? 'Post-Trial Subscription Charge' : 'Subscription Renewal Charge';

            try {
                $result = $this->paymentManager->chargeSavedCard($gateway, [
                    'amount' => $amount,
                    'currency' => $subCurrency,
                    'token' => $locked->gateway_payment_method_token,
                    'customer_id' => $locked->gateway_customer_id,
                    'email' => $locked->gateway_customer_email ?: $locked->user?->email,
                    'reference' => $refPrefix . Str::random(12),
                    'description' => "DiasporaPlug {$descriptionPrefix} {$descriptionSuffix}",
                ]);
            } catch (PaymentGatewayException) {
                $this->markPastDue($locked);
                return false;
            }

            if (empty($result['success'])) {
                $this->markPastDue($locked);
                return false;
            }

            $nextPeriodEnd = $locked->plan_interval === 'ANNUAL' ? now()->addYear() : now()->addMonth();

            $locked->update([
                'trial_charged_at' => $locked->trial_charged_at ?: now(),
                'current_period_start' => now(),
                'current_period_end' => $nextPeriodEnd,
                'next_charge_amount' => $standardAmount,
                'stripe_subscription_id' => $result['gateway_reference'] ?: $locked->stripe_subscription_id,
            ]);

            if ($locked->user?->artisanProfile && $locked->tier === Subscription::TIER_PRO_BUSINESS) {
                $locked->user->artisanProfile->update(['is_featured' => true]);
            }

            return true;
        });
    }

    protected function markPastDue(Subscription $subscription): void
    {
        $subscription->update(['status' => 'PAST_DUE']);

        if ($subscription->user?->artisanProfile) {
            $subscription->user->artisanProfile->update(['is_featured' => false]);
        }
    }
}
