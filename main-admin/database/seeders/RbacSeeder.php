<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Company;
use App\Models\Feature;
use App\Models\Permission;
use App\Models\Role;
use App\Services\FeatureAuthorizationService;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = $this->catalog();
        $permissionMap = [];
        $sortOrder = 10;

        foreach ($catalog as $def) {
            $feature = Feature::updateOrCreate(
                ['key' => $def['key']],
                [
                    'name' => $def['name'],
                    'module_group' => $def['module_group'],
                    'scope' => $def['scope'],
                    'description' => $def['description'],
                    'sort_order' => $sortOrder,
                    'is_active' => true,
                ]
            );
            $sortOrder += 10;

            foreach ($def['actions'] as $action => $label) {
                $key = "{$def['key']}.{$action}";
                $permission = Permission::updateOrCreate(
                    ['key' => $key],
                    [
                        'feature_id' => $feature->id,
                        'action' => $action,
                        'label' => $label,
                        'guard_scope' => $def['guard_scope'],
                    ]
                );
                $permissionMap[$key] = $permission->id;
            }
        }

        // Seed Admin roles
        $adminPermissionIds = Permission::where('guard_scope', Role::SCOPE_ADMIN)->pluck('id')->all();

        $adminRoles = [
            [
                'slug' => 'super-admin',
                'name' => 'Super Admin',
                'description' => 'Unrestricted platform-wide access across all features and settings.',
                'is_system' => true,
                'permissions' => $adminPermissionIds,
            ],
            [
                'slug' => 'operations-manager',
                'name' => 'Operations Manager',
                'description' => 'Manage companies, approvals, domains, and platform monitoring.',
                'is_system' => false,
                'permissions' => $this->pickIds($permissionMap, [
                    'admin_dashboard.view', 'admin_dashboard.export',
                    'company_management.view', 'company_management.create', 'company_management.edit', 'company_management.approve', 'company_management.suspend',
                    'domain_management.view', 'domain_management.create', 'domain_management.edit', 'domain_management.verify_dns',
                    'platform_monitoring.view_employers', 'platform_monitoring.view_employees', 'platform_monitoring.view_jobs', 'platform_monitoring.view_referrals', 'platform_monitoring.view_analytics',
                ]),
            ],
            [
                'slug' => 'billing-plans-admin',
                'name' => 'Billing & Plans Admin',
                'description' => 'Manage SaaS subscription plans, transactions, invoices, and refunds.',
                'is_system' => false,
                'permissions' => $this->pickIds($permissionMap, [
                    'admin_dashboard.view',
                    'plans_subscriptions.view', 'plans_subscriptions.create', 'plans_subscriptions.edit', 'plans_subscriptions.assign',
                    'transactions_billing.view', 'transactions_billing.export', 'transactions_billing.refund',
                ]),
            ],
            [
                'slug' => 'master-data-admin',
                'name' => 'Master Data Admin',
                'description' => 'Manage all platform master datasets, global themes, and components.',
                'is_system' => false,
                'permissions' => $this->pickIds($permissionMap, [
                    'admin_dashboard.view',
                    'master_data.view', 'master_data.create', 'master_data.edit', 'master_data.delete', 'master_data.toggle_status',
                    'theme_master.view', 'theme_master.create', 'theme_master.edit', 'theme_master.delete',
                ]),
            ],
            [
                'slug' => 'support-monitoring',
                'name' => 'Support & Monitoring',
                'description' => 'Read-only platform monitoring and activity log inspection.',
                'is_system' => false,
                'permissions' => $this->pickIds($permissionMap, [
                    'admin_dashboard.view',
                    'company_management.view',
                    'platform_monitoring.view_employers', 'platform_monitoring.view_employees', 'platform_monitoring.view_jobs', 'platform_monitoring.view_referrals', 'platform_monitoring.view_analytics',
                    'system_operations.view_activity_logs',
                ]),
            ],
        ];

        $superAdminRoleId = null;
        foreach ($adminRoles as $roleDef) {
            $role = Role::updateOrCreate(
                ['company_id' => null, 'scope' => Role::SCOPE_ADMIN, 'slug' => $roleDef['slug']],
                [
                    'target_scope' => null,
                    'name' => $roleDef['name'],
                    'description' => $roleDef['description'],
                    'is_system' => $roleDef['is_system'],
                    'is_default' => $roleDef['slug'] === 'operations-manager',
                    'is_active' => true,
                ]
            );
            $role->permissions()->sync($roleDef['permissions']);
            if ($roleDef['slug'] === 'super-admin') {
                $superAdminRoleId = $role->id;
            }
        }

        if ($superAdminRoleId) {
            if (! Admin::where('is_super_admin', true)->exists()) {
                $primary = Admin::where('email', 'admin@ariseup.com')->first() ?? Admin::orderBy('id')->first();
                $primary?->forceFill(['is_super_admin' => true, 'is_active' => true])->save();
            }

            Admin::where('is_super_admin', true)->each(function (Admin $admin) use ($superAdminRoleId) {
                $admin->roles()->syncWithoutDetaching([$superAdminRoleId => ['company_id' => null]]);
            });
        }

        // Seed Super Admin's Company Default Role Templates
        $companyAllPermIds = Permission::where('guard_scope', '!=', Role::SCOPE_ADMIN)->pluck('id')->all();

        $companyDefaults = [
            [
                'slug' => 'company-owner',
                'name' => 'Company Owner',
                'target_scope' => Role::SCOPE_COMPANY,
                'is_system' => true,
                'is_default' => true,
                'description' => 'Full tenant administration access across enabled features.',
                'permissions' => $companyAllPermIds,
            ],
            [
                'slug' => 'hr-manager',
                'name' => 'HR Manager',
                'target_scope' => Role::SCOPE_COMPANY,
                'is_system' => false,
                'is_default' => false,
                'description' => 'Manage employers, candidates, jobs, ATS pipeline, interviews, and offers.',
                'permissions' => $this->pickIds($permissionMap, [
                    'company_dashboard.view',
                    'employer_management.view', 'employer_management.create', 'employer_management.edit', 'employer_management.approve',
                    'job_posting.view', 'job_posting.create', 'job_posting.edit', 'job_posting.approve', 'job_posting.export',
                    'ats_pipeline.view', 'ats_pipeline.manage_stages', 'ats_pipeline.shortlist', 'ats_pipeline.hold', 'ats_pipeline.reject', 'ats_pipeline.rate_notes', 'ats_pipeline.export',
                    'interviews_offers.schedule', 'interviews_offers.reschedule', 'interviews_offers.submit_feedback', 'interviews_offers.send_offer',
                    'employee_management.view', 'employee_management.edit', 'employee_management.export', 'employee_management.view_resumes',
                ]),
            ],
            [
                'slug' => 'recruiter-coordinator',
                'name' => 'Recruiter Coordinator',
                'target_scope' => Role::SCOPE_COMPANY,
                'is_system' => false,
                'is_default' => false,
                'description' => 'Coordinate job postings, applicant shortlisting, and interview scheduling.',
                'permissions' => $this->pickIds($permissionMap, [
                    'company_dashboard.view',
                    'employer_management.view',
                    'job_posting.view', 'job_posting.create', 'job_posting.edit',
                    'ats_pipeline.view', 'ats_pipeline.shortlist', 'ats_pipeline.hold', 'ats_pipeline.rate_notes',
                    'interviews_offers.schedule', 'interviews_offers.reschedule', 'interviews_offers.submit_feedback',
                    'employee_management.view', 'employee_management.view_resumes',
                ]),
            ],
            [
                'slug' => 'blog-writer',
                'name' => 'Blog & Content Editor',
                'target_scope' => Role::SCOPE_COMPANY,
                'is_system' => false,
                'is_default' => false,
                'description' => 'Author and publish white-label CMS pages and tenant blog articles.',
                'permissions' => $this->pickIds($permissionMap, [
                    'company_dashboard.view',
                    'cms_pages.view', 'cms_pages.create', 'cms_pages.edit', 'cms_pages.publish',
                    'blogs.view', 'blogs.create', 'blogs.edit', 'blogs.delete', 'blogs.publish',
                ]),
            ],
            [
                'slug' => 'finance-manager',
                'name' => 'Finance Manager',
                'target_scope' => Role::SCOPE_COMPANY,
                'is_system' => false,
                'is_default' => false,
                'description' => 'Manage pricing plans, tenant subscriptions, referral commissions, and payouts.',
                'permissions' => $this->pickIds($permissionMap, [
                    'company_dashboard.view', 'company_dashboard.view_earnings', 'company_dashboard.export',
                    'pricing_list.view', 'pricing_list.create', 'pricing_list.edit',
                    'tenant_subscriptions.view_plans', 'tenant_subscriptions.manage_packages', 'tenant_subscriptions.view_invoices',
                    'referral_payouts.view', 'referral_payouts.approve_commissions', 'referral_payouts.process_payouts', 'referral_payouts.export',
                ]),
            ],
            [
                'slug' => 'default-employer',
                'name' => 'Default Employer Portal Role',
                'target_scope' => Role::SCOPE_EMPLOYER,
                'is_system' => true,
                'is_default' => true,
                'description' => 'Baseline permissions granted to registered employers under a tenant.',
                'permissions' => $this->pickIds($permissionMap, [
                    'job_posting.view', 'job_posting.create', 'job_posting.edit', 'job_posting.delete', 'job_posting.export',
                    'ats_pipeline.view', 'ats_pipeline.shortlist', 'ats_pipeline.hold', 'ats_pipeline.reject', 'ats_pipeline.rate_notes',
                    'interviews_offers.schedule', 'interviews_offers.reschedule', 'interviews_offers.submit_feedback', 'interviews_offers.send_offer',
                    'communications.one_to_one_chat',
                ]),
            ],
            [
                'slug' => 'default-referral-partner',
                'name' => 'Default Referral Partner Role',
                'target_scope' => Role::SCOPE_REFERRAL,
                'is_system' => true,
                'is_default' => true,
                'description' => 'Baseline permissions granted to approved referral partners on a tenant portal.',
                'permissions' => $this->pickIds($permissionMap, [
                    'referral_system.view',
                    'referral_payouts.view',
                ]),
            ],
            [
                'slug' => 'default-employee',
                'name' => 'Default Candidate Portal Role',
                'target_scope' => Role::SCOPE_EMPLOYEE,
                'is_system' => true,
                'is_default' => true,
                'description' => 'Baseline candidate capabilities enabled inside a tenant portal.',
                'permissions' => $this->pickIds($permissionMap, [
                    'resume_builder.access_templates', 'resume_builder.export_pdf', 'resume_builder.export_docx',
                    'public_profiles.enable_public_url', 'public_profiles.customize_layout', 'public_profiles.contact_requests',
                    'communications.one_to_one_chat',
                    'hyperlocal_services.use_bilingual_ui', 'hyperlocal_services.pick_jobs', 'hyperlocal_services.live_gps_tracking', 'hyperlocal_services.work_reels', 'hyperlocal_services.contact_sync',
                ]),
            ],
        ];

        foreach ($companyDefaults as $def) {
            $role = Role::updateOrCreate(
                ['company_id' => null, 'scope' => Role::SCOPE_COMPANY_DEFAULT, 'slug' => $def['slug']],
                [
                    'target_scope' => $def['target_scope'],
                    'name' => $def['name'],
                    'description' => $def['description'],
                    'is_system' => $def['is_system'],
                    'is_default' => $def['is_default'],
                    'is_active' => true,
                ]
            );
            $role->permissions()->sync($def['permissions']);
        }

        // Sync defaults into existing approved companies that do not yet have roles
        $authService = app(FeatureAuthorizationService::class);
        Company::query()->each(function (Company $company) use ($authService) {
            if (! Role::where('company_id', $company->id)->exists()) {
                $authService->cloneDefaultRolesToCompany($company);
            }
        });
    }

    private function pickIds(array $permissionMap, array $keys): array
    {
        $ids = [];
        foreach ($keys as $key) {
            if (isset($permissionMap[$key])) {
                $ids[] = $permissionMap[$key];
            }
        }

        return $ids;
    }

    private function catalog(): array
    {
        return [
            // Platform / Super Admin Features (12)
            [
                'key' => 'admin_dashboard',
                'name' => 'Platform Dashboard',
                'module_group' => 'Platform',
                'scope' => Feature::SCOPE_PLATFORM,
                'guard_scope' => Role::SCOPE_ADMIN,
                'description' => 'View platform analytics and export executive summaries.',
                'actions' => ['view' => 'View', 'export' => 'Export'],
            ],
            [
                'key' => 'company_management',
                'name' => 'Company & Consultancy Management',
                'module_group' => 'Platform',
                'scope' => Feature::SCOPE_PLATFORM,
                'guard_scope' => Role::SCOPE_ADMIN,
                'description' => 'Create, edit, approve, suspend, or remove tenant companies.',
                'actions' => ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete', 'approve' => 'Approve', 'suspend' => 'Suspend'],
            ],
            [
                'key' => 'domain_management',
                'name' => 'Domain & DNS Management',
                'module_group' => 'Platform',
                'scope' => Feature::SCOPE_PLATFORM,
                'guard_scope' => Role::SCOPE_ADMIN,
                'description' => 'Assign custom domains/subdomains and verify DNS records.',
                'actions' => ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'verify_dns' => 'Verify DNS', 'delete' => 'Delete'],
            ],
            [
                'key' => 'master_data',
                'name' => 'Master Data Governance',
                'module_group' => 'Platform',
                'scope' => Feature::SCOPE_PLATFORM,
                'guard_scope' => Role::SCOPE_ADMIN,
                'description' => 'Manage global geography, skills, education, industries, languages, and notice periods.',
                'actions' => ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete', 'toggle_status' => 'Toggle Status'],
            ],
            [
                'key' => 'theme_master',
                'name' => 'Global Themes & Components',
                'module_group' => 'Platform',
                'scope' => Feature::SCOPE_PLATFORM,
                'guard_scope' => Role::SCOPE_ADMIN,
                'description' => 'Configure master themes and UI section definitions.',
                'actions' => ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete'],
            ],
            [
                'key' => 'plans_subscriptions',
                'name' => 'SaaS Subscription Plans',
                'module_group' => 'Platform',
                'scope' => Feature::SCOPE_PLATFORM,
                'guard_scope' => Role::SCOPE_ADMIN,
                'description' => 'Create SaaS tiers and assign feature entitlements to companies.',
                'actions' => ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete', 'assign' => 'Assign'],
            ],
            [
                'key' => 'transactions_billing',
                'name' => 'Transactions, Invoices & Refunds',
                'module_group' => 'Platform',
                'scope' => Feature::SCOPE_PLATFORM,
                'guard_scope' => Role::SCOPE_ADMIN,
                'description' => 'Review platform revenue, export ledgers, and process refunds.',
                'actions' => ['view' => 'View', 'export' => 'Export', 'refund' => 'Refund'],
            ],
            [
                'key' => 'admin_rbac',
                'name' => 'Admin Roles & Staff Users',
                'module_group' => 'Platform',
                'scope' => Feature::SCOPE_PLATFORM,
                'guard_scope' => Role::SCOPE_ADMIN,
                'description' => 'Manage internal Super Admin roles and administrator accounts.',
                'actions' => ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete', 'assign_users' => 'Assign Users'],
            ],
            [
                'key' => 'company_default_rbac',
                'name' => 'Company Default Role Templates',
                'module_group' => 'Platform',
                'scope' => Feature::SCOPE_PLATFORM,
                'guard_scope' => Role::SCOPE_ADMIN,
                'description' => 'Manage default role templates and feature overrides pushed to companies.',
                'actions' => ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete', 'sync_tenants' => 'Sync Tenants'],
            ],
            [
                'key' => 'platform_monitoring',
                'name' => 'Platform Monitoring',
                'module_group' => 'Platform',
                'scope' => Feature::SCOPE_PLATFORM,
                'guard_scope' => Role::SCOPE_ADMIN,
                'description' => 'Cross-tenant read monitoring for employers, candidates, jobs, and referrals.',
                'actions' => ['view_employers' => 'View Employers', 'view_employees' => 'View Employees', 'view_jobs' => 'View Jobs', 'view_referrals' => 'View Referrals', 'view_analytics' => 'View Analytics'],
            ],
            [
                'key' => 'platform_communications',
                'name' => 'Platform Templates & Broadcasts',
                'module_group' => 'Platform',
                'scope' => Feature::SCOPE_PLATFORM,
                'guard_scope' => Role::SCOPE_ADMIN,
                'description' => 'Manage system Email/SMS templates and send platform broadcasts.',
                'actions' => ['manage_email_templates' => 'Email Templates', 'manage_sms_templates' => 'SMS Templates', 'send_broadcasts' => 'Send Broadcasts'],
            ],
            [
                'key' => 'system_operations',
                'name' => 'Activity Logs, Backups & Settings',
                'module_group' => 'Platform',
                'scope' => Feature::SCOPE_PLATFORM,
                'guard_scope' => Role::SCOPE_ADMIN,
                'description' => 'Inspect audit activity logs, database backups, and system controls.',
                'actions' => ['view_activity_logs' => 'View Logs', 'manage_backups' => 'Manage Backups', 'manage_settings' => 'Manage Settings'],
            ],

            // Company / Tenant Features (22)
            [
                'key' => 'company_dashboard',
                'name' => 'Company Dashboard & Analytics',
                'module_group' => 'Core',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_COMPANY,
                'description' => 'View tenant KPIs, revenue earnings, and export reports.',
                'actions' => ['view' => 'View', 'view_earnings' => 'View Earnings', 'export' => 'Export'],
            ],
            [
                'key' => 'company_profile',
                'name' => 'Company Profile & Branding',
                'module_group' => 'Core',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_COMPANY,
                'description' => 'Manage organization details, logo, contact info, and social links.',
                'actions' => ['view' => 'View', 'edit' => 'Edit'],
            ],
            [
                'key' => 'domain_settings',
                'name' => 'Tenant Domain Settings',
                'module_group' => 'Core',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_COMPANY,
                'description' => 'View domains, submit custom domains, and trigger DNS verification.',
                'actions' => ['view' => 'View', 'create' => 'Add Domain', 'verify_dns' => 'Verify DNS'],
            ],
            [
                'key' => 'theme_branding',
                'name' => 'Theme, Layout & Form Customization',
                'module_group' => 'CMS & Theme',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_COMPANY,
                'description' => 'Customize portal colors, fonts, header/footer menus, and registration fields.',
                'actions' => ['view' => 'View', 'edit' => 'Edit', 'manage_forms' => 'Manage Forms'],
            ],
            [
                'key' => 'cms_pages',
                'name' => 'White-Label CMS Pages',
                'module_group' => 'CMS & Theme',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_COMPANY,
                'description' => 'Create and publish About, Privacy, Terms, and custom landing pages.',
                'actions' => ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete', 'publish' => 'Publish'],
            ],
            [
                'key' => 'blogs',
                'name' => 'Tenant Blogs',
                'module_group' => 'CMS & Theme',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_COMPANY,
                'description' => 'Manage career articles and blog publications.',
                'actions' => ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete', 'publish' => 'Publish'],
            ],
            [
                'key' => 'pricing_list',
                'name' => 'Tenant Pricing Showcase',
                'module_group' => 'CMS & Theme',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_COMPANY,
                'description' => 'Configure public pricing cards displayed on /pricing.',
                'actions' => ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete'],
            ],
            [
                'key' => 'resume_writing_service',
                'name' => 'Resume Writing Services',
                'module_group' => 'CMS & Theme',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_COMPANY,
                'description' => 'Manage resume writing packages and fulfill candidate service orders.',
                'actions' => ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete', 'manage_orders' => 'Manage Orders'],
            ],
            [
                'key' => 'employer_management',
                'name' => 'Employer Management',
                'module_group' => 'Recruitment',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_COMPANY,
                'description' => 'View, verify, suspend, or remove registered employers under the company.',
                'actions' => ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'approve' => 'Approve', 'suspend' => 'Suspend', 'delete' => 'Delete'],
            ],
            [
                'key' => 'job_posting',
                'name' => 'Job Postings',
                'module_group' => 'Recruitment',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_EMPLOYER,
                'description' => 'Create, edit, approve, boost, and export tenant job listings.',
                'actions' => ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete', 'approve' => 'Approve', 'feature_boost' => 'Boost', 'export' => 'Export'],
            ],
            [
                'key' => 'ats_pipeline',
                'name' => 'ATS Hiring Pipeline',
                'module_group' => 'Recruitment',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_EMPLOYER,
                'description' => 'Manage pipeline stages, shortlist/reject candidates, notes, and exports.',
                'actions' => ['view' => 'View', 'manage_stages' => 'Stages', 'shortlist' => 'Shortlist', 'hold' => 'Hold', 'reject' => 'Reject', 'rate_notes' => 'Notes & Rating', 'export' => 'Export'],
            ],
            [
                'key' => 'interviews_offers',
                'name' => 'Interviews & Offer Letters',
                'module_group' => 'Recruitment',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_EMPLOYER,
                'description' => 'Schedule interviews, record feedback, and issue offer letters.',
                'actions' => ['schedule' => 'Schedule', 'reschedule' => 'Reschedule', 'submit_feedback' => 'Feedback', 'send_offer' => 'Send Offer'],
            ],
            [
                'key' => 'employee_management',
                'name' => 'Candidate / Employee Directory',
                'module_group' => 'Candidate',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_COMPANY,
                'description' => 'Inspect linked candidates, view resumes, export, or manage access.',
                'actions' => ['view' => 'View', 'edit' => 'Edit', 'suspend' => 'Suspend', 'export' => 'Export', 'view_resumes' => 'View Resumes'],
            ],
            [
                'key' => 'resume_builder',
                'name' => 'Candidate Resume Builder',
                'module_group' => 'Candidate',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_EMPLOYEE,
                'description' => 'Enable resume templates, PDF/DOCX exports, and AI suggestions.',
                'actions' => ['access_templates' => 'Templates', 'export_pdf' => 'Export PDF', 'export_docx' => 'Export DOCX', 'use_ai' => 'AI Assist'],
            ],
            [
                'key' => 'public_profiles',
                'name' => 'Public @Username Profiles',
                'module_group' => 'Candidate',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_EMPLOYEE,
                'description' => 'Allow candidate /@username public portfolios and contact requests.',
                'actions' => ['enable_public_url' => 'Public URL', 'customize_layout' => 'Layouts', 'contact_requests' => 'Contact Requests'],
            ],
            [
                'key' => 'referral_system',
                'name' => 'Referral Partner Network',
                'module_group' => 'Referral',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_REFERRAL,
                'description' => 'Manage referral partners, commission packages, KYC verification, and job assignments.',
                'actions' => ['view' => 'View', 'create_packages' => 'Packages', 'assign_jobs' => 'Assign Jobs', 'approve_partners' => 'Approve Partners', 'verify_kyc' => 'Verify KYC'],
            ],
            [
                'key' => 'referral_payouts',
                'name' => 'Referral Commissions & Payouts',
                'module_group' => 'Referral',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_REFERRAL,
                'description' => 'Approve earned commissions and execute partner payouts.',
                'actions' => ['view' => 'View', 'approve_commissions' => 'Approve Commissions', 'process_payouts' => 'Process Payouts', 'export' => 'Export'],
            ],
            [
                'key' => 'tenant_subscriptions',
                'name' => 'Tenant Billing & Sub-Packages',
                'module_group' => 'Billing',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_COMPANY,
                'description' => 'View company SaaS plan, invoices, and configure employer sub-packages.',
                'actions' => ['view_plans' => 'View Plans', 'manage_packages' => 'Sub-Packages', 'view_invoices' => 'View Invoices'],
            ],
            [
                'key' => 'company_rbac',
                'name' => 'Company Roles, Team & Portal Permissions',
                'module_group' => 'Core',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_COMPANY,
                'description' => 'Manage company staff roles, team members, and portal role permissions.',
                'actions' => ['view' => 'View', 'create' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete', 'assign_users' => 'Assign Team', 'configure_portal_roles' => 'Portal Roles'],
            ],
            [
                'key' => 'communications',
                'name' => 'Messaging, Templates & Broadcasts',
                'module_group' => 'Communications',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_COMPANY,
                'description' => 'Send broadcasts, customize tenant templates, and run 1-to-1 chat.',
                'actions' => ['send_broadcasts' => 'Broadcasts', 'manage_templates' => 'Templates', 'one_to_one_chat' => '1-to-1 Chat'],
            ],
            [
                'key' => 'shared_network_pool',
                'name' => 'Hybrid Resource Sharing Pool',
                'module_group' => 'Recruitment',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_COMPANY,
                'description' => 'Opt in to share and consume cross-tenant job and candidate pools.',
                'actions' => ['access_shared_jobs' => 'Read Shared Jobs', 'access_shared_candidates' => 'Read Shared Candidates', 'share_to_pool' => 'Publish to Pool'],
            ],
            [
                'key' => 'hyperlocal_services',
                'name' => 'Hyperlocal Home Services Mode',
                'module_group' => 'Hyperlocal',
                'scope' => Feature::SCOPE_COMPANY,
                'guard_scope' => Role::SCOPE_EMPLOYEE,
                'description' => 'Bilingual EN/HI service discovery, job picks, live GPS tracking, work reels, and contact sync.',
                'actions' => ['use_bilingual_ui' => 'Bilingual UI', 'pick_jobs' => 'Pick Jobs', 'live_gps_tracking' => 'Live GPS', 'work_reels' => 'Work Reels', 'contact_sync' => 'Contact Sync'],
            ],
        ];
    }
}
