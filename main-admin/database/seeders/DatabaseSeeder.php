<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            CompanySeeder::class,
            ThemeSeeder::class,
            ComponentSeeder::class,
            LocationSeeder::class,
            IndustrySeeder::class,
            DepartmentSeeder::class,
            DepartmentRoleSeeder::class,
            EducationSeeder::class,
            SkillSeeder::class,
            LanguageSeeder::class,
            NoticePeriodSeeder::class,
            CategorySeeder::class,
            RbacSeeder::class,
            PlanSeeder::class,
            HomeServiceCategorySeeder::class,
            CmsDefaultSeeder::class,
            ResumeTemplateSeeder::class,
        ]);
    }
}
