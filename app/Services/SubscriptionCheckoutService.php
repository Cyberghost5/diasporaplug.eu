<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Support\Facades\DB;

class SubscriptionCheckoutService
{
    /**
     * Finalize a verified subscription checkout idempotently and activate membership/trial.
     */
    public function finalizeCheckout(SubscriptionCheckout $checkout, array $verification): Subscription
    {
        return DB::transaction(function () use ($checkout, $verification) {
            $locked = SubscriptionCheckout::where('id', $checkout->id)->lockForUpdate()->firstOrFail();
            $user = User::findOrFail($locked->user_id);

            if ($locked->status === 'COMPLETED') {
                return $user->subscriptions()->latest()->firstOrFail();
            }

            if ($locked->redeem_waitlist) {
                WaitlistEntry::where('email', strtolower($user->email))
                    ->where('discount_redeemed', false)
                    ->update([
                        'discount_redeemed' => true,
                        'redeemed_by_user_id' => $user->id,
                    ]);
            }

            $checkoutCurrency = CurrencyService::normalizeCurrency($locked->currency ?? 'EUR');
            $priceKey = strtolower($locked->tier) . '_' . strtolower($locked->plan_interval) . '_' . strtolower($checkoutCurrency);

            $subscription = Subscription::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'tier' => $locked->tier,
                    'region' => $checkoutCurrency,
                    'currency' => $checkoutCurrency,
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
    }
}
