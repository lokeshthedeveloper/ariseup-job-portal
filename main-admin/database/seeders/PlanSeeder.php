<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use App\Models\Feature;
use App\Models\SmsTemplate;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $allCompanyFeatures = Feature::query()
            ->active()
            ->forCompany()
            ->pluck('key')
            ->all();

        $basicFeatures = array_values(array_intersect($allCompanyFeatures, [
            'company_dashboard',
            'company_profile',
            'theme_branding',
            'cms_pages',
            'blogs',
            'employer_management',
            'job_posting',
            'ats_pipeline',
            'employee_management',
            'resume_builder',
            'tenant_subscriptions',
            'company_rbac',
        ]));

        $proFeatures = array_values(array_diff($allCompanyFeatures, [
            'shared_network_pool',
            'hyperlocal_services',
        ]));

        $plans = [
            [
                'slug' => 'starter-white-label',
                'name' => 'Starter Portal',
                'tier' => 'basic',
                'target_role' => 'company',
                'description' => 'Essential white-label job portal with core ATS, CMS pages, blogs, and up to 50 jobs.',
                'price_monthly' => 2999.00,
                'price_yearly' => 29990.00,
                'currency' => 'INR',
                'max_job_posts' => 50,
                'max_employers' => 10,
                'max_sub_recruiters' => 15,
                'max_premium_jobs' => 5,
                'max_resume_downloads' => 250,
                'max_candidate_views' => 500,
                'included_features' => $basicFeatures ?: null,
                'allow_custom_domain' => true,
                'allow_company_subdomain' => true,
                'allow_shared_pool' => false,
                'allow_ai_features' => false,
                'support_level' => 'email',
                'sort_order' => 10,
            ],
            [
                'slug' => 'growth-consultancy',
                'name' => 'Growth Consultancy',
                'tier' => 'professional',
                'target_role' => 'company',
                'description' => 'Custom domains, referral partner network, interviews & offers, broadcasts, and AI resume tools.',
                'price_monthly' => 7999.00,
                'price_yearly' => 79990.00,
                'currency' => 'INR',
                'max_job_posts' => 250,
                'max_employers' => 50,
                'max_sub_recruiters' => 100,
                'max_premium_jobs' => 40,
                'max_resume_downloads' => 2500,
                'max_candidate_views' => 5000,
                'included_features' => $proFeatures ?: null,
                'allow_custom_domain' => true,
                'allow_company_subdomain' => true,
                'allow_shared_pool' => false,
                'allow_ai_features' => true,
                'support_level' => 'priority',
                'sort_order' => 20,
            ],
            [
                'slug' => 'enterprise-erp-unlimited',
                'name' => 'Enterprise ERP Unlimited',
                'tier' => 'enterprise',
                'target_role' => 'company',
                'description' => 'Full platform suite including hybrid resource sharing, hyperlocal EN/HI services, and unlimited scale.',
                'price_monthly' => 19999.00,
                'price_yearly' => 199990.00,
                'currency' => 'INR',
                'max_job_posts' => null,
                'max_employers' => null,
                'max_sub_recruiters' => null,
                'max_premium_jobs' => null,
                'max_resume_downloads' => null,
                'max_candidate_views' => null,
                'included_features' => $allCompanyFeatures ?: null,
                'allow_custom_domain' => true,
                'allow_company_subdomain' => true,
                'allow_shared_pool' => true,
                'allow_ai_features' => true,
                'support_level' => 'dedicated',
                'sort_order' => 30,
            ],
            [
                'slug' => 'candidate-career-plus',
                'name' => 'Candidate Career Plus',
                'tier' => 'basic',
                'target_role' => 'employee',
                'description' => 'Priority application visibility, premium ATS resume builder templates, and featured profile badge.',
                'price_monthly' => 299.00,
                'price_quarterly' => 799.00,
                'price_yearly' => 2499.00,
                'currency' => 'INR',
                'max_resume_downloads' => 25,
                'allow_ai_features' => false,
                'support_level' => 'email',
                'sort_order' => 40,
            ],
            [
                'slug' => 'candidate-executive-pro',
                'name' => 'Candidate Executive Pro',
                'tier' => 'professional',
                'target_role' => 'employee',
                'description' => 'AI resume optimization, unlimited resume versions, direct recruiter spotlight, and priority career support.',
                'price_monthly' => 699.00,
                'price_quarterly' => 1799.00,
                'price_yearly' => 5999.00,
                'currency' => 'INR',
                'max_resume_downloads' => 100,
                'allow_ai_features' => true,
                'support_level' => 'priority',
                'sort_order' => 50,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(
                ['slug' => $plan['slug']],
                array_merge($plan, ['owner_company_id' => null, 'is_active' => true])
            );
        }

        // Seed default platform Email & SMS templates
        $emailDefaults = [
            [
                'event_key' => 'otp_verify',
                'name' => 'OTP Verification Code',
                'subject' => 'Your verification code is {{otp_code}}',
                'body_html' => '<p>Hello {{name}},</p><p>Use OTP <strong>{{otp_code}}</strong> to complete verification. It expires in 10 minutes.</p>',
                'variables' => ['name', 'otp_code'],
            ],
            [
                'event_key' => 'company_approved',
                'name' => 'Company Portal Approved',
                'subject' => 'Your white-label portal {{company_name}} is now live!',
                'body_html' => '<p>Congratulations {{contact_name}},</p><p>Your consultancy portal <strong>{{company_name}}</strong> has been approved. Domain: {{domain}}</p>',
                'variables' => ['contact_name', 'company_name', 'domain'],
            ],
            [
                'event_key' => 'job_applied',
                'name' => 'New Job Application Received',
                'subject' => 'New applicant for {{job_title}}',
                'body_html' => '<p>Candidate <strong>{{candidate_name}}</strong> has applied for <strong>{{job_title}}</strong>.</p>',
                'variables' => ['candidate_name', 'job_title'],
            ],
            [
                'event_key' => 'interview_scheduled',
                'name' => 'Interview Invitation',
                'subject' => 'Interview scheduled for {{job_title}} on {{scheduled_at}}',
                'body_html' => '<p>Dear {{candidate_name}},</p><p>Your interview for <strong>{{job_title}}</strong> is scheduled for {{scheduled_at}}.</p>',
                'variables' => ['candidate_name', 'job_title', 'scheduled_at'],
            ],
            [
                'event_key' => 'referral_payout',
                'name' => 'Referral Commission Paid',
                'subject' => 'Commission payout of {{amount}} processed',
                'body_html' => '<p>Hi {{partner_name}},</p><p>Your payout of <strong>{{amount}}</strong> (Ref: {{reference}}) has been processed.</p>',
                'variables' => ['partner_name', 'amount', 'reference'],
            ],
        ];

        foreach ($emailDefaults as $tpl) {
            EmailTemplate::firstOrCreate(
                ['company_id' => null, 'event_key' => $tpl['event_key']],
                array_merge($tpl, ['is_active' => true])
            );
        }

        $smsDefaults = [
            [
                'event_key' => 'otp_verify',
                'name' => 'OTP Verification SMS',
                'body_text' => 'Your Job Portal verification OTP is {{otp_code}}. Valid for 10 mins.',
                'variables' => ['otp_code'],
            ],
            [
                'event_key' => 'interview_scheduled',
                'name' => 'Interview Alert SMS',
                'body_text' => 'Hi {{candidate_name}}, interview for {{job_title}} is scheduled on {{scheduled_at}}.',
                'variables' => ['candidate_name', 'job_title', 'scheduled_at'],
            ],
        ];

        foreach ($smsDefaults as $tpl) {
            SmsTemplate::firstOrCreate(
                ['company_id' => null, 'event_key' => $tpl['event_key']],
                array_merge($tpl, ['is_active' => true])
            );
        }
    }
}
