<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SkillSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();

        // 1. Seed Skill Categories
        $this->seedSkillCategories();

        // 2. Seed Skills
        $this->seedSkills();

        Schema::enableForeignKeyConstraints();
    }

    /**
     * Seed Skill Categories from CSV
     */
    private function seedSkillCategories(): void
    {
        $path = database_path('seeders/data/skill_categories.csv');

        if (! file_exists($path)) {
            if (isset($this->command)) {
                $this->command->error("File not found: $path");
            }

            return;
        }

        $file = fopen($path, 'r');
        $headers = fgetcsv($file);

        if (! $headers) {
            fclose($file);

            return;
        }

        $headers = array_map(function ($header) {
            return trim(preg_replace('/[\x00-\x1F\x7F\xEF\xBB\xBF]/', '', $header));
        }, $headers);

        $now = now();
        $data = [];

        while (($row = fgetcsv($file)) !== false) {
            if (count($row) < count($headers)) {
                continue;
            }

            $rowData = array_combine($headers, $row);

            $data[] = [
                'id' => (int) $rowData['id'],
                'name' => trim($rowData['name']),
                'status' => isset($rowData['status']) ? (int) $rowData['status'] : 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        fclose($file);

        if (! empty($data)) {
            $chunkIds = array_column($data, 'id');
            $existingIds = DB::table('skill_categories')->whereIn('id', $chunkIds)->pluck('id')->toArray();
            $existingIdsMap = array_flip($existingIds);

            $newRows = [];
            foreach ($data as $row) {
                if (! isset($existingIdsMap[$row['id']])) {
                    $newRows[] = $row;
                }
            }

            if (! empty($newRows)) {
                DB::table('skill_categories')->insert($newRows);
            }
        }

        if (isset($this->command)) {
            $this->command->info("Imported skill categories successfully from $path");
        }
    }

    /**
     * Seed Skills from CSV
     */
    private function seedSkills(): void
    {
        $path = database_path('seeders/data/skills.csv');

        if (! file_exists($path)) {
            if (isset($this->command)) {
                $this->command->error("File not found: $path");
            }

            return;
        }

        $file = fopen($path, 'r');
        $headers = fgetcsv($file);

        if (! $headers) {
            fclose($file);

            return;
        }

        $headers = array_map(function ($header) {
            return trim(preg_replace('/[\x00-\x1F\x7F\xEF\xBB\xBF]/', '', $header));
        }, $headers);

        $now = now();
        $data = [];

        while (($row = fgetcsv($file)) !== false) {
            if (count($row) < count($headers)) {
                continue;
            }

            $rowData = array_combine($headers, $row);
            $name = trim($rowData['name']);
            $categoryId = (int) $rowData['skill_category_id'];

            $data[] = [
                'name' => $name,
                'code' => ! empty($rowData['code']) ? trim($rowData['code']) : 'SKILL-'.Str::upper(Str::slug($name, '_')),
                'skill_category_id' => $categoryId,
                'status' => isset($rowData['status']) ? (int) $rowData['status'] : 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        fclose($file);

        if (! empty($data)) {
            // Check for existing records per category (unique name per category)
            foreach ($data as $row) {
                $exists = DB::table('skills')
                    ->where('name', $row['name'])
                    ->where('skill_category_id', $row['skill_category_id'])
                    ->exists();

                if (! $exists) {
                    DB::table('skills')->insert($row);
                }
            }
        }

        if (isset($this->command)) {
            $this->command->info("Imported skills successfully from $path");
        }
    }
}
