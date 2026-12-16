<?php

namespace App\Console\Commands;

use App\Services\BillingAndQuotaService;
use Illuminate\Console\Command;

class ProcessSubscriptionExpirations extends Command
{
    protected $signature = 'subscriptions:process-expiry {--grace-days=7}';

    protected $description = 'Transition overdue active subscriptions into grace period or expired status cleanly';

    public function handle(BillingAndQuotaService $billingService): int
    {
        $graceDays = max(0, (int) $this->option('grace-days'));
        $result = $billingService->expireOverdueSubscriptions($graceDays);

        $this->info("Processed expirations: moved_to_grace={$result['moved_to_grace']}, expired={$result['expired']}");

        return self::SUCCESS;
    }
}
