<?php

namespace App\Console\Commands;

use App\Services\WalletLedgerService;
use Illuminate\Console\Command;

class ProcessCreditExpirations extends Command
{
    protected $signature = 'credits:process-expiry';

    protected $description = 'Expire overdue credit lots without removing historical ledger transactions';

    public function handle(WalletLedgerService $walletService): int
    {
        $expiredLots = $walletService->expireOverdueCredits();
        $this->info("Processed overdue credit lots: {$expiredLots}");

        return self::SUCCESS;
    }
}
