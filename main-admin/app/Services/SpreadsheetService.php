<?php

namespace App\Services;

class SpreadsheetService
{
    public function sampleTemplateHeaders(): array
    {
        return [
            'Full name',
            'Email',
            'Mobile number',
            'Experience',
            'Skills',
            'Location',
            'Headline',
            'Resume reference',
        ];
    }

    public function sampleTemplateRows(): array
    {
        return [
            ['Ananya Sharma', 'ananya.sharma@example.com', '+919876543210', '5', 'Laravel, Vue 3, PostgreSQL', 'Bengaluru', 'Senior Full Stack Engineer', 'https://example.com/resumes/ananya.pdf'],
            ['Rahul Verma', 'rahul.verma@example.com', '+919811122233', '3', 'React, TypeScript, Node.js', 'Pune', 'Frontend Developer', 'rahul_verma_cv.pdf'],
        ];
    }

    /**
     * Parse CSV or XLSX binary into normalized associative rows indexed by column header.
     *
     * @return array<int, array{row_number: int, data: array<string, string>}>
     */
    public function parseFile(string $binary, string $extension): array
    {
        $ext = strtolower(trim($extension));

        $grid = match ($ext) {
            'xlsx' => $this->parseXlsxGrid($binary),
            'csv', 'txt' => $this->parseCsvGrid($binary),
            default => throw new \InvalidArgumentException("Unsupported spreadsheet format: {$ext}. Upload CSV or XLSX."),
        };

        if (count($grid) < 2) {
            return [];
        }

        $rawHeaders = array_shift($grid);
        $headers = array_map(fn ($h) => $this->normalizeHeader((string) $h), $rawHeaders);

        $rows = [];
        foreach ($grid as $idx => $cells) {
            $rowNum = $idx + 2;
            $assoc = [];
            $hasContent = false;

            foreach ($headers as $colIdx => $key) {
                if ($key === '') {
                    continue;
                }
                $val = trim((string) ($cells[$colIdx] ?? ''));
                if ($val !== '') {
                    $hasContent = true;
                }
                $assoc[$key] = $val;
            }

            if ($hasContent) {
                $rows[] = [
                    'row_number' => $rowNum,
                    'data' => $assoc,
                ];
            }
        }

        return $rows;
    }

    public function buildCsv(array $headers, array $rows): string
    {
        $fh = fopen('php://temp', 'r+b');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, $headers);
        foreach ($rows as $row) {
            fputcsv($fh, array_map(fn ($v) => (string) ($v ?? ''), $row));
        }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }

    /**
     * Build a strictly valid OOXML .xlsx file in pure PHP using PKZIP STORE entries + CRC32.
     */
    public function buildXlsx(array $headers, array $rows, string $sheetName = 'Candidates'): string
    {
        $safeSheet = htmlspecialchars(mb_substr($sheetName, 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $allRows = array_merge([$headers], $rows);

        $sheetRowsXml = '';
        foreach ($allRows as $rIdx => $rowValues) {
            $rowNumber = $rIdx + 1;
            $cellsXml = '';
            foreach (array_values($rowValues) as $cIdx => $cellValue) {
                $colRef = $this->columnLetters($cIdx + 1) . $rowNumber;
                $escaped = htmlspecialchars((string) ($cellValue ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $cellsXml .= '<c r="' . $colRef . '" t="inlineStr"><is><t>' . $escaped . '</t></is></c>';
            }
            $sheetRowsXml .= '<row r="' . $rowNumber . '">' . $cellsXml . '</row>';
        }

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $safeSheet . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';

        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '</Relationships>';

        $sheet1 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>' . $sheetRowsXml . '</sheetData>'
            . '</worksheet>';

        return $this->packZipEntries([
            '[Content_Types].xml' => $contentTypes,
            '_rels/.rels' => $rootRels,
            'xl/workbook.xml' => $workbook,
            'xl/_rels/workbook.xml.rels' => $workbookRels,
            'xl/worksheets/sheet1.xml' => $sheet1,
        ]);
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function parseCsvGrid(string $binary): array
    {
        $binary = preg_replace('/^\xEF\xBB\xBF/', '', $binary) ?? $binary;
        $fh = fopen('php://temp', 'r+b');
        fwrite($fh, $binary);
        rewind($fh);

        $rows = [];
        while (($row = fgetcsv($fh)) !== false) {
            if ($row !== [null]) {
                $rows[] = array_map(fn ($v) => (string) ($v ?? ''), $row);
            }
        }
        fclose($fh);

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function parseXlsxGrid(string $binary): array
    {
        $entries = $this->unpackZipEntries($binary);
        if (empty($entries)) {
            throw new \InvalidArgumentException('Invalid or corrupted XLSX archive.');
        }

        $sharedStrings = [];
        if (isset($entries['xl/sharedStrings.xml'])) {
            $ssXml = @simplexml_load_string($entries['xl/sharedStrings.xml']);
            if ($ssXml) {
                foreach ($ssXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $buf = '';
                        foreach ($si->r as $run) {
                            $buf .= (string) ($run->t ?? '');
                        }
                        $sharedStrings[] = $buf;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $sheetXmlString = $entries['xl/worksheets/sheet1.xml'] ?? null;
        if (!$sheetXmlString) {
            foreach ($entries as $path => $content) {
                if (str_starts_with($path, 'xl/worksheets/sheet') && str_ends_with($path, '.xml')) {
                    $sheetXmlString = $content;
                    break;
                }
            }
        }

        if (!$sheetXmlString) {
            return [];
        }

        $sheetXml = @simplexml_load_string($sheetXmlString);
        if (!$sheetXml || !isset($sheetXml->sheetData->row)) {
            return [];
        }

        $grid = [];
        foreach ($sheetXml->sheetData->row as $row) {
            $cells = [];
            $maxCol = 0;
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $colIndex = $ref !== '' ? $this->columnIndexFromRef($ref) : count($cells);
                $maxCol = max($maxCol, $colIndex);
                $type = (string) ($c['t'] ?? '');

                $value = '';
                if ($type === 's') {
                    $idx = (int) ((string) ($c->v ?? 0));
                    $value = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($c->is->t)) {
                        $value = (string) $c->is->t;
                    } elseif (isset($c->is->r)) {
                        foreach ($c->is->r as $run) {
                            $value .= (string) ($run->t ?? '');
                        }
                    }
                } else {
                    $value = (string) ($c->v ?? '');
                }
                $cells[$colIndex] = $value;
            }

            if ($cells !== []) {
                $ordered = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $ordered[] = $cells[$i] ?? '';
                }
                $grid[] = $ordered;
            }
        }

        return $grid;
    }

    private function normalizeHeader(string $header): string
    {
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $header) ?? '', '_'));

        return match ($slug) {
            'name', 'full_name', 'fullname', 'candidate_name' => 'full_name',
            'email', 'email_address', 'candidate_email' => 'email',
            'mobile', 'mobile_number', 'phone', 'phone_number', 'contact_number', 'candidate_phone' => 'mobile_number',
            'experience', 'experience_years', 'total_experience', 'yrs' => 'experience',
            'skills', 'key_skills', 'skill_set' => 'skills',
            'location', 'city', 'current_location', 'address' => 'location',
            'headline', 'title', 'current_role', 'designation' => 'headline',
            'resume', 'resume_reference', 'resume_url', 'resume_file', 'cv' => 'resume_reference',
            default => $slug,
        };
    }

    private function columnLetters(int $index): string
    {
        $letters = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letters = chr(65 + $mod) . $letters;
            $index = (int) (($index - 1) / 26);
        }

        return $letters ?: 'A';
    }

    private function columnIndexFromRef(string $ref): int
    {
        $letters = preg_replace('/[^A-Z]/i', '', strtoupper($ref)) ?? 'A';
        $idx = 0;
        foreach (str_split($letters) as $ch) {
            $idx = $idx * 26 + (ord($ch) - 64);
        }

        return max(0, $idx - 1);
    }

    /**
     * Pack entries into a valid STORE PKZIP archive.
     *
     * @param array<string, string> $files
     */
    private function packZipEntries(array $files): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;

        foreach ($files as $name => $content) {
            $len = strlen($content);
            $crc = crc32($content) & 0xFFFFFFFF;
            $nameLen = strlen($name);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50, // local file header signature
                20,         // version needed
                0,          // flags
                0,          // method = STORE
                0,          // mod time
                0,          // mod date
                $crc,
                $len,
                $len,
                $nameLen,
                0           // extra len
            );

            $centralHeader = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50, // central dir signature
                20,         // version made by
                20,         // version needed
                0,          // flags
                0,          // method = STORE
                0,          // mod time
                0,          // mod date
                $crc,
                $len,
                $len,
                $nameLen,
                0,          // extra len
                0,          // comment len
                0,          // disk start
                0,          // internal attrs
                0,          // external attrs
                $offset     // local header offset
            );

            $localData .= $localHeader . $name . $content;
            $centralDir .= $centralHeader . $name;
            $offset += strlen($localHeader) + $nameLen + $len;
            $count++;
        }

        $eocd = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $count,
            $count,
            strlen($centralDir),
            $offset,
            0
        );

        return $localData . $centralDir . $eocd;
    }

    /**
     * Unpack STORE or DEFLATE entries from a PKZIP archive using its Central Directory when present.
     *
     * @return array<string, string>
     */
    private function unpackZipEntries(string $binary): array
    {
        $entries = [];
        $eocdPos = strrpos($binary, "PK\x05\x06");

        if ($eocdPos !== false && $eocdPos + 22 <= strlen($binary)) {
            $eocd = unpack('Vsig/vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLen', substr($binary, $eocdPos, 22));
            if ($eocd && isset($eocd['cdOffset'], $eocd['totalEntries'])) {
                $pos = (int) $eocd['cdOffset'];
                for ($i = 0; $i < (int) $eocd['totalEntries']; $i++) {
                    if ($pos + 46 > strlen($binary) || substr($binary, $pos, 4) !== "PK\x01\x02") {
                        break;
                    }
                    $cd = unpack('Vsig/vverMade/vverNeed/vflag/vmethod/vmtime/vmdate/Vcrc/Vcsize/Vusize/vnamelen/vextralen/vcommentlen/vdisk/vintern/Vextern/Voffset', substr($binary, $pos, 46));
                    if (!$cd) {
                        break;
                    }
                    $name = substr($binary, $pos + 46, $cd['namelen']);
                    $pos += 46 + $cd['namelen'] + $cd['extralen'] + $cd['commentlen'];

                    $lhOffset = (int) $cd['offset'];
                    if ($lhOffset + 30 > strlen($binary) || substr($binary, $lhOffset, 4) !== "PK\x03\x04") {
                        continue;
                    }
                    $lh = unpack('Vsig/vver/vflag/vmethod/vmtime/vmdate/Vcrc/Vcsize/Vusize/vnamelen/vextralen', substr($binary, $lhOffset, 30));
                    if (!$lh) {
                        continue;
                    }
                    $dataStart = $lhOffset + 30 + $lh['namelen'] + $lh['extralen'];
                    $raw = $cd['csize'] > 0 ? substr($binary, $dataStart, $cd['csize']) : '';
                    $decoded = match ((int) $cd['method']) {
                        0 => $raw,
                        8 => @gzinflate($raw) ?: '',
                        default => '',
                    };
                    $entries[$name] = $decoded;
                }

                if (!empty($entries)) {
                    return $entries;
                }
            }
        }

        // Fallback local header walk
        $offset = 0;
        $length = strlen($binary);
        while (($pos = strpos($binary, "PK\x03\x04", $offset)) !== false && $pos + 30 <= $length) {
            $header = unpack('vversion/vflag/vmethod/vmtime/vmdate/Vcrc/Vcsize/Vusize/vnamelen/vextralen', substr($binary, $pos + 4, 26));
            if (!$header) {
                break;
            }
            $nameStart = $pos + 30;
            $name = substr($binary, $nameStart, $header['namelen']);
            $dataStart = $nameStart + $header['namelen'] + $header['extralen'];
            $dataLen = (int) $header['csize'];
            $raw = $dataLen > 0 ? substr($binary, $dataStart, $dataLen) : '';
            $entries[$name] = (int) $header['method'] === 8 ? (@gzinflate($raw) ?: '') : $raw;
            $offset = max($dataStart + $dataLen, $pos + 4);
        }

        return $entries;
    }
}
