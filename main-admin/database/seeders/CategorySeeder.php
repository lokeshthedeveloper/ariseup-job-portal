<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Information Technology & Software', 'status' => 1],
            ['name' => 'Sales, Marketing & Business Development', 'status' => 1],
            ['name' => 'Finance, Accounting & Banking', 'status' => 1],
            ['name' => 'Human Resources & Recruitment', 'status' => 1],
            ['name' => 'Healthcare & Medical', 'status' => 1],
            ['name' => 'Engineering & Manufacturing', 'status' => 1],
            ['name' => 'Customer Support & Operations', 'status' => 1],
            ['name' => 'Education & Training', 'status' => 1],
            ['name' => 'Design, Media & Creative', 'status' => 1],
            ['name' => 'Hospitality, Travel & Logistics', 'status' => 1],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['name' => $category['name']], $category);
        }
    }
}
