<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\JobApplication;
use App\Models\OfferLetter;
use App\Models\Resume;

class DocumentExportService
{
    public function buildPdf(Resume $resume, Employee $employee, ?EmployeeProfile $profile): string
    {
        return $this->compilePdfDocument($this->flattenLines($resume, $employee, $profile));
    }

    public function buildOfferPdf(OfferLetter $offer, JobApplication $application): string
    {
        $companyName = $application->jobPosting?->display_company_name ?: 'Hiring Portal';
        $candidateName = $application->employee?->fullname ?: 'Candidate';
        $jobTitle = $application->jobPosting?->title ?: 'Role';

        $lines = [
            "OFFER OF EMPLOYMENT - {$companyName}",
            str_repeat('=', 60),
            '',
            "Date: " . now()->format('d M Y'),
            "Candidate: {$candidateName}",
            "Position: {$jobTitle}",
            $offer->offered_ctc ? "Compensation: {$offer->currency} " . number_format((float) $offer->offered_ctc, 2) . ' per annum' : null,
            $offer->joining_date ? 'Expected Joining Date: ' . $offer->joining_date->format('d M Y') : null,
            $offer->expiry_date ? 'Offer Valid Until: ' . $offer->expiry_date->format('d M Y') : null,
            '',
            '--- OFFER DETAILS ---',
        ];

        foreach (explode("\n", (string) $offer->letter_content) as $row) {
            $lines[] = $row;
        }

        $lines[] = '';
        $lines[] = "Status: " . strtoupper($offer->status);

        return $this->compilePdfDocument(array_values(array_filter($lines, fn ($l) => $l !== null)));
    }

    public function buildInvoicePdf(\App\Models\Invoice $invoice, ?\App\Models\Company $company = null): string
    {
        $issuer = $company?->name ?: config('app.name', 'Ariseup Job Portal ERP');
        $lines = [
            strtoupper($issuer) . " - TAX INVOICE",
            str_repeat('=', 60),
            '',
            "Invoice Number: {$invoice->invoice_number}",
            "Issued Date: " . optional($invoice->issued_at)->format('d M Y H:i'),
            "Status: " . strtoupper($invoice->status),
            "Billed To: {$invoice->billed_to_name}",
            $invoice->billed_to_email ? "Email: {$invoice->billed_to_email}" : null,
            '',
            '--- LINE ITEMS ---',
        ];

        foreach ((array) $invoice->line_items as $item) {
            $desc = $item['description'] ?? 'Subscription Plan';
            $qty = $item['qty'] ?? 1;
            $unit = number_format((float) ($item['unit_price'] ?? 0), 2);
            $lines[] = "- {$desc} x{$qty} ({$invoice->currency} {$unit})";
        }

        $lines[] = '';
        $lines[] = "Subtotal: {$invoice->currency} " . number_format((float) $invoice->subtotal, 2);
        $lines[] = "Tax: {$invoice->currency} " . number_format((float) $invoice->tax_amount, 2);
        $lines[] = "Total Paid: {$invoice->currency} " . number_format((float) $invoice->total_amount, 2);

        return $this->compilePdfDocument(array_values(array_filter($lines, fn ($l) => $l !== null)));
    }

    private function compilePdfDocument(array $lines): string
    {
        $wrappedLines = [];
        foreach ($lines as $line) {
            foreach (explode("\n", wordwrap((string) $line, 86, "\n", true)) as $chunk) {
                $wrappedLines[] = $chunk;
            }
        }

        $pages = array_chunk($wrappedLines, 44);
        if (empty($pages)) {
            $pages = [['Document']];
        }

        $objects = [];
        $pageObjectIds = [];
        $nextId = 4;

        $pageContents = [];
        foreach ($pages as $pageLines) {
            $pageObjId = $nextId++;
            $contentObjId = $nextId++;
            $pageObjectIds[] = $pageObjId;
            $pageContents[] = [$pageObjId, $contentObjId, $pageLines];
        }

        $kidsRef = implode(' ', array_map(fn ($id) => "{$id} 0 R", $pageObjectIds));
        $objects[1] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[2] = "2 0 obj\n<< /Type /Pages /Kids [ {$kidsRef} ] /Count " . count($pageObjectIds) . " >>\nendobj\n";
        $objects[3] = "3 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";

        foreach ($pageContents as [$pageObjId, $contentObjId, $pageLines]) {
            $stream = "BT\n/F1 11 Tf\n50 760 Td\n15 TL\n";
            foreach ($pageLines as $idx => $line) {
                $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $this->asciiSafe($line));
                $stream .= $idx === 0 ? "({$escaped}) Tj\n" : "T* ({$escaped}) Tj\n";
            }
            $stream .= "ET\n";

            $objects[$pageObjId] = "{$pageObjId} 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R >> >> /Contents {$contentObjId} 0 R >>\nendobj\n";
            $objects[$contentObjId] = "{$contentObjId} 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n{$stream}endstream\nendobj\n";
        }

        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $obj) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $obj;
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    public function buildDocx(Resume $resume, Employee $employee, ?EmployeeProfile $profile): string
    {
        $lines = $this->flattenLines($resume, $employee, $profile);
        $paragraphs = '';
        foreach ($lines as $idx => $line) {
            $escaped = htmlspecialchars($line, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            if ($idx === 0) {
                $paragraphs .= '<w:p><w:r><w:rPr><w:b/><w:sz w:val="32"/></w:rPr><w:t>' . $escaped . '</w:t></w:r></w:p>';
            } elseif (str_starts_with($line, '--- ')) {
                $heading = htmlspecialchars(trim(str_replace(['--- ', ' ---'], '', $line)), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $paragraphs .= '<w:p><w:r><w:rPr><w:b/><w:sz w:val="24"/></w:rPr><w:t>' . $heading . '</w:t></w:r></w:p>';
            } else {
                $paragraphs .= '<w:p><w:r><w:t xml:space="preserve">' . $escaped . '</w:t></w:r></w:p>';
            }
        }

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>' . $paragraphs . '<w:sectPr/></w:body></w:document>';

        return $this->packZipEntries([
            '[Content_Types].xml' => $contentTypes,
            '_rels/.rels' => $rels,
            'word/document.xml' => $documentXml,
        ]);
    }

    private function flattenLines(Resume $resume, Employee $employee, ?EmployeeProfile $profile): array
    {
        $sections = is_array($resume->sections_data) ? $resume->sections_data : [];
        $lines = [
            $employee->fullname . ($profile?->headline ? ' - ' . $profile->headline : ''),
            trim(collect([$employee->email, $employee->mobile_number, $profile?->address_line])->filter()->implode(' | ')),
            '',
        ];

        if (!empty($sections['summary'])) {
            $lines[] = '--- PROFESSIONAL SUMMARY ---';
            $lines[] = (string) $sections['summary'];
            $lines[] = '';
        }

        if (!empty($sections['skills']) && is_array($sections['skills'])) {
            $lines[] = '--- SKILLS ---';
            $skillLabels = array_map(fn ($s) => is_array($s) ? ($s['name'] ?? $s['skill_name'] ?? '') : (string) $s, $sections['skills']);
            $lines[] = implode(', ', array_filter($skillLabels));
            $lines[] = '';
        }

        if (!empty($sections['experience']) && is_array($sections['experience'])) {
            $lines[] = '--- EXPERIENCE ---';
            foreach ($sections['experience'] as $exp) {
                if (is_array($exp)) {
                    $title = trim(($exp['role'] ?? $exp['designation_name'] ?? '') . ' at ' . ($exp['company'] ?? $exp['organization_name'] ?? ''));
                    $period = trim(($exp['start_date'] ?? '') . ' - ' . ($exp['end_date'] ?? 'Present'));
                    $lines[] = trim($title . ($period !== ' - ' ? " ({$period})" : ''));
                    if (!empty($exp['description'])) {
                        $lines[] = '  • ' . $exp['description'];
                    }
                } else {
                    $lines[] = '• ' . (string) $exp;
                }
            }
            $lines[] = '';
        }

        if (!empty($sections['education']) && is_array($sections['education'])) {
            $lines[] = '--- EDUCATION ---';
            foreach ($sections['education'] as $edu) {
                if (is_array($edu)) {
                    $lines[] = trim(($edu['degree'] ?? $edu['course_name'] ?? '') . ' - ' . ($edu['institution'] ?? $edu['institute_name'] ?? '') . ' ' . ($edu['year'] ?? $edu['completion_year'] ?? ''));
                } else {
                    $lines[] = '• ' . (string) $edu;
                }
            }
            $lines[] = '';
        }

        if (!empty($sections['projects']) && is_array($sections['projects'])) {
            $lines[] = '--- PROJECTS ---';
            foreach ($sections['projects'] as $proj) {
                if (is_array($proj)) {
                    $lines[] = ($proj['title'] ?? $proj['project_title'] ?? 'Project') . (!empty($proj['description']) ? ': ' . $proj['description'] : '');
                } else {
                    $lines[] = '• ' . (string) $proj;
                }
            }
            $lines[] = '';
        }

        if (!empty($resume->cover_letter_text)) {
            $lines[] = '--- COVER LETTER ---';
            $lines[] = $resume->cover_letter_text;
        }

        return array_values(array_filter($lines, fn ($l) => $l !== null));
    }

    private function asciiSafe(string $text): string
    {
        return preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? '';
    }

    private function packZipEntries(array $files): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;

        foreach ($files as $name => $content) {
            $nameLen = strlen($name);
            $size = strlen($content);
            $crc = crc32($content) & 0xffffffff;

            $localHeader = "\x50\x4b\x03\x04\x0a\x00\x00\x00\x00\x00\x00\x00\x21\x00"
                . pack('VVVvv', $crc, $size, $size, $nameLen, 0)
                . $name;

            $centralHeader = "\x50\x4b\x01\x02\x14\x00\x0a\x00\x00\x00\x00\x00\x00\x00\x21\x00"
                . pack('VVVvvvvvVV', $crc, $size, $size, $nameLen, 0, 0, 0, 0, 0, $offset)
                . $name;

            $localData .= $localHeader . $content;
            $centralDir .= $centralHeader;
            $offset += strlen($localHeader) + $size;
        }

        $count = count($files);
        $endRecord = "\x50\x4b\x05\x06\x00\x00\x00\x00"
            . pack('vvVVv', $count, $count, strlen($centralDir), strlen($localData), 0);

        return $localData . $centralDir . $endRecord;
    }
}
