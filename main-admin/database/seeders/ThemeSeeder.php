<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Theme;
use Illuminate\Support\Str;

class ThemeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $themes = [
            ['name' => 'Default', 'slug' => 'default-theme', 'status' => true],
            ['name' => 'Dark', 'slug' => 'dark-theme', 'status' => true],
            ['name' => 'Light', 'slug' => 'light-theme', 'status' => true],
            ['name' => 'Corporate', 'slug' => 'corporate-theme', 'status' => true],
            ['name' => 'Creative', 'slug' => 'creative', 'status' => true],
            ['name' => 'Bold', 'slug' => 'bold', 'status' => true],
            ['name' => 'Classic', 'slug' => 'classic', 'status' => true],
            ['name' => 'Modern', 'slug' => 'modern', 'status' => true],
            ['name' => 'Professional', 'slug' => 'professional', 'status' => true],
        ];

        // Clean up themes that are not in Frontend
        $slugs = array_column($themes, 'slug');
        Theme::whereNotIn('slug', $slugs)->delete();

        foreach ($themes as $theme) {
            Theme::updateOrCreate(
                ['slug' => $theme['slug']],
                $theme
            );
        }
    }
}
