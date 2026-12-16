<?php

namespace App\Services;

class ResumeAtsScorerService
{
    public function evaluate(array $sectionsData, ?string $coverLetter = null): array
    {
        $ats = 0;
        $complete = 0;
        $suggestions = [];

        $summary = trim((string) ($sectionsData['summary'] ?? ''));
        $skills = is_array($sectionsData['skills'] ?? null) ? $sectionsData['skills'] : [];
        $experience = is_array($sectionsData['experience'] ?? null) ? $sectionsData['experience'] : [];
        $education = is_array($sectionsData['education'] ?? null) ? $sectionsData['education'] : [];
        $projects = is_array($sectionsData['projects'] ?? null) ? $sectionsData['projects'] : [];
        $certifications = is_array($sectionsData['certifications'] ?? null) ? $sectionsData['certifications'] : [];
        $languages = is_array($sectionsData['languages'] ?? null) ? $sectionsData['languages'] : [];
        $links = is_array($sectionsData['social_links'] ?? null) ? $sectionsData['social_links'] : [];

        // Summary (20 pts)
        $summaryWords = str_word_count($summary);
        if ($summaryWords >= 25) {
            $ats += 20;
            $complete += 20;
        } elseif ($summaryWords > 0) {
            $ats += 10;
            $complete += 12;
            $suggestions[] = 'Expand your professional summary to 30+ words highlighting role focus and key results.';
        } else {
            $suggestions[] = 'Add a concise professional summary to establish relevance for recruiters.';
        }

        // Skills (25 pts)
        $skillCount = count(array_filter($skills));
        if ($skillCount >= 6) {
            $ats += 25;
            $complete += 20;
        } elseif ($skillCount >= 3) {
            $ats += 15;
            $complete += 14;
            $suggestions[] = 'Add at least 6 relevant technical and domain skills to improve keyword match rates.';
        } else {
            $suggestions[] = 'List key job-relevant skills so automated ATS parsers rank your resume higher.';
        }

        // Work Experience & Quantified Impact (25 pts)
        if (count($experience) >= 1) {
            $complete += 25;
            $joinedExp = json_encode($experience);
            $hasMetrics = (bool) preg_match('/\d+%|\$\d+|\d+\+?\s*(?:users|clients|projects|team|years|hrs)/i', (string) $joinedExp);
            $ats += $hasMetrics ? 25 : 16;
            if (! $hasMetrics) {
                $suggestions[] = 'Include measurable outcomes (numbers, percentages, or scale) in your work experience bullets.';
            }
        } else {
            $suggestions[] = 'Add internships or work experience roles, or highlight shipped projects for fresher applications.';
        }

        // Education (15 pts)
        if (count($education) >= 1) {
            $ats += 15;
            $complete += 15;
        } else {
            $suggestions[] = 'Add at least one academic degree or certification under Education.';
        }

        // Projects & Certifications & Links (15 pts)
        if (count($projects) >= 1 || count($certifications) >= 1) {
            $ats += 10;
            $complete += 12;
        } else {
            $suggestions[] = 'Add 1–2 notable projects or certifications to demonstrate hands-on expertise.';
        }

        if (count($languages) >= 1 || count($links) >= 1 || ! empty($coverLetter)) {
            $ats += 5;
            $complete += 8;
        } else {
            $suggestions[] = 'Include LinkedIn/GitHub/Portfolio URLs or spoken languages for a complete profile.';
        }

        return [
            'ats_score' => min(100, $ats),
            'completeness_score' => min(100, $complete),
            'ai_suggestions' => $suggestions,
        ];
    }
}
