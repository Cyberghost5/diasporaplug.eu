<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Services\SubscriptionBillingService;
use Illuminate\Console\Command;

class ChargeDueTrialSubscriptions extends Command
{
    protected $signature = 'subscriptions:charge-due-trials';

    protected $description = 'Automatically charge bound payment cards once a vendor subscription 3-day trial expires.';

    public function handle(SubscriptionBillingService $billingService): int
    {
        $dueSubscriptions = Subscription::where('status', 'ACTIVE')
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<=', now())
            ->whereNull('trial_charged_at')
            ->whereNull('canceled_at')
            ->get();

        $chargedCount = 0;
        $failedCount = 0;

        foreach ($dueSubscriptions as $subscription) {
            if ($billingService->chargeDueTrial($subscription)) {
                $chargedCount++;
            } else {
                $failedCount++;
                $this->warn("Subscription #{$subscription->id} trial charge failed or marked PAST_DUE.");
            }
        }

        $this->info("Processed due trials: {$chargedCount} charged, {$failedCount} past due.");

        return self::SUCCESS;
    }
}
