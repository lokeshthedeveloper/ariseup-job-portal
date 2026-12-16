<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EducationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();

        // Import Educations
        $this->importCsv('seeders/data/educations.csv', 'educations');

        // Import Courses
        $this->importCsv('seeders/data/courses.csv', 'courses');

        // Import Specializations
        $this->importCsv('seeders/data/specializations.csv', 'specializations');

        // Import Universities
        $this->importCsv('seeders/data/universities.csv', 'universities');

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Import a CSV file into a database table.
     */
    private function importCsv(string $relativePath, string $table): void
    {
        $path = database_path($relativePath);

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
                $this->command->error("CSV file is empty or invalid header format for $table.");
            }
            fclose($file);

            return;
        }

        // Clean headers (remove BOM or extra whitespace)
        $headers = array_map(function ($header) {
            return trim(preg_replace('/[\x00-\x1F\x7F\xEF\xBB\xBF]/', '', $header));
        }, $headers);

        $data = [];
        $chunkSize = 1000;
        $now = now();

        while (($row = fgetcsv($file)) !== false) {
            if (count($row) < count($headers)) {
                continue;
            }

            $rowData = array_combine($headers, $row);

            // Add timestamps
            $rowData['created_at'] = $now;
            $rowData['updated_at'] = $now;

            $data[] = $rowData;

            if (count($data) >= $chunkSize) {
                $this->insertNewRows($table, $data);
                $data = [];
            }
        }

        if (! empty($data)) {
            $this->insertNewRows($table, $data);
        }

        fclose($file);

        if (isset($this->command)) {
            $this->command->info("Imported $table successfully from $path");
        }
    }

    /**
     * Insert rows that do not already exist in the database table.
     */
    private function insertNewRows(string $table, array $data): void
    {
        $chunkIds = array_column($data, 'id');
        $existingIds = DB::table($table)->whereIn('id', $chunkIds)->pluck('id')->toArray();
        $existingIdsMap = array_flip($existingIds);

        $newRows = [];
        foreach ($data as $row) {
            if (! isset($existingIdsMap[$row['id']])) {
                $newRows[] = $row;
            }
        }

        if (! empty($newRows)) {
            DB::table($table)->insert($newRows);
        }
    }
}
