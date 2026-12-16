<?php

namespace App\Jobs;

use App\Exceptions\ResumeParserException;
use App\Models\Resume;
use App\Services\DataNormalizationService;
use App\Services\ResumeAtsScorerService;
use App\Services\ResumeDocumentService;
use App\Services\ResumeReaderMsClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ProcessResumeParsingJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /**
     * @var array<int, int>
     */
    public array $backoff = [60, 300, 900, 1800];

    public function __construct(
        public readonly int $resumeId,
        public readonly bool $syncProfileFields = true,
    ) {}

    public function handle(
        ResumeDocumentService $documentService,
        ResumeReaderMsClient $parserClient,
        ResumeAtsScorerService $scorerService,
    ): void {
        /** @var Resume|null $resume */
        $resume = Resume::query()->withoutGlobalScope('company_tenant')->find($this->resumeId);
        if (! $resume) {
            return;
        }

        $attemptNumber = $this->job ? $this->attempts() : ($resume->parsing_attempts + 1);

        $resume->forceFill([
            'parsing_status' => Resume::STATUS_PROCESSING,
            'parsing_attempts' => max((int) $resume->parsing_attempts, $attemptNumber),
            'next_retry_at' => null,
        ])->save();

        // Generate private preview / optimized derivatives non-destructively first.
        $derivatives = $documentService->generateDerivatives($resume);
        $sourcePath = $documentService->resolveParserInputPath($resume);

        if (! $sourcePath) {
            $this->recordFailure(
                $resume,
                'Original resume file is missing from private storage.',
                false,
                $attemptNumber
            );

            return;
        }

        try {
            $parsed = $parserClient->parseFile(
                $sourcePath,
                $resume->original_filename ?: basename($sourcePath)
            );

            DB::transaction(function () use ($resume, $parsed, $derivatives, $scorerService) {
                $existingSections = is_array($resume->sections_data) ? $resume->sections_data : [];
                $mergedSections = array_merge($existingSections, [
                    'raw_text_preview' => mb_substr($parsed['raw_text'], 0, 1500),
                    'parsed_resume_data' => [
                        'name' => $parsed['parsed_name'],
                        'email' => $parsed['parsed_email'],
                        'phone' => $parsed['parsed_phone'],
                        'skills' => $parsed['parsed_skills'],
                        'experience' => $parsed['parsed_experience'],
                        'education' => $parsed['parsed_education'],
                        'sections' => $parsed['parsed_sections'],
                    ],
                ]);

                $rawText = $parsed['raw_text'] !== '' ? $parsed['raw_text'] : $resume->raw_text;

                $resume->forceFill([
                    'raw_text' => $rawText,
                    'parsed_name' => $parsed['parsed_name'] ?? $resume->parsed_name,
                    'parsed_email' => $parsed['parsed_email'] ?? $resume->parsed_email,
                    'parsed_phone' => $parsed['parsed_phone'] ?? $resume->parsed_phone,
                    'parsed_skills' => ! empty($parsed['parsed_skills']) ? $parsed['parsed_skills'] : $resume->parsed_skills,
                    'parsed_experience' => ! empty($parsed['parsed_experience']) ? $parsed['parsed_experience'] : $resume->parsed_experience,
                    'parsed_education' => ! empty($parsed['parsed_education']) ? $parsed['parsed_education'] : $resume->parsed_education,
                    'parsed_sections' => ! empty($parsed['parsed_sections']) ? $parsed['parsed_sections'] : $resume->parsed_sections,
                    'sections_data' => $mergedSections,
                    'parser_metadata' => array_merge(
                        $parsed['parser_metadata'],
                        ['derivative_warnings' => $derivatives['warnings'] ?? []]
                    ),
                    'parsing_status' => Resume::STATUS_COMPLETED,
                    'last_parsed_at' => now(),
                    'parsing_error' => null,
                    'next_retry_at' => null,
                ])->save();

                if ($this->syncProfileFields && class_exists(DataNormalizationService::class)) {
                    app(DataNormalizationService::class)->syncParsedResumeToCandidate($resume->fresh());
                }

                if ($resume->employeeProfile) {
                    $eval = $scorerService->evaluate([
                        'summary' => $resume->employeeProfile->summary ?? ($parsed['parsed_sections']['summary'] ?? ''),
                        'skills' => $parsed['parsed_skills'] ?? [],
                        'experience' => $parsed['parsed_experience'] ?? [],
                        'education' => $parsed['parsed_education'] ?? [],
                    ]);
                    $resume->forceFill([
                        'ats_score' => $eval['ats_score'],
                        'completeness_score' => $eval['completeness_score'],
                        'ai_suggestions' => $eval['ai_suggestions'],
                    ])->save();
                }
            });
        } catch (ResumeParserException $e) {
            $this->recordFailure($resume, $e->getMessage(), $e->retryable, $attemptNumber);
        } catch (Throwable $e) {
            $this->recordFailure($resume, $e->getMessage(), true, $attemptNumber);
        }
    }

    private function recordFailure(Resume $resume, string $message, bool $retryable, int $attemptNumber): void
    {
        $isQueuedAsync = $this->job !== null && $this->job->getConnectionName() !== 'sync';
        $canRetry = $retryable && $isQueuedAsync && $attemptNumber < $this->tries;

        if ($canRetry) {
            $delayIndex = max(0, min($attemptNumber - 1, count($this->backoff) - 1));
            $delaySeconds = $this->backoff[$delayIndex];

            $resume->forceFill([
                'parsing_status' => Resume::STATUS_RETRYING,
                'parsing_error' => Str::limit($message, 1000),
                'next_retry_at' => now()->addSeconds($delaySeconds),
            ])->save();

            Log::warning('Resume parsing scheduled for retry', [
                'resume_id' => $resume->id,
                'attempt' => $attemptNumber,
                'next_retry_seconds' => $delaySeconds,
                'error' => $message,
            ]);

            $this->release($delaySeconds);

            return;
        }

        // Preserve any previous valid raw_text or parsed fields; never delete candidate resume on parse failure.
        $resume->forceFill([
            'parsing_status' => Resume::STATUS_FAILED,
            'parsing_error' => Str::limit($message, 1000),
            'next_retry_at' => null,
        ])->save();

        Log::error('Resume parsing failed (non-blocking)', [
            'resume_id' => $resume->id,
            'attempt' => $attemptNumber,
            'error' => $message,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $resume = Resume::query()->find($this->resumeId);
        if (! $resume) {
            return;
        }

        $resume->forceFill([
            'parsing_status' => Resume::STATUS_FAILED,
            'parsing_error' => Str::limit($exception?->getMessage() ?: 'Parser job exceeded retry limit.', 1000),
            'next_retry_at' => null,
        ])->save();
    }
}
