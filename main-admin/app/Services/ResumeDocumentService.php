<?php

namespace App\Services;

use App\Exceptions\ResumeParserException;
use App\Jobs\ProcessResumeParsingJob;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\Resume;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use ZipArchive;

class ResumeDocumentService
{
    public const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx'];

    private const EXECUTABLE_SIGNATURES = [
        'MZ',
        "\x7FELF",
        '#!/',
        '<?php',
    ];

    /**
     * Validate extension, size, and binary signature of an uploaded resume file.
     *
     * @throws ResumeParserException
     */
    public function validateUploadedFile(UploadedFile $file, bool $allowTxtFallback = false): string
    {
        $maxKb = (int) config('services.resume_parser.max_file_size_kb', 5120);
        $sizeBytes = (int) ($file->getSize() ?: 0);

        if ($sizeBytes <= 0) {
            throw new ResumeParserException(
                'The uploaded resume file is empty.',
                'EMPTY_RESUME_FILE',
                false,
                422
            );
        }

        if ($sizeBytes > $maxKb * 1024) {
            throw new ResumeParserException(
                'The uploaded resume exceeds the maximum allowed size of '.round($maxKb / 1024, 1).' MB.',
                'RESUME_TOO_LARGE',
                false,
                422
            );
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');
        $allowed = $allowTxtFallback ? [...self::ALLOWED_EXTENSIONS, 'txt'] : self::ALLOWED_EXTENSIONS;

        if (! in_array($extension, $allowed, true)) {
            throw new ResumeParserException(
                'Unsupported resume file type. Allowed formats: PDF, DOC, DOCX.',
                'UNSUPPORTED_RESUME_TYPE',
                false,
                422
            );
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            throw new ResumeParserException(
                'Uploaded resume temporary file could not be read.',
                'RESUME_UNREADABLE',
                false,
                422
            );
        }

        $head = (string) file_get_contents($realPath, false, null, 0, 2048);
        if ($head === '') {
            throw new ResumeParserException('Uploaded resume file is empty.', 'EMPTY_RESUME_FILE', false, 422);
        }

        foreach (self::EXECUTABLE_SIGNATURES as $sig) {
            if (str_starts_with($head, $sig)) {
                throw new ResumeParserException(
                    'Invalid file content detected. Executable scripts are not allowed.',
                    'MALICIOUS_FILE_SIGNATURE',
                    false,
                    422
                );
            }
        }

        $this->assertMagicBytesForExtension($realPath, $head, $extension);

        return $extension;
    }

    /**
     * Store uploaded file securely on private local disk and return metadata + checksum.
     */
    public function storeOriginal(UploadedFile $file, int $employeeId, bool $allowTxtFallback = false): array
    {
        $extension = $this->validateUploadedFile($file, $allowTxtFallback);
        $originalName = $file->getClientOriginalName() ?: ('resume.'.$extension);
        $fileSize = (int) ($file->getSize() ?: 0);

        $directory = "resumes/originals/{$employeeId}";
        $storedName = Str::uuid()->toString().'.'.$extension;
        $path = $file->storeAs($directory, $storedName, 'local');

        $absolutePath = Storage::disk('local')->path($path);
        $checksum = is_file($absolutePath) ? hash_file('sha256', $absolutePath) : null;

        return [
            'original_filename' => $originalName,
            'file_type' => $extension,
            'file_size' => $fileSize,
            'original_path' => $path,
            'file_checksum' => $checksum,
        ];
    }

    /**
     * Find an existing completed or pending uploaded resume with identical checksum for the candidate.
     */
    public function findDuplicateByChecksum(int $employeeId, ?string $checksum): ?Resume
    {
        if (! $checksum) {
            return null;
        }

        return Resume::query()
            ->withoutGlobalScope('company_tenant')
            ->where('employee_id', $employeeId)
            ->where('file_checksum', $checksum)
            ->where('is_uploaded_resume', true)
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Store uploaded resume securely, prevent duplicate checksum ingestion, update profile metadata,
     * generate private preview/optimized derivatives, and dispatch non-blocking ResumeReaderMs parsing.
     *
     * @return array{resume: Resume, deduplicated: bool}
     */
    public function ingestUploadedResume(
        UploadedFile $file,
        Employee $employee,
        ?EmployeeProfile $profile,
        int $companyId,
        bool $allowTxtFallback = false,
        bool $syncProfileFields = true,
        bool $dispatchAsyncJob = true
    ): array {
        $meta = $this->storeOriginal($file, $employee->id, $allowTxtFallback);

        $existing = $this->findDuplicateByChecksum($employee->id, $meta['file_checksum']);
        if ($existing && in_array($existing->parsing_status, [Resume::STATUS_COMPLETED, Resume::STATUS_PENDING, Resume::STATUS_PROCESSING], true)) {
            Storage::disk('local')->delete($meta['original_path']);

            if ($profile) {
                $profile->forceFill([
                    'resume_file_name' => $existing->original_filename,
                    'resume_file_format' => $existing->file_type,
                    'resume_file_path' => $existing->original_path,
                    'resume_uploaded_at' => $profile->resume_uploaded_at ?? now(),
                ])->save();
            }

            return [
                'resume' => $existing,
                'deduplicated' => true,
            ];
        }

        $resume = DB::transaction(function () use ($meta, $employee, $profile, $companyId) {
            Resume::query()
                ->where('employee_id', $employee->id)
                ->where('is_uploaded_resume', true)
                ->update(['is_default' => false]);

            $version = ((int) Resume::query()->where('employee_id', $employee->id)->max('version_number')) + 1;

            $resume = Resume::query()->create([
                'company_id' => $companyId,
                'employee_id' => $employee->id,
                'employee_profile_id' => $profile?->id,
                'title' => pathinfo($meta['original_filename'], PATHINFO_FILENAME) ?: 'Candidate Resume',
                'original_filename' => $meta['original_filename'],
                'file_type' => $meta['file_type'],
                'file_size' => $meta['file_size'],
                'template_slug' => 'uploaded',
                'original_path' => $meta['original_path'],
                'file_checksum' => $meta['file_checksum'],
                'parsing_status' => Resume::STATUS_PENDING,
                'parsing_attempts' => 0,
                'is_default' => true,
                'is_uploaded_resume' => true,
                'version_number' => $version,
            ]);

            if ($profile) {
                $profile->forceFill([
                    'resume_file_name' => $meta['original_filename'],
                    'resume_file_format' => $meta['file_type'],
                    'resume_file_path' => $meta['original_path'],
                    'resume_uploaded_at' => now(),
                ])->save();
            }

            return $resume;
        });

        // Generate private preview PDF derivative synchronously when fast/needed or inside job.
        $this->generateDerivatives($resume);

        if ($dispatchAsyncJob) {
            ProcessResumeParsingJob::dispatch($resume->id, $syncProfileFields);
        }

        return [
            'resume' => $resume->fresh(),
            'deduplicated' => false,
        ];
    }

    /**
     * Generate optimized PDF derivative and/or DOC/DOCX -> PDF preview derivative on private storage.
     *
     * @return array{optimized_path: ?string, preview_pdf_path: ?string, warnings: array<int, string>}
     */
    public function generateDerivatives(Resume $resume): array
    {
        $disk = Storage::disk('local');
        $sourcePath = $resume->original_path ?: $resume->pdf_path ?: $resume->docx_path;
        $warnings = [];

        if (! $sourcePath || ! $disk->exists($sourcePath)) {
            return [
                'optimized_path' => $resume->optimized_path,
                'preview_pdf_path' => $resume->preview_pdf_path,
                'warnings' => ['Original resume file not found on private disk.'],
            ];
        }

        $absoluteSource = $disk->path($sourcePath);
        $ext = strtolower((string) ($resume->file_type ?: pathinfo($sourcePath, PATHINFO_EXTENSION)));
        $baseName = pathinfo($sourcePath, PATHINFO_FILENAME);

        $optimizedPath = $resume->optimized_path;
        $previewPdfPath = $resume->preview_pdf_path;

        if ($ext === 'pdf') {
            if (! $optimizedPath || ! $disk->exists($optimizedPath)) {
                $targetOptimized = "resumes/optimized/{$resume->employee_id}/{$baseName}.pdf";
                $disk->makeDirectory("resumes/optimized/{$resume->employee_id}");
                $absOptimized = $disk->path($targetOptimized);

                if ($this->tryOptimizePdf($absoluteSource, $absOptimized)) {
                    $optimizedPath = $targetOptimized;
                } else {
                    $warnings[] = 'PDF optimizer binary unavailable or skipped; serving original PDF.';
                    $optimizedPath = $sourcePath;
                }
            }

            if (! $previewPdfPath || ! $disk->exists($previewPdfPath)) {
                $previewPdfPath = $optimizedPath ?: $sourcePath;
            }
        } elseif (in_array($ext, ['doc', 'docx'], true)) {
            if (! $previewPdfPath || ! $disk->exists($previewPdfPath)) {
                $targetPreviewDir = "resumes/previews/{$resume->employee_id}";
                $disk->makeDirectory($targetPreviewDir);
                $targetPreview = "{$targetPreviewDir}/{$baseName}.pdf";
                $absPreview = $disk->path($targetPreview);

                if ($this->tryLibreOfficeToPdf($absoluteSource, $disk->path($targetPreviewDir), $absPreview)) {
                    $previewPdfPath = $targetPreview;
                } else {
                    $warnings[] = 'LibreOffice conversion unavailable; generated text-based PDF preview fallback.';
                    $text = $resume->raw_text ?: $this->extractFallbackText($absoluteSource, $ext, $resume->original_filename ?: 'Resume');
                    $this->writeSimplePdfFromText($absPreview, $text ?: 'Preview generated for '.($resume->original_filename ?: 'Resume'));
                    $previewPdfPath = $targetPreview;
                }
            }
        } elseif ($ext === 'txt') {
            if (! $previewPdfPath || ! $disk->exists($previewPdfPath)) {
                $targetPreviewDir = "resumes/previews/{$resume->employee_id}";
                $disk->makeDirectory($targetPreviewDir);
                $targetPreview = "{$targetPreviewDir}/{$baseName}.pdf";
                $text = (string) @file_get_contents($absoluteSource);
                $this->writeSimplePdfFromText($disk->path($targetPreview), $text ?: 'Resume Preview');
                $previewPdfPath = $targetPreview;
            }
        }

        $resume->forceFill([
            'optimized_path' => $optimizedPath,
            'preview_pdf_path' => $previewPdfPath,
        ])->save();

        return [
            'optimized_path' => $optimizedPath,
            'preview_pdf_path' => $previewPdfPath,
            'warnings' => $warnings,
        ];
    }

    /**
     * Resolve absolute path on local (or legacy public) disk for inline preview or download.
     */
    public function resolveAbsoluteFilePath(Resume $resume, string $mode = 'preview'): ?string
    {
        $candidates = $mode === 'download'
            ? array_filter([$resume->original_path, $resume->optimized_path, $resume->preview_pdf_path, $resume->pdf_path, $resume->docx_path])
            : array_filter([$resume->preview_pdf_path, $resume->optimized_path, $resume->original_path, $resume->pdf_path]);

        foreach (['local', 'public'] as $diskName) {
            $disk = Storage::disk($diskName);
            foreach ($candidates as $relativePath) {
                if ($relativePath && $disk->exists($relativePath)) {
                    return $disk->path($relativePath);
                }
            }
        }

        return null;
    }

    /**
     * Resolve private storage path for parser service input.
     */
    public function resolveParserInputPath(Resume $resume): ?string
    {
        return $this->resolveAbsoluteFilePath($resume, 'download');
    }

    private function assertMagicBytesForExtension(string $realPath, string $head, string $extension): void
    {
        if ($extension === 'pdf') {
            if (! str_contains($head, '%PDF-')) {
                throw new ResumeParserException(
                    'Invalid PDF file. File signature does not match PDF specification.',
                    'INVALID_PDF_SIGNATURE',
                    false,
                    422
                );
            }

            return;
        }

        if ($extension === 'docx') {
            if (! str_starts_with($head, "PK\x03\x04") && ! str_starts_with($head, "PK\x05\x06")) {
                throw new ResumeParserException(
                    'Invalid DOCX file. File is not a valid Office Open XML archive.',
                    'INVALID_DOCX_SIGNATURE',
                    false,
                    422
                );
            }

            if (class_exists(ZipArchive::class) && filesize($realPath) > 64) {
                $zip = new ZipArchive;
                if ($zip->open($realPath) === true) {
                    $hasDocXml = $zip->locateName('word/document.xml') !== false
                        || $zip->locateName('[Content_Types].xml') !== false;
                    $zip->close();
                    if (! $hasDocXml) {
                        throw new ResumeParserException(
                            'Invalid DOCX archive structure. Missing word/document.xml.',
                            'INVALID_DOCX_ARCHIVE',
                            false,
                            422
                        );
                    }
                }
            }

            return;
        }

        if ($extension === 'doc') {
            $oleSignature = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";
            if (! str_starts_with($head, $oleSignature) && ! str_starts_with(ltrim($head), '{\\rtf')) {
                throw new ResumeParserException(
                    'Invalid DOC file. File signature does not match MS Word DOC format.',
                    'INVALID_DOC_SIGNATURE',
                    false,
                    422
                );
            }
        }
    }

    private function tryOptimizePdf(string $inputPath, string $outputPath): bool
    {
        if ($this->binaryExists('qpdf')) {
            $process = new Process(['qpdf', '--linearize', '--object-streams=generate', $inputPath, $outputPath]);
            $process->setTimeout(45);
            $process->run();

            if ($process->isSuccessful() && is_file($outputPath) && filesize($outputPath) > 0) {
                return true;
            }
            @unlink($outputPath);
        }

        if ($this->binaryExists('gs')) {
            $process = new Process([
                'gs',
                '-sDEVICE=pdfwrite',
                '-dCompatibilityLevel=1.4',
                '-dPDFSETTINGS=/ebook',
                '-dNOPAUSE',
                '-dQUIET',
                '-dBATCH',
                "-sOutputFile={$outputPath}",
                $inputPath,
            ]);
            $process->setTimeout(60);
            $process->run();

            if ($process->isSuccessful() && is_file($outputPath) && filesize($outputPath) > 0) {
                return true;
            }
            @unlink($outputPath);
        }

        return false;
    }

    private function tryLibreOfficeToPdf(string $inputPath, string $outputDir, string $expectedOutputPath): bool
    {
        $binary = $this->binaryExists('soffice') ? 'soffice' : ($this->binaryExists('libreoffice') ? 'libreoffice' : null);
        if (! $binary) {
            return false;
        }

        $profileDir = sys_get_temp_dir().'/lo_'.Str::uuid()->toString();
        @mkdir($profileDir, 0755, true);

        try {
            $process = new Process([
                $binary,
                '--headless',
                '--norestore',
                "-env:UserInstallation=file://{$profileDir}",
                '--convert-to',
                'pdf',
                '--outdir',
                $outputDir,
                $inputPath,
            ]);
            $process->setTimeout(60);
            $process->run();

            $generatedName = pathinfo($inputPath, PATHINFO_FILENAME).'.pdf';
            $generatedPath = rtrim($outputDir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.$generatedName;

            if ($process->isSuccessful() && is_file($generatedPath) && filesize($generatedPath) > 0) {
                if ($generatedPath !== $expectedOutputPath) {
                    @rename($generatedPath, $expectedOutputPath);
                }

                return is_file($expectedOutputPath) && filesize($expectedOutputPath) > 0;
            }
        } finally {
            $this->removeDirectory($profileDir);
        }

        return false;
    }

    private function binaryExists(string $binary): bool
    {
        $process = new Process(['which', $binary]);
        $process->setTimeout(5);
        $process->run();

        return $process->isSuccessful() && trim($process->getOutput()) !== '';
    }

    private function extractFallbackText(string $path, string $ext, string $filename): string
    {
        if ($ext === 'docx' && class_exists(ZipArchive::class)) {
            $zip = new ZipArchive;
            if ($zip->open($path) === true) {
                $xml = $zip->getFromName('word/document.xml');
                $zip->close();
                if (is_string($xml) && $xml !== '') {
                    $clean = str_replace(['</w:p>', '</w:tr>', '<w:br/>'], "\n", $xml);

                    return trim(html_entity_decode(strip_tags($clean), ENT_QUOTES | ENT_XML1, 'UTF-8'));
                }
            }
        }

        $raw = (string) @file_get_contents($path);
        $readable = trim((string) preg_replace('/[^\x20-\x7E\n\r\t]/', ' ', $raw));

        return $readable !== '' ? $readable : "Resume Document: {$filename}";
    }

    private function writeSimplePdfFromText(string $outputPath, string $text): void
    {
        $lines = preg_split("/\r\n|\r|\n/", wordwrap($text, 88, "\n", true)) ?: ['Resume Preview'];
        $lines = array_slice($lines, 0, 50);

        $contentLines = ['BT', '/F1 11 Tf', '50 760 Td', '14 TL'];
        foreach ($lines as $idx => $line) {
            $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], substr($line, 0, 120));
            $contentLines[] = ($idx === 0 ? '' : 'T* ')."({$safe}) Tj";
        }
        $contentLines[] = 'ET';
        $stream = implode("\n", $contentLines);

        $objects = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
            "4 0 obj\n<< /Length ".strlen($stream)." >>\nstream\n{$stream}\nendstream\nendobj\n",
            "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        @mkdir(dirname($outputPath), 0755, true);
        file_put_contents($outputPath, $pdf);
    }

    private function removeDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $target = $dir.DIRECTORY_SEPARATOR.$item;
            is_dir($target) ? $this->removeDirectory($target) : @unlink($target);
        }
        @rmdir($dir);
    }
}
