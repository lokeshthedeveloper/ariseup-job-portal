<?php

namespace App\Services;

use App\Models\Admin;

class AdminNavigationService
{
    public function __construct(
        private readonly FeatureAuthorizationService $authService
    ) {}

    /**
     * Build the single-source-of-truth navigation tree filtered by admin RBAC permissions.
     *
     * @return array<int, array<string, mixed>>
     */
    public function navigationFor(?Admin $admin): array
    {
        if (! $admin) {
            return [];
        }

        $items = [
            [
                'id' => 'dashboard',
                'label' => 'Dashboard',
                'icon' => 'bi-speedometer2',
                'route' => 'admin.dashboard',
                'active_patterns' => ['admin.dashboard'],
                'permission' => null,
            ],
            [
                'id' => 'companies',
                'label' => 'Companies',
                'icon' => 'bi-building',
                'route' => 'admin.companies.index',
                'active_patterns' => ['admin.companies.*'],
                'permission' => 'company_management.view',
            ],
            [
                'id' => 'billing',
                'label' => 'Billing & Plans',
                'icon' => 'bi-credit-card',
                'active_patterns' => [
                    'admin.plans.*',
                    'admin.wallets.*',
                    'admin.rewards.*',
                    'admin.engagements.*',
                    'admin.referral-plans.*',
                    'admin.billing.*',
                ],
                'children' => [
                    ['label' => 'Subscription Plans', 'icon' => 'bi-layers', 'route' => 'admin.plans.index', 'active_patterns' => ['admin.plans.*'], 'permission' => 'plans_subscriptions.view'],
                    ['label' => 'Wallets & Credit Rules', 'icon' => 'bi-wallet2', 'route' => 'admin.wallets.index', 'active_patterns' => ['admin.wallets.*'], 'permission' => 'plans_subscriptions.view'],
                    ['label' => 'Cross-Company Rewards', 'icon' => 'bi-gift', 'route' => 'admin.rewards.index', 'active_patterns' => ['admin.rewards.*'], 'permission' => 'plans_subscriptions.view'],
                    ['label' => 'Recruitment Engagements', 'icon' => 'bi-briefcase-fill', 'route' => 'admin.engagements.index', 'active_patterns' => ['admin.engagements.*'], 'permission' => 'plans_subscriptions.view'],
                    ['label' => 'Referral Partner Plans', 'icon' => 'bi-diagram-3', 'route' => 'admin.referral-plans.index', 'active_patterns' => ['admin.referral-plans.*'], 'permission' => 'plans_subscriptions.view'],
                    ['label' => 'Transactions & Refunds', 'icon' => 'bi-receipt', 'route' => 'admin.billing.index', 'active_patterns' => ['admin.billing.*'], 'permission' => 'transactions_billing.view'],
                ],
            ],
            [
                'id' => 'monitoring',
                'label' => 'Monitoring',
                'icon' => 'bi-activity',
                'active_patterns' => ['admin.monitoring.*'],
                'children' => [
                    ['label' => 'Employers', 'icon' => 'bi-building-check', 'route' => 'admin.monitoring.employers', 'active_patterns' => ['admin.monitoring.employers'], 'permission' => 'platform_monitoring.view_employers'],
                    ['label' => 'Candidates', 'icon' => 'bi-people', 'route' => 'admin.monitoring.employees', 'active_patterns' => ['admin.monitoring.employees'], 'permission' => 'platform_monitoring.view_employees'],
                    ['label' => 'Job Postings', 'icon' => 'bi-briefcase', 'route' => 'admin.monitoring.jobs', 'active_patterns' => ['admin.monitoring.jobs'], 'permission' => 'platform_monitoring.view_jobs'],
                    ['label' => 'Referral Partners', 'icon' => 'bi-share', 'route' => 'admin.monitoring.referrals', 'active_patterns' => ['admin.monitoring.referrals'], 'permission' => 'platform_monitoring.view_referrals'],
                ],
            ],
            [
                'id' => 'communications',
                'label' => 'Communications',
                'icon' => 'bi-megaphone',
                'active_patterns' => ['admin.communications.*'],
                'children' => [
                    ['label' => 'Email Templates', 'icon' => 'bi-envelope', 'route' => 'admin.communications.email-templates', 'active_patterns' => ['admin.communications.email-templates*'], 'permission' => 'platform_communications.manage_email_templates'],
                    ['label' => 'SMS Templates', 'icon' => 'bi-chat-dots', 'route' => 'admin.communications.sms-templates', 'active_patterns' => ['admin.communications.sms-templates*'], 'permission' => 'platform_communications.manage_sms_templates'],
                    ['label' => 'Broadcasts', 'icon' => 'bi-broadcast', 'route' => 'admin.communications.broadcasts', 'active_patterns' => ['admin.communications.broadcasts*'], 'permission' => 'platform_communications.send_broadcasts'],
                ],
            ],
            [
                'id' => 'masters',
                'label' => 'Master Data',
                'icon' => 'bi-collection',
                'active_patterns' => [
                    'admin.universities.*', 'admin.educations.*', 'admin.courses.*', 'admin.specializations.*',
                    'admin.industries.*', 'admin.job-titles.*', 'admin.departments.*', 'admin.department-roles.*', 'admin.job-roles.*',
                    'admin.countries.*', 'admin.states.*', 'admin.districts.*', 'admin.cities.*',
                    'admin.skill-categories.*', 'admin.skills.*', 'admin.languages.*', 'admin.notice-periods.*', 'admin.categories.*',
                ],
                'sections' => [
                    [
                        'title' => 'Education',
                        'items' => [
                            ['label' => 'Universities', 'icon' => 'bi-mortarboard-fill', 'route' => 'admin.universities.index', 'active_patterns' => ['admin.universities.*'], 'permission' => 'master_data.view'],
                            ['label' => 'Educations', 'icon' => 'bi-mortarboard', 'route' => 'admin.educations.index', 'active_patterns' => ['admin.educations.*'], 'permission' => 'master_data.view'],
                            ['label' => 'Courses', 'icon' => 'bi-book', 'route' => 'admin.courses.index', 'active_patterns' => ['admin.courses.*'], 'permission' => 'master_data.view'],
                            ['label' => 'Specializations', 'icon' => 'bi-award', 'route' => 'admin.specializations.index', 'active_patterns' => ['admin.specializations.*'], 'permission' => 'master_data.view'],
                        ],
                    ],
                    [
                        'title' => 'Job Management',
                        'items' => [
                            ['label' => 'Industries', 'icon' => 'bi-building', 'route' => 'admin.industries.index', 'active_patterns' => ['admin.industries.*'], 'permission' => 'master_data.view'],
                            ['label' => 'Job Titles', 'icon' => 'bi-briefcase', 'route' => 'admin.job-titles.index', 'active_patterns' => ['admin.job-titles.*'], 'permission' => 'master_data.view'],
                            ['label' => 'Departments', 'icon' => 'bi-diagram-3', 'route' => 'admin.departments.index', 'active_patterns' => ['admin.departments.*'], 'permission' => 'master_data.view'],
                            ['label' => 'Department Roles', 'icon' => 'bi-tags', 'route' => 'admin.department-roles.index', 'active_patterns' => ['admin.department-roles.*'], 'permission' => 'master_data.view'],
                            ['label' => 'Job Roles', 'icon' => 'bi-person-badge', 'route' => 'admin.job-roles.index', 'active_patterns' => ['admin.job-roles.*'], 'permission' => 'master_data.view'],
                        ],
                    ],
                    [
                        'title' => 'Geography',
                        'items' => [
                            ['label' => 'Countries', 'icon' => 'bi-globe', 'route' => 'admin.countries.index', 'active_patterns' => ['admin.countries.*'], 'permission' => 'master_data.view'],
                            ['label' => 'States', 'icon' => 'bi-map', 'route' => 'admin.states.index', 'active_patterns' => ['admin.states.*'], 'permission' => 'master_data.view'],
                            ['label' => 'Districts', 'icon' => 'bi-pin-map', 'route' => 'admin.districts.index', 'active_patterns' => ['admin.districts.*'], 'permission' => 'master_data.view'],
                            ['label' => 'Cities', 'icon' => 'bi-geo-alt', 'route' => 'admin.cities.index', 'active_patterns' => ['admin.cities.*'], 'permission' => 'master_data.view'],
                        ],
                    ],
                    [
                        'title' => 'Skills & Others',
                        'items' => [
                            ['label' => 'Skill Categories', 'icon' => 'bi-tags', 'route' => 'admin.skill-categories.index', 'active_patterns' => ['admin.skill-categories.*'], 'permission' => 'master_data.view'],
                            ['label' => 'Skills', 'icon' => 'bi-star', 'route' => 'admin.skills.index', 'active_patterns' => ['admin.skills.*'], 'permission' => 'master_data.view'],
                            ['label' => 'Languages', 'icon' => 'bi-translate', 'route' => 'admin.languages.index', 'active_patterns' => ['admin.languages.*'], 'permission' => 'master_data.view'],
                            ['label' => 'Notice Periods', 'icon' => 'bi-clock', 'route' => 'admin.notice-periods.index', 'active_patterns' => ['admin.notice-periods.*'], 'permission' => 'master_data.view'],
                            ['label' => 'Categories', 'icon' => 'bi-folder', 'route' => 'admin.categories.index', 'active_patterns' => ['admin.categories.*'], 'permission' => 'master_data.view'],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'theme',
                'label' => 'Themes',
                'icon' => 'bi-palette',
                'active_patterns' => ['admin.themes.*', 'admin.components.*'],
                'children' => [
                    ['label' => 'Global Themes', 'icon' => 'bi-palette', 'route' => 'admin.themes.index', 'active_patterns' => ['admin.themes.*'], 'permission' => 'theme_master.view'],
                    ['label' => 'Theme Components', 'icon' => 'bi-puzzle', 'route' => 'admin.components.index', 'active_patterns' => ['admin.components.*'], 'permission' => 'theme_master.view'],
                ],
            ],
            [
                'id' => 'rbac',
                'label' => 'Access Control',
                'icon' => 'bi-shield-lock',
                'active_patterns' => ['admin.users.*', 'admin.roles.*', 'admin.company-default-roles.*'],
                'children' => [
                    ['label' => 'Admin Staff Users', 'icon' => 'bi-people', 'route' => 'admin.users.index', 'active_patterns' => ['admin.users.*'], 'permission' => 'admin_rbac.view'],
                    ['label' => 'Admin Roles', 'icon' => 'bi-shield-check', 'route' => 'admin.roles.index', 'active_patterns' => ['admin.roles.*'], 'permission' => 'admin_rbac.view'],
                    ['label' => 'Company Default Roles', 'icon' => 'bi-diagram-3', 'route' => 'admin.company-default-roles.index', 'active_patterns' => ['admin.company-default-roles.*'], 'permission' => 'company_default_rbac.view'],
                ],
            ],
            [
                'id' => 'normalization',
                'label' => 'Data Normalization',
                'icon' => 'bi-diagram-2',
                'active_patterns' => ['admin.normalization.*'],
                'children' => [
                    ['label' => 'Education Merge', 'icon' => 'bi-mortarboard', 'route' => 'admin.normalization.educations', 'active_patterns' => ['admin.normalization.educations*'], 'permission' => 'master_data.view'],
                    ['label' => 'Skills Merge', 'icon' => 'bi-stars', 'route' => 'admin.normalization.skills', 'active_patterns' => ['admin.normalization.skills*'], 'permission' => 'master_data.view'],
                ],
            ],
            [
                'id' => 'operations',
                'label' => 'System',
                'icon' => 'bi-gear-wide-connected',
                'active_patterns' => ['admin.operations.*', 'admin.parser-monitoring.*', 'admin.privacy-auth.*'],
                'children' => [
                    ['label' => 'Resume Parser Monitor', 'icon' => 'bi-cpu', 'route' => 'admin.parser-monitoring.index', 'active_patterns' => ['admin.parser-monitoring.*'], 'permission' => 'system_operations.view_activity_logs'],
                    ['label' => 'Social Login & Privacy', 'icon' => 'bi-shield-check', 'route' => 'admin.privacy-auth.index', 'active_patterns' => ['admin.privacy-auth.*'], 'permission' => 'company_management.view'],
                    ['label' => 'Activity Logs', 'icon' => 'bi-journal-text', 'route' => 'admin.operations.activity-logs', 'active_patterns' => ['admin.operations.activity-logs'], 'permission' => 'system_operations.view_activity_logs'],
                    ['label' => 'Database Backups', 'icon' => 'bi-database-down', 'route' => 'admin.operations.backups', 'active_patterns' => ['admin.operations.backups*'], 'permission' => 'system_operations.manage_backups'],
                ],
            ],
        ];

        return $this->filterByPermission($admin, $items);
    }

    /**
     * Flatten accessible leaf items for instant top-bar quick search.
     *
     * @return array<int, array<string, string>>
     */
    public function searchableLinksFor(?Admin $admin): array
    {
        $tree = $this->navigationFor($admin);
        $links = [];

        foreach ($tree as $item) {
            if (! empty($item['route'])) {
                $links[] = [
                    'label' => $item['label'],
                    'group' => 'Core',
                    'url' => route($item['route']),
                    'icon' => $item['icon'],
                ];
            }

            foreach ($item['children'] ?? [] as $child) {
                $links[] = [
                    'label' => $child['label'],
                    'group' => $item['label'],
                    'url' => route($child['route']),
                    'icon' => $child['icon'],
                ];
            }

            foreach ($item['sections'] ?? [] as $section) {
                foreach ($section['items'] as $sub) {
                    $links[] = [
                        'label' => $sub['label'],
                        'group' => $item['label'].' · '.$section['title'],
                        'url' => route($sub['route']),
                        'icon' => $sub['icon'],
                    ];
                }
            }
        }

        return $links;
    }

    private function canAccess(Admin $admin, ?string $permission): bool
    {
        if ($permission === null) {
            return true;
        }

        return $admin->isSuperAdmin() || $this->authService->actorCan($admin, $permission);
    }

    private function isActive(array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (request()->routeIs($pattern)) {
                return true;
            }
        }

        return false;
    }

    private function filterByPermission(Admin $admin, array $items): array
    {
        $filtered = [];

        foreach ($items as $item) {
            if (isset($item['children'])) {
                $children = [];
                foreach ($item['children'] as $child) {
                    if ($this->canAccess($admin, $child['permission'] ?? null)) {
                        $child['active'] = $this->isActive($child['active_patterns'] ?? []);
                        $children[] = $child;
                    }
                }
                if ($children !== []) {
                    $item['children'] = $children;
                    $item['active'] = $this->isActive($item['active_patterns'] ?? []);
                    $filtered[] = $item;
                }

                continue;
            }

            if (isset($item['sections'])) {
                $sections = [];
                foreach ($item['sections'] as $section) {
                    $sectionItems = [];
                    foreach ($section['items'] as $sub) {
                        if ($this->canAccess($admin, $sub['permission'] ?? null)) {
                            $sub['active'] = $this->isActive($sub['active_patterns'] ?? []);
                            $sectionItems[] = $sub;
                        }
                    }
                    if ($sectionItems !== []) {
                        $section['items'] = $sectionItems;
                        $sections[] = $section;
                    }
                }
                if ($sections !== []) {
                    $item['sections'] = $sections;
                    $item['active'] = $this->isActive($item['active_patterns'] ?? []);
                    $filtered[] = $item;
                }

                continue;
            }

            if ($this->canAccess($admin, $item['permission'] ?? null)) {
                $item['active'] = $this->isActive($item['active_patterns'] ?? []);
                $filtered[] = $item;
            }
        }

        return $filtered;
    }
}
