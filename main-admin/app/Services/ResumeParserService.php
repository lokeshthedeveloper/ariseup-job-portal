<?php

namespace App\Services;

use App\Models\Skill;
use Illuminate\Support\Facades\Storage;

class ResumeParserService
{
    public function parseFromStorage(string $storagePath, string $originalName = ''): array
    {
        $content = '';
        if (Storage::disk('local')->exists($storagePath)) {
            $content = (string) Storage::disk('local')->get($storagePath);
        } elseif (Storage::disk('public')->exists($storagePath)) {
            $content = (string) Storage::disk('public')->get($storagePath);
        }

        $ext = strtolower(pathinfo($originalName ?: $storagePath, PATHINFO_EXTENSION));
        $text = match ($ext) {
            'txt' => $content,
            'docx' => $this->extractDocxText($content),
            'pdf' => $this->extractPdfText($content),
            default => $this->sanitizeReadableText($content),
        };

        return $this->extractStructuredFields($text, $originalName);
    }

    public function extractStructuredFields(string $text, string $filename = ''): array
    {
        $cleanText = trim((string) preg_replace('/[ \t]+/', ' ', str_replace(["\r\n", "\r"], "\n", $text)));
        $lines = array_values(array_filter(array_map('trim', explode("\n", $cleanText))));

        // Email
        $email = null;
        if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $cleanText, $m)) {
            $email = strtolower($m[0]);
        }

        // Phone number
        $phone = null;
        if (preg_match('/(?:\+?\d{1,3}[\s.-]?)?(?:\(?\d{3,5}\)?[\s.-]?)?\d{3,5}[\s.-]?\d{4,5}/', $cleanText, $m)) {
            $candidatePhone = preg_replace('/\s+/', ' ', trim($m[0]));
            if (strlen(preg_replace('/\D/', '', $candidatePhone)) >= 8) {
                $phone = $candidatePhone;
            }
        }

        // Heuristic name extraction from first non-email, non-heading line
        $firstName = null;
        $lastName = null;
        foreach (array_slice($lines, 0, 5) as $line) {
            if (str_contains($line, '@') || preg_match('/^(resume|curriculum vitae|cv)$/i', $line)) {
                continue;
            }
            if (preg_match('/^[A-Za-z][A-Za-z.\'-]{1,40}(?:\s+[A-Za-z][A-Za-z.\'-]{1,40}){1,2}$/', $line)) {
                $parts = preg_split('/\s+/', $line);
                $firstName = $parts[0] ?? null;
                $lastName = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : null;
                break;
            }
        }

        // Experience years mention
        $expYears = null;
        if (preg_match('/(\d{1,2})\s*\+?\s*(?:years|yrs)\s*(?:of\s*)?(?:experience|exp)?/i', $cleanText, $m)) {
            $expYears = min(40, (int) $m[1]);
        }

        // Address line hint
        $address = null;
        foreach ($lines as $line) {
            if (preg_match('/(?:address|location|city)\s*[:\-]\s*(.+)$/i', $line, $m)) {
                $address = trim($m[1]);
                break;
            }
        }

        // Skills matching against active Master Skills
        $detectedSkills = [];
        try {
            $allSkills = Skill::where('status', 1)->pluck('name', 'id')->all();
            $lower = strtolower($cleanText);
            foreach ($allSkills as $id => $skillName) {
                $needle = strtolower((string) $skillName);
                if ($needle !== '' && preg_match('/(?<![a-z0-9])'.preg_quote($needle, '/').'(?![a-z0-9])/i', $lower)) {
                    $detectedSkills[] = [
                        'skill_id' => $id,
                        'skill_name' => $skillName,
                    ];
                }
            }
        } catch (\Throwable) {
            // Skip if skills table unavailable during unit parsing
        }

        // Employer / experience snippets
        $employerHints = [];
        foreach ($lines as $line) {
            if (preg_match('/\b(Pvt|Ltd|Inc|LLC|Technologies|Solutions|Systems|Corp|Consulting|Studio|Labs)\b/i', $line)) {
                $employerHints[] = mb_substr($line, 0, 140);
                if (count($employerHints) >= 5) {
                    break;
                }
            }
        }

        return [
            'source_file' => $filename,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'mobile_number' => $phone,
            'address' => $address,
            'experience_years' => $expYears,
            'skills' => $detectedSkills,
            'employer_details' => $employerHints,
            'raw_preview' => mb_substr($cleanText, 0, 1500),
            'parsed_at' => now()->toIso8601String(),
        ];
    }

    private function extractDocxText(string $binary): string
    {
        if ($binary === '') {
            return '';
        }

        $offset = 0;
        $length = strlen($binary);
        while (($pos = strpos($binary, "PK\x03\x04", $offset)) !== false && $pos + 30 <= $length) {
            $header = unpack('vversion/vflag/vmethod/vmtime/vmdate/Vcrc/Vcsize/Vusize/vnamelen/vextralen', substr($binary, $pos + 4, 26));
            if (! $header) {
                break;
            }
            $nameStart = $pos + 30;
            $fileName = substr($binary, $nameStart, $header['namelen']);
            $dataStart = $nameStart + $header['namelen'] + $header['extralen'];
            $dataLen = $header['csize'];
            $rawData = $dataLen > 0 ? substr($binary, $dataStart, $dataLen) : '';

            if ($fileName === 'word/document.xml' && $rawData !== '') {
                $xml = $header['method'] === 8 ? @gzinflate($rawData) : $rawData;
                if ($xml !== false) {
                    $xml = str_replace(['</w:p>', '</w:tr>', '<w:br/>'], "\n", $xml);

                    return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
                }
            }

            $offset = max($dataStart + $dataLen, $pos + 4);
        }

        return $this->sanitizeReadableText($binary);
    }

    private function extractPdfText(string $binary): string
    {
        if ($binary === '') {
            return '';
        }

        $collected = [];
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $binary, $streams)) {
            foreach ($streams[1] as $streamData) {
                $decoded = @gzuncompress($streamData);
                if ($decoded === false) {
                    $decoded = @gzinflate($streamData);
                }
                $candidate = $decoded !== false ? $decoded : $streamData;
                if (preg_match_all('/\(([^()]*)\)\s*Tj/i', $candidate, $strings)) {
                    $collected[] = implode(' ', $strings[1]);
                } elseif (preg_match_all('/\[(.*?)\]\s*TJ/s', $candidate, $arrays)) {
                    foreach ($arrays[1] as $item) {
                        if (preg_match_all('/\(([^()]*)\)/', $item, $sub)) {
                            $collected[] = implode('', $sub[1]);
                        }
                    }
                }
            }
        }

        if (! empty($collected)) {
            return implode("\n", $collected);
        }

        if (preg_match_all('/\(([^()]{3,})\)/', $binary, $fallback)) {
            return implode(' ', $fallback[1]);
        }

        return $this->sanitizeReadableText($binary);
    }

    private function sanitizeReadableText(string $raw): string
    {
        return trim((string) preg_replace('/[^\P{C}\n\t]+/u', ' ', $raw));
    }
}
