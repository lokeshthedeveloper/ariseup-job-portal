<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Domain;
use App\Services\BillingAndQuotaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CompanyResolver
{
    public function resolveHostnameForRequest(Request $request, ?string $requestedHostname = null): ?string
    {
        $requestHost = Domain::normalizeHost($request->getHost());

        if ($this->canUseForwardedPortalHost($request, $requestHost)) {
            $candidate = $requestedHostname
                ?? $request->header('X-Portal-Hostname')
                ?? $request->input('hostname')
                ?? $requestHost;

            return Domain::normalizeHost($candidate) ?: $requestHost;
        }

        return $requestHost;
    }

    public function extractHostname(Request $request): ?string
    {
        return $this->resolveHostnameForRequest($request);
    }

    private function canUseForwardedPortalHost(Request $request, ?string $requestHost): bool
    {
        if (app()->environment('testing')) {
            return true;
        }

        $configuredSecret = (string) config('app.internal_proxy_secret', '');
        $providedSecret = (string) $request->header('X-Internal-Proxy-Secret', '');
        if ($configuredSecret !== '') {
            return $providedSecret !== '' && hash_equals($configuredSecret, $providedSecret);
        }

        if (! app()->environment(['local', 'development'])) {
            return false;
        }

        if (! $requestHost) {
            return true;
        }

        $platformHosts = array_map(
            static fn ($h) => self::stripLeadingWww((string) Domain::normalizeHost((string) $h)),
            (array) config('app.platform_hosts', ['localhost', '127.0.0.1', 'nginx'])
        );

        return in_array(self::stripLeadingWww($requestHost), array_filter($platformHosts), true);
    }

    /**
     * Resolve active & approved company dynamically from request.
     */
    public function resolveFromRequest(Request $request): ?Company
    {
        $result = $this->resolveDetailedFromRequest($request);

        return $result['status'] === 'active' ? $result['company'] : null;
    }

    /**
     * Resolve active & approved company by hostname.
     */
    public function resolveByHostname(?string $hostname): ?Company
    {
        $result = $this->resolveDetailedByHostname($hostname);

        return $result['status'] === 'active' ? $result['company'] : null;
    }

    /**
     * Resolve detailed tenant state from HTTP request.
     *
     * @return array{status: string, company: ?Company, domain: ?Domain, hostname: ?string}
     */
    public function resolveDetailedFromRequest(Request $request): array
    {
        $hostname = $this->extractHostname($request);

        return $this->resolveDetailedByHostname($hostname);
    }

    /**
     * Resolve detailed tenant state by hostname with Redis/Cache host mapping.
     *
     * @return array{status: string, company: ?Company, domain: ?Domain, hostname: ?string}
     */
    public function resolveDetailedByHostname(?string $hostname): array
    {
        $normalizedHost = Domain::normalizeHost($hostname);
        if (! $normalizedHost) {
            return [
                'status' => 'not_found',
                'company' => null,
                'domain' => null,
                'hostname' => null,
            ];
        }

        $cleanHost = self::stripLeadingWww($normalizedHost);
        $cacheKey = "tenant:host_map:{$cleanHost}";

        $mapping = Cache::remember($cacheKey, now()->addHours(12), function () use ($normalizedHost, $cleanHost) {
            $domain = Domain::query()
                ->whereIn('domain', array_unique([$normalizedHost, $cleanHost]))
                ->first();

            if ($domain) {
                return [
                    'company_id' => $domain->company_id,
                    'domain_id' => $domain->id,
                ];
            }

            $company = $this->findCompanyFallback($normalizedHost, $cleanHost);

            return $company ? [
                'company_id' => $company->id,
                'domain_id' => null,
            ] : null;
        });

        if (! $mapping || empty($mapping['company_id'])) {
            return [
                'status' => 'not_found',
                'company' => null,
                'domain' => null,
                'hostname' => $normalizedHost,
            ];
        }

        $company = Company::find($mapping['company_id']);
        $domain = ! empty($mapping['domain_id']) ? Domain::find($mapping['domain_id']) : null;

        if (! $company) {
            Cache::forget($cacheKey);

            return [
                'status' => 'not_found',
                'company' => null,
                'domain' => null,
                'hostname' => $normalizedHost,
            ];
        }

        $status = $this->evaluateTenantStatus($company, $domain);

        return [
            'status' => $status,
            'company' => $company,
            'domain' => $domain,
            'hostname' => $normalizedHost,
        ];
    }

    public function clearCacheForCompany(Company $company, array $extraHosts = []): void
    {
        $hosts = $extraHosts;

        if ($company->subdomain) {
            $hosts[] = $company->subdomain;
            if (! str_contains($company->subdomain, '.')) {
                $baseSub = strtolower(trim($company->subdomain));
                foreach (['ariseup.in', 'local', 'test', 'localhost'] as $suffix) {
                    $hosts[] = "{$baseSub}.{$suffix}";
                }
            }
        }

        if ($company->website) {
            $hosts[] = $company->website;
        }

        foreach ($company->domains()->pluck('domain') as $domainHost) {
            $hosts[] = $domainHost;
        }

        foreach (array_unique($hosts) as $rawHost) {
            $normalized = Domain::normalizeHost($rawHost);
            if (! $normalized) {
                continue;
            }
            $clean = self::stripLeadingWww($normalized);
            foreach (array_unique([$normalized, $clean]) as $hostVariant) {
                Cache::forget("tenant:host_map:{$hostVariant}");
                Cache::forget("theme_config:{$hostVariant}");
                Cache::forget("theme_config:company:{$company->id}:{$hostVariant}");
            }
        }
    }

    public static function stripLeadingWww(string $host): string
    {
        return (string) preg_replace('/^www\./i', '', $host);
    }

    private function findCompanyFallback(string $hostname, string $cleanHost): ?Company
    {
        $parts = explode('.', $cleanHost);
        $subdomainPart = count($parts) > 2 ? $parts[0] : null;

        return Company::query()
            ->where(function ($query) use ($hostname, $cleanHost, $subdomainPart) {
                $query->where('website', $hostname)
                    ->orWhere('website', 'http://'.$hostname)
                    ->orWhere('website', 'https://'.$hostname)
                    ->orWhere('website', 'http://'.$hostname.'/')
                    ->orWhere('website', 'https://'.$hostname.'/')
                    ->orWhere('website', 'www.'.$hostname)
                    ->orWhere('website', 'http://www.'.$hostname)
                    ->orWhere('website', 'https://www.'.$hostname)
                    ->orWhere('subdomain', $hostname)
                    ->orWhere('subdomain', $cleanHost);

                if ($cleanHost !== $hostname) {
                    $query->orWhere('website', $cleanHost)
                        ->orWhere('website', 'http://'.$cleanHost)
                        ->orWhere('website', 'https://'.$cleanHost)
                        ->orWhere('website', 'http://'.$cleanHost.'/')
                        ->orWhere('website', 'https://'.$cleanHost.'/');
                }

                if ($subdomainPart) {
                    $query->orWhere('subdomain', $subdomainPart);
                }
            })
            ->orderByDesc('is_active')
            ->first();
    }

    private function evaluateTenantStatus(Company $company, ?Domain $domain): string
    {
        if ($company->approval_status === Company::APPROVAL_PENDING) {
            return 'pending';
        }

        if ($company->approval_status === Company::APPROVAL_REJECTED) {
            return 'rejected';
        }

        if ($company->approval_status === Company::APPROVAL_SUSPENDED || ! $company->is_active) {
            return 'suspended';
        }

        if ($domain && (! $domain->is_verified || $domain->status !== Domain::STATUS_ACTIVE)) {
            return $domain->status === Domain::STATUS_SUSPENDED ? 'suspended' : 'domain_pending';
        }

        if (! $domain) {
            if (! $company->allow_subdomain_access || ! $company->allow_company_subdomain) {
                return 'subdomain_disabled';
            }

            $plan = app(BillingAndQuotaService::class)->effectivePlanForCompany($company);
            if ($plan && ! $plan->allow_company_subdomain) {
                return 'subdomain_disabled';
            }
        }

        if ($domain) {
            if ($domain->type === Domain::TYPE_SUBDOMAIN && (! $company->allow_subdomain_access || ! $company->allow_company_subdomain)) {
                return 'subdomain_disabled';
            }

            if ($domain->type === Domain::TYPE_CUSTOM && ! $company->allow_custom_domain) {
                return 'custom_domain_disabled';
            }

            $plan = app(BillingAndQuotaService::class)->effectivePlanForCompany($company);
            if ($plan) {
                if ($domain->type === Domain::TYPE_SUBDOMAIN && ! $plan->allow_company_subdomain) {
                    return 'subdomain_disabled';
                }
                if ($domain->type === Domain::TYPE_CUSTOM && ! $plan->allow_custom_domain) {
                    return 'custom_domain_disabled';
                }
            }
        }

        return 'active';
    }
}
