<?php

namespace App\Support;

use App\Models\Company;

class CompanyResolver
{
    /**
     * Resolve company dynamically from the request headers, input, or host.
     */
    public function resolveFromRequest(\Illuminate\Http\Request $request): ?Company
    {
        $hostname = $request->header('X-Portal-Hostname')
            ?? $request->header('Origin')
            ?? $request->header('Referer')
            ?? $request->input('hostname')
            ?? $request->getHost();

        return $this->resolveByHostname($hostname);
    }

    public function resolveByHostname(?string $hostname): ?Company
    {
        if (!$hostname) {
            return null;
        }

        $hostname = rtrim($hostname, '/');
        $hostname = parse_url($hostname, PHP_URL_HOST) ?: $hostname;
        $cleanHost = str_replace('www.', '', $hostname);
        $parts = explode('.', $cleanHost);
        $subdomainPart = count($parts) > 2 ? $parts[0] : null;

        return Company::where('is_active', true)
            ->where(function ($query) use ($hostname, $cleanHost, $subdomainPart) {
                $query->where('website', $hostname)
                    ->orWhere('website', 'http://' . $hostname)
                    ->orWhere('website', 'https://' . $hostname)
                    ->orWhere('website', 'http://' . $hostname . '/')
                    ->orWhere('website', 'https://' . $hostname . '/')
                    ->orWhere('website', 'www.' . $hostname)
                    ->orWhere('website', 'http://www.' . $hostname)
                    ->orWhere('website', 'https://www.' . $hostname)
                    ->orWhere('subdomain', $hostname)
                    ->orWhere('subdomain', $cleanHost);

                if ($cleanHost !== $hostname) {
                    $query->orWhere('website', $cleanHost)
                        ->orWhere('website', 'http://' . $cleanHost)
                        ->orWhere('website', 'https://' . $cleanHost)
                        ->orWhere('website', 'http://' . $cleanHost . '/')
                        ->orWhere('website', 'https://' . $cleanHost . '/');
                }

                if ($subdomainPart) {
                    $query->orWhere('subdomain', $subdomainPart);
                }
            })
            ->first();
    }
}
