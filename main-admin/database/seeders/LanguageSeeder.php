<?php

namespace Database\Seeders;

use App\Models\Language;
use Illuminate\Database\Seeder;

class LanguageSeeder extends Seeder
{
    public function run(): void
    {
        $languages = [
            ['name' => 'English', 'code' => 'en', 'status' => 1],
            ['name' => 'Hindi', 'code' => 'hi', 'status' => 1],
            ['name' => 'Marathi', 'code' => 'mr', 'status' => 1],
            ['name' => 'Tamil', 'code' => 'ta', 'status' => 1],
            ['name' => 'Telugu', 'code' => 'te', 'status' => 1],
            ['name' => 'Kannada', 'code' => 'kn', 'status' => 1],
            ['name' => 'Bengali', 'code' => 'bn', 'status' => 1],
            ['name' => 'Gujarati', 'code' => 'gu', 'status' => 1],
            ['name' => 'Punjabi', 'code' => 'pa', 'status' => 1],
            ['name' => 'Malayalam', 'code' => 'ml', 'status' => 1],
            ['name' => 'Spanish', 'code' => 'es', 'status' => 1],
            ['name' => 'French', 'code' => 'fr', 'status' => 1],
            ['name' => 'German', 'code' => 'de', 'status' => 1],
            ['name' => 'Arabic', 'code' => 'ar', 'status' => 1],
        ];

        foreach ($languages as $language) {
            Language::updateOrCreate(['name' => $language['name']], $language);
        }
    }
}
