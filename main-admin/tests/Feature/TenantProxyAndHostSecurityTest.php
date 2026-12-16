<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Domain;
use App\Services\FeatureAuthorizationService;
use App\Support\CompanyResolver;
use App\Support\MediaUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantProxyAndHostSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_testing_host_resolution_rejects_untrusted_portal_header_spoofing(): void
    {
        $companyA = $this->createApprovedCompany('Company Alpha', 'alpha.local', 'alpha.example.com');
        $companyB = $this->createApprovedCompany('Company Beta', 'beta.local', 'jobs.companyb.com');

        config()->set('app.internal_proxy_secret', 'super-secret-proxy-token');
        config()->set('app.platform_hosts', ['localhost', '127.0.0.1', 'nginx']);

        // Force production-like host check behavior cleanly via partial mock of app environment
        $resolver = new class extends CompanyResolver
        {
            public function extractInNonTesting(Request $request): ?string
            {
                $originalEnv = app()->environment();
                app()['env'] = 'production';
                try {
                    return $this->extractHostname($request);
                } finally {
                    app()['env'] = $originalEnv;
                }
            }
        };

        // 1. Direct browser request on alpha.example.com attempting to spoof X-Portal-Hostname -> blocked, stays alpha.example.com
        $spoofedReq = Request::create('https://alpha.example.com/api/portal/jobs', 'GET');
        $spoofedReq->headers->set('Host', 'alpha.example.com');
        $spoofedReq->headers->set('X-Portal-Hostname', 'jobs.companyb.com');
        $this->assertSame('alpha.example.com', $resolver->extractInNonTesting($spoofedReq));

        // 2. Trusted internal Nuxt SSR proxy with valid X-Internal-Proxy-Secret resolves forwarded tenant host
        $ssrReq = Request::create('http://nginx/api/portal/jobs', 'GET');
        $ssrReq->headers->set('Host', 'nginx');
        $ssrReq->headers->set('X-Portal-Hostname', 'jobs.companyb.com');
        $ssrReq->headers->set('X-Internal-Proxy-Secret', 'super-secret-proxy-token');
        $this->assertSame('jobs.companyb.com', $resolver->extractInNonTesting($ssrReq));

        // 3. Body hostname spoofing from an active tenant domain is ignored in non-testing mode
        $bodySpoofReq = Request::create('https://alpha.example.com/api/company/config', 'POST', ['hostname' => 'jobs.companyb.com']);
        $bodySpoofReq->headers->set('Host', 'alpha.example.com');
        $originalEnv = app()->environment();
        app()['env'] = 'production';
        try {
            $this->assertSame('alpha.example.com', $resolver->resolveHostnameForRequest($bodySpoofReq, 'jobs.companyb.com'));
        } finally {
            app()['env'] = $originalEnv;
        }

        $this->assertSame($companyA->id, $resolver->resolveByHostname('alpha.example.com')?->id);
        $this->assertSame($companyB->id, $resolver->resolveByHostname('jobs.companyb.com')?->id);
    }

    public function test_same_origin_tenant_apis_enforce_isolation_and_relative_media_urls(): void
    {
        $this->createApprovedCompany('Alpha Corp', 'xyz-tenant.local', 'xyz.example.test', 'companies/logos/alpha.png');
        $this->createApprovedCompany('Beta Corp', 'abc-tenant.local', 'abc.example.test', 'companies/logos/beta.png');

        // Register candidate on Tenant A via API
        $this->withHeaders(['X-Portal-Hostname' => 'xyz.example.test'])
            ->postJson('/api/employee/register', [
                'fullname' => 'Candidate Alpha',
                'email' => 'alpha.cand@example.com',
                'mobile_number' => '9990001111',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'terms_accepted' => true,
            ])->assertStatus(201);

        // Login on Tenant A using its own domain
        $loginRes = $this->withHeaders(['X-Portal-Hostname' => 'xyz.example.test'])
            ->postJson('/api/employee/login', [
                'email' => 'alpha.cand@example.com',
                'password' => 'Password123!',
            ]);
        $loginRes->assertOk();
        $tokenA = $loginRes->json('data.token');

        // Config endpoint returns relative `/storage/...` logo URL (never exposes central API hostname)
        $configRes = $this->postJson('/api/company/config', ['hostname' => 'xyz.example.test']);
        $configRes->assertOk();
        $this->assertSame('/storage/companies/logos/alpha.png', $configRes->json('data.company.logo_url'));
        $this->assertSame('/storage/tenants/test/doc.pdf', MediaUrl::url('tenants/test/doc.pdf'));

        // Tenant A token cannot access Tenant B endpoints
        $this->withHeaders([
            'Authorization' => "Bearer {$tokenA}",
            'X-Portal-Hostname' => 'abc.example.test',
        ])->getJson('/api/employee/me')->assertStatus(403);

        // Unknown / unverified domain is rejected cleanly
        $this->postJson('/api/company/config', ['hostname' => 'rogue-unlisted.example.test'])->assertStatus(404);
    }

    public function test_provision_ssl_command_syncs_nginx_allowlist_for_verified_active_domains(): void
    {
        Storage::fake('local');

        $company = $this->createApprovedCompany('Gamma Jobs', 'gamma.local', 'jobs.companyc.example');

        Domain::create([
            'company_id' => $company->id,
            'domain' => 'pending.companyc.example',
            'type' => Domain::TYPE_CUSTOM,
            'is_verified' => false,
            'status' => Domain::STATUS_PENDING,
        ]);

        Artisan::call('domains:provision-ssl');

        Storage::disk('local')->assertExists('infra/nginx/allowed-hosts.map');
        Storage::disk('local')->assertExists('infra/nginx/ssl-tenants.conf');

        $allowlist = Storage::disk('local')->get('infra/nginx/allowed-hosts.map');
        $this->assertStringContainsString('jobs.companyc.example 1;', $allowlist);
        $this->assertStringNotContainsString('pending.companyc.example', $allowlist);
    }

    private function createApprovedCompany(string $name, string $subdomain, string $customDomain, ?string $logo = null): Company
    {
        $company = Company::create([
            'name' => $name,
            'company_email' => strtolower(str_replace(' ', '', $name)).'@example.com',
            'email' => 'owner+'.strtolower(str_replace(' ', '', $name)).'@example.com',
            'password' => Hash::make('Secret123!'),
            'subdomain' => $subdomain,
            'logo' => $logo,
            'approval_status' => Company::APPROVAL_APPROVED,
            'is_active' => true,
            'allow_company_subdomain' => true,
            'allow_custom_domain' => true,
            'allow_subdomain_access' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);

        Domain::create([
            'company_id' => $company->id,
            'domain' => $customDomain,
            'type' => Domain::TYPE_CUSTOM,
            'is_primary' => true,
            'is_verified' => true,
            'verified_at' => now(),
            'status' => Domain::STATUS_ACTIVE,
            'ssl_status' => 'active',
        ]);

        app(FeatureAuthorizationService::class)->cloneDefaultRolesToCompany($company);

        return $company;
    }
}
