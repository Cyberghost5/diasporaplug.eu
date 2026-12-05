<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Services\SubscriptionBillingService;
use Illuminate\Console\Command;

class RenewDueSubscriptions extends Command
{
    protected $signature = 'subscriptions:renew-due';

    protected $description = 'Automatically renew active paid vendor subscriptions when current_period_end passes.';

    public function handle(SubscriptionBillingService $billingService): int
    {
        $dueSubscriptions = Subscription::where('status', 'ACTIVE')
            ->whereNull('canceled_at')
            ->where('tier', '!=', Subscription::TIER_FREE_ACCESS)
            ->whereNotNull('current_period_end')
            ->where('current_period_end', '<=', now())
            ->where(function ($q) {
                $q->whereNull('trial_ends_at')
                    ->orWhereNotNull('trial_charged_at');
            })
            ->get();

        $renewedCount = 0;
        $failedCount = 0;

        foreach ($dueSubscriptions as $subscription) {
            if ($billingService->renewDuePeriod($subscription)) {
                $renewedCount++;
            } else {
                $failedCount++;
                $this->warn("Subscription #{$subscription->id} renewal failed or marked PAST_DUE.");
            }
        }

        $this->info("Processed due renewals: {$renewedCount} renewed, {$failedCount} past due.");

        return self::SUCCESS;
    }
}
