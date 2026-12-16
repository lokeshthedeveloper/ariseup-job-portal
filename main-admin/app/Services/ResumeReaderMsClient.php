<?php

namespace App\Services;

use App\Exceptions\ResumeParserException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class ResumeReaderMsClient
{
    public function baseUrl(): string
    {
        return rtrim((string) config('services.resume_parser.url', 'http://host.docker.internal:8000'), '/');
    }

    /**
     * Check ResumeReaderMs microservice health endpoint.
     */
    public function healthCheck(): array
    {
        try {
            $response = Http::connectTimeout(2)
                ->timeout(3)
                ->acceptJson()
                ->get($this->baseUrl().'/health');

            return [
                'healthy' => $response->successful(),
                'status_code' => $response->status(),
                'body' => $response->json(),
                'url' => $this->baseUrl(),
            ];
        } catch (Throwable $e) {
            return [
                'healthy' => false,
                'status_code' => null,
                'error' => $e->getMessage(),
                'url' => $this->baseUrl(),
            ];
        }
    }

    /**
     * Send resume binary to ResumeReaderMs POST /parse-cv and return normalized structured output.
     *
     * @throws ResumeParserException
     */
    public function parseFile(string $absolutePath, string $filename): array
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            throw new ResumeParserException(
                "Resume file is missing or unreadable at path: {$filename}",
                'RESUME_FILE_MISSING',
                false,
                422
            );
        }

        $connectTimeout = (int) config('services.resume_parser.connect_timeout', 5);
        $timeout = (int) config('services.resume_parser.timeout', 30);

        $stream = @fopen($absolutePath, 'rb');
        if ($stream === false) {
            throw new ResumeParserException(
                "Unable to open resume stream for {$filename}.",
                'RESUME_STREAM_ERROR',
                false,
                422
            );
        }

        try {
            $response = Http::connectTimeout($connectTimeout)
                ->timeout($timeout)
                ->acceptJson()
                ->attach('file', $stream, $filename)
                ->post($this->baseUrl().'/parse-cv');
        } catch (ConnectionException $e) {
            throw new ResumeParserException(
                'ResumeReaderMs connection failed or timed out: '.$e->getMessage(),
                'PARSER_CONNECTION_FAILED',
                true,
                503
            );
        } catch (Throwable $e) {
            throw new ResumeParserException(
                'Unexpected error calling ResumeReaderMs: '.$e->getMessage(),
                'PARSER_REQUEST_EXCEPTION',
                true,
                502
            );
        } finally {
            if (is_resource($stream)) {
                @fclose($stream);
            }
        }

        if ($response->serverError() || $response->status() === 429 || $response->status() === 408) {
            throw new ResumeParserException(
                'ResumeReaderMs returned transient HTTP '.$response->status().'.',
                'PARSER_HTTP_'.$response->status(),
                true,
                $response->status()
            );
        }

        if (! $response->successful()) {
            $detail = (string) ($response->json('detail') ?? $response->body() ?? 'Bad parser response');

            throw new ResumeParserException(
                'ResumeReaderMs rejected file (HTTP '.$response->status().'): '.$detail,
                'PARSER_REJECTED',
                false,
                $response->status()
            );
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            throw new ResumeParserException(
                'ResumeReaderMs returned malformed non-JSON payload.',
                'PARSER_MALFORMED_RESPONSE',
                true,
                502
            );
        }

        return $this->normalizeResponsePayload($payload, $filename);
    }

    /**
     * Normalize dynamic parser response shapes cleanly.
     */
    public function normalizeResponsePayload(array $payload, string $filename): array
    {
        $parsed = is_array($payload['parsed_data'] ?? null) ? $payload['parsed_data'] : [];
        $sections = is_array($parsed['sections'] ?? null) ? $parsed['sections'] : [];
        $rawText = trim((string) ($payload['raw_text'] ?? ''));

        $skills = $this->normalizeStringList($parsed['skills'] ?? ($sections['skills'] ?? []));
        $education = $this->normalizeMixedList($parsed['education'] ?? ($sections['education'] ?? []));
        $experience = $this->normalizeMixedList($parsed['experience'] ?? ($sections['experience'] ?? []));

        return [
            'raw_text' => $rawText,
            'file_type' => $payload['file_type'] ?? pathinfo($filename, PATHINFO_EXTENSION),
            'file_size' => (int) ($payload['file_size'] ?? 0),
            'parsed_name' => $this->nullableTrimmed($parsed['name'] ?? null),
            'parsed_email' => $this->nullableTrimmed($parsed['email'] ?? null),
            'parsed_phone' => $this->nullableTrimmed($parsed['phone'] ?? null),
            'parsed_skills' => $skills,
            'parsed_experience' => $experience,
            'parsed_education' => $education,
            'parsed_sections' => $sections,
            'parser_metadata' => [
                'source' => 'ResumeReaderMs',
                'source_filename' => $filename,
                'section_keys' => array_keys($sections),
                'raw_text_length' => strlen($rawText),
                'parsed_at' => now()->toIso8601String(),
            ],
        ];
    }

    private function nullableTrimmed(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * @return array<int, string>
     */
    private function normalizeStringList(mixed $items): array
    {
        if (is_string($items)) {
            $items = preg_split('/[,;\n|]+/', $items) ?: [];
        }
        if (! is_array($items)) {
            return [];
        }

        $clean = [];
        foreach ($items as $item) {
            $label = is_array($item)
                ? trim((string) ($item['name'] ?? $item['skill'] ?? $item['title'] ?? ''))
                : trim((string) $item);
            if ($label !== '' && mb_strlen($label) <= 120) {
                $clean[$label] = true;
            }
        }

        return array_keys($clean);
    }

    /**
     * @return array<int, array<string, mixed>|string>
     */
    private function normalizeMixedList(mixed $items): array
    {
        if (is_string($items)) {
            $lines = array_filter(array_map('trim', preg_split("/\r\n|\r|\n/", $items) ?: []));

            return array_values($lines);
        }

        return is_array($items) ? array_values($items) : [];
    }
}
