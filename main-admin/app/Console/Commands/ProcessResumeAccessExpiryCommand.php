<?php

namespace App\Console\Commands;

use App\Services\ResumeSharingService;
use Illuminate\Console\Command;

class ProcessResumeAccessExpiryCommand extends Command
{
    protected $signature = 'permissions:process-expiry';

    protected $description = 'Expire overdue resume access permissions and dispatch expiring/expired notifications.';

    public function handle(ResumeSharingService $sharingService): int
    {
        $result = $sharingService->processScheduledExpiry();

        $this->info("Processed resume access expiry: {$result['expired_count']} expired, {$result['expiring_notified_count']} expiring warnings.");

        return self::SUCCESS;
    }
}
