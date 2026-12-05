<?php

namespace App\Console\Commands;

use App\Exceptions\PaymentGatewayException;
use App\Models\Subscription;
use App\Services\Payment\PaymentManager;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ChargeDueTrialSubscriptions extends Command
{
    protected $signature = 'subscriptions:charge-due-trials';

    protected $description = 'Automatically charge bound payment cards once a vendor subscription 3-day trial expires.';

    public function handle(PaymentManager $paymentManager): int
    {
        $dueSubscriptions = Subscription::with('user.artisanProfile')
            ->where('status', 'ACTIVE')
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<=', now())
            ->whereNull('trial_charged_at')
            ->whereNull('canceled_at')
            ->get();

        $chargedCount = 0;
        $failedCount = 0;

        foreach ($dueSubscriptions as $subscription) {
            $plan = Subscription::PLANS[$subscription->tier] ?? null;
            $fallbackAmount = $plan
                ? (float) ($subscription->plan_interval === 'ANNUAL' ? $plan['eur_annual'] : $plan['eur_monthly'])
                : 2.99;

            $amount = (float) ($subscription->next_charge_amount ?: $fallbackAmount);

            if ($amount <= 0 || empty($subscription->gateway_payment_method_token)) {
                $this->markPastDue($subscription, 'Missing bound card token at trial end.');
                $failedCount++;
                continue;
            }

            try {
                $result = $paymentManager->chargeSavedCard($subscription->gateway ?: 'STRIPE', [
                    'amount' => $amount,
                    'currency' => 'EUR',
                    'token' => $subscription->gateway_payment_method_token,
                    'customer_id' => $subscription->gateway_customer_id,
                    'email' => $subscription->gateway_customer_email ?: $subscription->user?->email,
                    'reference' => strtolower($subscription->gateway ?: 'sub') . '_trial_due_' . Str::random(12),
                    'description' => 'DiasporaPlug ' . ($plan['name'] ?? 'Vendor') . ' Post-Trial Subscription Charge',
                ]);

                if (empty($result['success'])) {
                    $this->markPastDue($subscription, 'Off-session trial-end charge was not successful.');
                    $failedCount++;
                    continue;
                }

                $subscription->update([
                    'trial_charged_at' => now(),
                    'current_period_start' => now(),
                    'current_period_end' => $subscription->plan_interval === 'ANNUAL' ? now()->addYear() : now()->addMonth(),
                    'stripe_subscription_id' => $result['gateway_reference'] ?: $subscription->stripe_subscription_id,
                ]);
                $chargedCount++;
            } catch (PaymentGatewayException $e) {
                $this->markPastDue($subscription, $e->getMessage());
                $failedCount++;
            }
        }

        $this->info("Processed due trials: {$chargedCount} charged, {$failedCount} past due.");

        return self::SUCCESS;
    }

    protected function markPastDue(Subscription $subscription, string $reason): void
    {
        $subscription->update(['status' => 'PAST_DUE']);

        if ($subscription->user?->artisanProfile) {
            $subscription->user->artisanProfile->update(['is_featured' => false]);
        }

        $this->warn("Subscription #{$subscription->id} marked PAST_DUE: {$reason}");
    }
}
