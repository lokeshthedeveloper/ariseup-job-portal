<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class IndustrySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();

        $path = database_path('seeders/data/industries.csv');

        if (! file_exists($path)) {
            if (isset($this->command)) {
                $this->command->error("File not found: $path");
            }

            return;
        }

        $file = fopen($path, 'r');
        $headers = fgetcsv($file);

        if (! $headers) {
            if (isset($this->command)) {
                $this->command->error('CSV file is empty or invalid header format.');
            }
            fclose($file);

            return;
        }

        // Clean headers (remove BOM or extra whitespace)
        $headers = array_map(function ($header) {
            return trim(preg_replace('/[\x00-\x1F\x7F\xEF\xBB\xBF]/', '', $header));
        }, $headers);

        $existingCodes = DB::table('industries')->pluck('code')->toArray();
        $usedCodesMap = array_flip($existingCodes);

        $data = [];
        $chunkSize = 100;
        $now = now();

        while (($row = fgetcsv($file)) !== false) {
            if (count($row) < count($headers)) {
                continue;
            }

            $rowData = array_combine($headers, $row);

            $id = (int) $rowData['id'];
            $name = trim($rowData['name']);
            $status = isset($rowData['status']) ? (int) $rowData['status'] : 1;

            // Generate a unique uppercase code based on industry name
            $baseCode = Str::upper(Str::slug($name, '_'));
            if (empty($baseCode)) {
                $baseCode = 'IND_'.$id;
            }

            $code = $baseCode;
            $counter = 1;
            while (isset($usedCodesMap[$code])) {
                $code = $baseCode.'_'.$counter;
                $counter++;
            }
            $usedCodesMap[$code] = true;

            $data[] = [
                'id' => $id,
                'name' => $name,
                'code' => $code,
                'status' => $status,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($data) >= $chunkSize) {
                $this->insertNewRows($data);
                $data = [];
            }
        }

        if (! empty($data)) {
            $this->insertNewRows($data);
        }

        fclose($file);
        Schema::enableForeignKeyConstraints();

        if (isset($this->command)) {
            $this->command->info("Imported industries successfully from $path");
        }
    }

    /**
     * Insert rows that do not already exist in the database table.
     */
    private function insertNewRows(array $data): void
    {
        $chunkIds = array_column($data, 'id');
        $existingIds = DB::table('industries')->whereIn('id', $chunkIds)->pluck('id')->toArray();
        $existingIdsMap = array_flip($existingIds);

        $newRows = [];
        foreach ($data as $row) {
            if (! isset($existingIdsMap[$row['id']])) {
                $newRows[] = $row;
            }
        }

        if (! empty($newRows)) {
            DB::table('industries')->insert($newRows);
        }
    }
}
