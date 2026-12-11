<?php

namespace Database\Seeders;

use App\Models\TenantBlog;
use Illuminate\Database\Seeder;

class CmsDefaultSeeder extends Seeder
{
    public function run(): void
    {
        $platformPosts = [
            [
                'slug' => 'how-white-label-portals-scale-consultancies',
                'title' => 'How White-Label Job Portals Scale Recruitment Consultancies',
                'category' => 'Recruitment Strategy',
                'author_name' => 'Ariseup Editorial Team',
                'excerpt' => 'Learn how custom domains, dedicated employer pipelines, and branded candidate experiences transform placement conversions.',
                'content' => '<p>Modern recruitment consultancies compete on brand trust and speed of hire. Launching your own white-label job portal eliminates third-party clutter while giving your employers and candidates a unified home under your custom domain.</p><p>With isolated multi-tenant data, customizable themes, and built-in ATS workflows, teams can onboard recruiters in minutes and track every stage from application to offer.</p>',
                'tags' => ['White-Label', 'Recruitment', 'Consultancy'],
            ],
            [
                'slug' => 'structured-screening-questions-faster-shortlists',
                'title' => 'Cut Time-to-Shortlist with Structured Screening Questions',
                'category' => 'Hiring Ops',
                'author_name' => 'Ariseup Editorial Team',
                'excerpt' => 'Capturing current CTC, notice period, and interview readiness up front saves recruiters hours every week.',
                'content' => '<p>Standardizing key candidate parameters—current compensation, expected CTC, notice period, and language fluency—allows hiring managers to filter applicants objectively right inside the ATS pipeline.</p>',
                'tags' => ['ATS', 'Screening', 'Hiring'],
            ],
        ];

        foreach ($platformPosts as $post) {
            TenantBlog::updateOrCreate(
                ['company_id' => null, 'slug' => $post['slug']],
                array_merge($post, [
                    'status' => TenantBlog::STATUS_PUBLISHED,
                    'published_at' => now(),
                ])
            );
        }
    }
}
