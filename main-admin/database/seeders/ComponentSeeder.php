<?php

namespace Database\Seeders;

use App\Models\Component;
use Illuminate\Database\Seeder;

class ComponentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $components = [
            // Core Global Layout & Navigation
            ['name' => 'Header', 'slug' => 'header', 'status' => true],
            ['name' => 'Footer', 'slug' => 'footer', 'status' => true],
            ['name' => 'Sidebar', 'slug' => 'sidebar', 'status' => true],
            ['name' => 'Navigation', 'slug' => 'navigation', 'status' => true],

            // Homepage Sections
            ['name' => 'Hero Section', 'slug' => 'hero-section', 'status' => true],
            ['name' => 'Banner with Search Job Form', 'slug' => 'banner-with-search-job-form', 'status' => true],
            ['name' => 'Why Choose Us', 'slug' => 'why-choose-us', 'status' => true],
            ['name' => 'Testimonial', 'slug' => 'testimonial', 'status' => true],
            ['name' => 'Featured Companies', 'slug' => 'featured-companies', 'status' => true],
            ['name' => 'Ready to Get Started', 'slug' => 'ready-to-get-started', 'status' => true],

            // Jobs, Employers & Public Profiles
            ['name' => 'Jobs Listing & Cards', 'slug' => 'jobs-listing', 'status' => true],
            ['name' => 'Job Details View', 'slug' => 'job-details', 'status' => true],
            ['name' => 'Company Directory & Cards', 'slug' => 'company-listings', 'status' => true],
            ['name' => 'Public Candidate Profile', 'slug' => 'candidate-profile', 'status' => true],

            // Candidate Auth & Portal
            ['name' => 'Candidate Login', 'slug' => 'employee-login', 'status' => true],
            ['name' => 'Candidate Registration', 'slug' => 'employee-registration', 'status' => true],
            ['name' => 'Candidate Dashboard', 'slug' => 'employee-dashboard', 'status' => true],

            // Employer Auth & Portal
            ['name' => 'Employer Login', 'slug' => 'employer-login', 'status' => true],
            ['name' => 'Employer Registration', 'slug' => 'employer-registration', 'status' => true],
            ['name' => 'Employer Dashboard', 'slug' => 'employer-dashboard', 'status' => true],

            // CMS & Service Modules
            ['name' => 'Pricing & Plans Section', 'slug' => 'pricing-section', 'status' => true],
            ['name' => 'Blog Listing & Article', 'slug' => 'blog-section', 'status' => true],
            ['name' => 'About Us Section', 'slug' => 'about-section', 'status' => true],
            ['name' => 'Contact Section', 'slug' => 'contact-section', 'status' => true],
            ['name' => 'Resume Services Section', 'slug' => 'resume-services-section', 'status' => true],
        ];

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
