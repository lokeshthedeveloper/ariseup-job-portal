<?php

namespace Database\Seeders;

use App\Models\ResumeTemplate;
use Illuminate\Database\Seeder;

class ResumeTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'slug' => 'fresher',
                'name' => 'Fresher Clean',
                'category' => 'entry-level',
                'description' => 'Education-first single-column ATS template ideal for graduates and career starters.',
                'default_layout_config' => [
                    'font' => 'Plus Jakarta Sans',
                    'primary_color' => '#2563eb',
                    'columns' => 1,
                    'section_order' => ['summary', 'education', 'skills', 'projects', 'internships', 'certifications', 'languages'],
                    'visible_sections' => ['summary', 'education', 'skills', 'projects', 'languages'],
                ],
                'preview_colors' => ['#2563eb', '#eff6ff'],
                'sort_order' => 1,
            ],
            [
                'slug' => 'professional',
                'name' => 'Professional Corporate',
                'category' => 'corporate',
                'description' => 'Balanced ATS layout emphasizing quantified experience and core competencies.',
                'default_layout_config' => [
                    'font' => 'Inter',
                    'primary_color' => '#1e293b',
                    'columns' => 1,
                    'section_order' => ['summary', 'experience', 'skills', 'education', 'certifications', 'projects', 'languages'],
                    'visible_sections' => ['summary', 'experience', 'skills', 'education', 'projects', 'languages'],
                ],
                'preview_colors' => ['#1e293b', '#f8fafc'],
                'sort_order' => 2,
            ],
            [
                'slug' => 'executive',
                'name' => 'Executive Leadership',
                'category' => 'leadership',
                'description' => 'Clean header banner highlighting strategic achievements, governance, and executive career impact.',
                'default_layout_config' => [
                    'font' => 'Georgia',
                    'primary_color' => '#0f172a',
                    'columns' => 1,
                    'section_order' => ['summary', 'experience', 'achievements', 'education', 'awards', 'references'],
                    'visible_sections' => ['summary', 'experience', 'achievements', 'education'],
                ],
                'preview_colors' => ['#0f172a', '#f1f5f9'],
                'sort_order' => 3,
            ],
            [
                'slug' => 'it_software',
                'name' => 'IT & Software Engineering',
                'category' => 'technology',
                'description' => 'Developer-focused layout highlighting technical stack, shipped projects, and open-source/GitHub links.',
                'default_layout_config' => [
                    'font' => 'Inter',
                    'primary_color' => '#4f46e5',
                    'columns' => 2,
                    'section_order' => ['summary', 'skills', 'experience', 'projects', 'education', 'certifications', 'social_links'],
                    'visible_sections' => ['summary', 'skills', 'experience', 'projects', 'education', 'social_links'],
                ],
                'preview_colors' => ['#4f46e5', '#eef2ff'],
                'sort_order' => 4,
            ],
            [
                'slug' => 'creative',
                'name' => 'Creative Studio',
                'category' => 'design',
                'description' => 'Accent sidebar resume designed for designers, content strategists, and digital creators.',
                'default_layout_config' => [
                    'font' => 'Poppins',
                    'primary_color' => '#7c3aed',
                    'columns' => 2,
                    'section_order' => ['summary', 'portfolio_links', 'experience', 'projects', 'skills', 'education', 'awards'],
                    'visible_sections' => ['summary', 'portfolio_links', 'experience', 'projects', 'skills', 'education'],
                ],
                'preview_colors' => ['#7c3aed', '#f5f3ff'],
                'sort_order' => 5,
            ],
            [
                'slug' => 'management',
                'name' => 'Management & Consulting',
                'category' => 'business',
                'description' => 'Metric-driven consultant structure spotlighting P&L ownership, client outcomes, and domain credentials.',
                'default_layout_config' => [
                    'font' => 'Plus Jakarta Sans',
                    'primary_color' => '#0369a1',
                    'columns' => 1,
                    'section_order' => ['summary', 'experience', 'achievements', 'skills', 'education', 'certifications'],
                    'visible_sections' => ['summary', 'experience', 'achievements', 'skills', 'education'],
                ],
                'preview_colors' => ['#0369a1', '#e0f2fe'],
                'sort_order' => 6,
            ],
            [
                'slug' => 'international',
                'name' => 'International Standard',
                'category' => 'global',
                'description' => 'Clean global format featuring spoken languages, mobility preferences, and structured history.',
                'default_layout_config' => [
                    'font' => 'Inter',
                    'primary_color' => '#0f766e',
                    'columns' => 1,
                    'section_order' => ['summary', 'experience', 'education', 'skills', 'languages', 'volunteer', 'certifications'],
                    'visible_sections' => ['summary', 'experience', 'education', 'skills', 'languages'],
                ],
                'preview_colors' => ['#0f766e', '#ccfbf1'],
                'sort_order' => 7,
            ],
        ];

        foreach ($templates as $tpl) {
            ResumeTemplate::updateOrCreate(
                ['slug' => $tpl['slug']],
                array_merge($tpl, ['is_active' => true])
            );
        }
    }
}
