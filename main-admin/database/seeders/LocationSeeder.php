<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Disable foreign key checks
        Schema::disableForeignKeyConstraints();

        // Import Countries
        $this->importCsv('database/seeders/data/countries.csv', 'countries');

        // Import States
        $this->importCsv('database/seeders/data/states.csv', 'states');

        // Import Districts
        $this->importCsv('database/seeders/data/districts.csv', 'districts');

        // Import Cities
        $this->importCsv('database/seeders/data/cities.csv', 'cities');

        // Enable foreign key checks
        Schema::enableForeignKeyConstraints();

        if (DB::getDriverName() === 'pgsql') {
            foreach (['countries', 'states', 'districts', 'cities'] as $table) {
                DB::statement(
                    "SELECT setval(pg_get_serial_sequence('{$table}', 'id'), COALESCE((SELECT MAX(id) FROM {$table}), 1), true)"
                );
            }
        }
    }

    private function importCsv(string $path, string $table): void
    {
        $resolvedPath = str_starts_with($path, '/') ? $path : base_path($path);

        if (! file_exists($resolvedPath)) {
            $this->command?->error("File not found: $resolvedPath");

            return;
        }

        $file = fopen($resolvedPath, 'r');
        $headers = fgetcsv($file);

        if (! $headers) {
            fclose($file);

            return;
        }

        $headers = array_map(
            fn ($header) => trim((string) preg_replace('/[\x00-\x1F\x7F\xEF\xBB\xBF]/', '', (string) $header)),
            $headers
        );

        $data = [];
        $chunkSize = 150;
        $now = now();

        while (($row = fgetcsv($file)) !== false) {
            if (count($row) !== count($headers)) {
                continue;
            }

            $rowData = array_combine($headers, $row);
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
        $this->command?->info("Imported $table from $path");
    }

    private function insertNewRows($table, $data)
    {
        $chunkIds = array_column($data, 'id');
        $existingIds = DB::table($table)->whereIn('id', $chunkIds)->pluck('id')->toArray();

        $newRows = array_filter($data, function ($row) use ($existingIds) {
            return ! in_array($row['id'], $existingIds);
        });

        if (! empty($newRows)) {
            DB::table($table)->insert(array_values($newRows));
        }
    }
}
