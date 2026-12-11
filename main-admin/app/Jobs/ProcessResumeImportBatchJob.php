<?php

namespace App\Jobs;

use App\Models\ImportBatch;
use App\Services\ResumeImportExportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessResumeImportBatchJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $batchId)
    {
    }

    public function handle(ResumeImportExportService $service): void
    {
        $batch = ImportBatch::find($this->batchId);
        if (!$batch) {
            return;
        }

        $service->processImportBatch($batch);
    }
}
