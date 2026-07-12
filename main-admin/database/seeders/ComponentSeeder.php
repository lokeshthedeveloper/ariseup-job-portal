<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Component;
use Illuminate\Support\Str;

class ComponentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $components = [
            ['name' => 'Header', 'slug' => 'header', 'status' => true],
            ['name' => 'Footer', 'slug' => 'footer', 'status' => true],
            ['name' => 'Sidebar', 'slug' => 'sidebar', 'status' => true],
            ['name' => 'Navigation', 'slug' => 'navigation', 'status' => true],
            ['name' => 'Hero Section', 'slug' => 'hero-section', 'status' => true],
            ['name' => 'Candidate Login', 'slug' => 'employee-login', 'status' => true],
            ['name' => 'Candidate Registration', 'slug' => 'employee-registration', 'status' => true],
            ['name' => 'Candidate Dashboard', 'slug' => 'employee-dashboard', 'status' => true],
            ['name' => 'Banner with Search Job Form', 'slug' => 'banner-with-search-job-form', 'status' => true],
            ['name' => 'Why Choose Us', 'slug' => 'why-choose-us', 'status' => true],
            ['name' => 'Testimonial', 'slug' => 'testimonial', 'status' => true],
            ['name' => 'Ready to Get Started', 'slug' => 'ready-to-get-started', 'status' => true],
            ['name' => 'Featured Companies', 'slug' => 'featured-companies', 'status' => true],
        ];

        // Clean up components that are not in Frontend
        $slugs = array_column($components, 'slug');
        Component::whereNotIn('slug', $slugs)->delete();

        foreach ($components as $component) {
            Component::updateOrCreate(
                ['slug' => $component['slug']],
                $component
            );
        }
    }
}
