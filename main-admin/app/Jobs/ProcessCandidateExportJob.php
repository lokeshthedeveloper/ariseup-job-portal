<?php

namespace App\Jobs;

use App\Models\ExportLog;
use App\Services\ResumeImportExportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessCandidateExportJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $exportLogId)
    {
    }

    public function handle(ResumeImportExportService $service): void
    {
        $log = ExportLog::find($this->exportLogId);
        if (!$log) {
            return;
        }

        $service->generateExportFile($log);
    }
}
