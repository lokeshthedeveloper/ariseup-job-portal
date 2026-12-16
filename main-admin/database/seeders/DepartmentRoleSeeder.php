<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DepartmentRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();

        $path = database_path('seeders/data/department_role.csv');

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

        $data = [];
        $chunkSize = 100;
        $now = now();

        while (($row = fgetcsv($file)) !== false) {
            if (count($row) < count($headers)) {
                continue;
            }

            $rowData = array_combine($headers, $row);

            $id = (int) $rowData['id'];
            $departmentId = (int) $rowData['department_id'];
            $roleName = trim($rowData['role_name']);
            $status = isset($rowData['status']) ? (int) $rowData['status'] : 1;

            $data[] = [
                'id' => $id,
                'department_id' => $departmentId,
                'role_name' => $roleName,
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
            $this->command->info("Imported department roles successfully from $path");
        }
    }

    /**
     * Insert rows that do not already exist in the database table.
     */
    private function insertNewRows(array $data): void
    {
        $chunkIds = array_column($data, 'id');
        $existingIds = DB::table('department_roles')->whereIn('id', $chunkIds)->pluck('id')->toArray();
        $existingIdsMap = array_flip($existingIds);

        $newRows = [];
        foreach ($data as $row) {
            if (! isset($existingIdsMap[$row['id']])) {
                $newRows[] = $row;
            }
        }

        if (! empty($newRows)) {
            DB::table('department_roles')->insert($newRows);
        }
    }
}
