<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Domain;
use App\Services\SocialAuthService;
use App\Support\CompanyResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SocialAuthController extends Controller
{
    public function __construct(
        private readonly SocialAuthService $socialAuthService,
        private readonly CompanyResolver $companyResolver
    ) {}

    public function providers(Request $request): JsonResponse
    {
        $hostname = $this->companyResolver->resolveHostnameForRequest(
            $request,
            is_string($request->query('hostname')) ? $request->query('hostname') : null
        );

        $company = $hostname ? $this->companyResolver->resolveByHostname($hostname) : null;

        return response()->json([
            'success' => true,
            'data' => $this->socialAuthService->enabledProvidersForCompany($company),
        ]);
    }

    public function redirect(Request $request, string $provider)
    {
        $persona = (string) $request->query('persona', $request->is('api/*') ? 'employee' : 'company');
        $hostname = $this->companyResolver->resolveHostnameForRequest(
            $request,
            is_string($request->query('hostname')) ? $request->query('hostname') : null
        );
        $company = $hostname ? $this->companyResolver->resolveByHostname($hostname) : null;

        $state = [
            'persona' => $persona,
            'hostname' => $hostname,
            'company_id' => $company?->id,
            'redirect_to' => $this->sanitizeRedirectTarget($request->query('redirect_to'), $request, $company),
        ];

        $canon = $this->socialAuthService->canonicalProvider($provider);
        if (! $this->socialAuthService->isEnabledForCompany($company, $canon)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'AUTH_PROVIDER_DISABLED',
                    'message' => ucfirst($canon).' login is currently disabled.',
                ], 403);
            }

            abort(403, ucfirst($canon).' login is disabled for this portal.');
        }

        if ($request->expectsJson() || $request->query('mode') === 'url') {
            return response()->json([
                'success' => true,
                'redirect_url' => $this->socialAuthService->buildRedirectUrl($provider, $state, $company),
            ]);
        }

        return $this->socialAuthService->redirectToProvider($provider, $state, $company);
    }

    public function callback(Request $request, string $provider)
    {
        $rawState = is_string($request->query('state')) ? $request->query('state') : null;
        $stateCheck = $this->socialAuthService->verifyAndConsumeOAuthState($rawState, $provider);

        if (! $stateCheck['valid']) {
            $errMsg = 'Invalid or expired OAuth authentication session. Please try again.';
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'INVALID_OAUTH_STATE',
                    'message' => $errMsg,
                ], 403);
            }

            return redirect()->route('home')->with('error', $errMsg);
        }

        $state = $stateCheck['payload'];
        $persona = $state['persona'] ?? ($request->query('persona') ?: 'employee');
        $hostname = $state['hostname']
            ?? $this->companyResolver->resolveHostnameForRequest(
                $request,
                is_string($request->query('hostname')) ? $request->query('hostname') : null
            );
        $company = $hostname ? $this->companyResolver->resolveByHostname($hostname) : null;
        $safeRedirectTo = $this->sanitizeRedirectTarget($state['redirect_to'] ?? null, $request, $company);

        $result = $this->socialAuthService->handleProviderCallback($provider, $persona, $company);

        if (! $result['success']) {
            if ($safeRedirectTo !== null) {
                $sep = str_contains($safeRedirectTo, '?') ? '&' : '?';
                $params = ['oauth_error' => $result['message'] ?? 'Authentication failed.'];
                if (! empty($result['requires_account_linking']) && ! empty($result['linking_token'])) {
                    $params['requires_account_linking'] = '1';
                    $params['linking_token'] = $result['linking_token'];
                }

                return $this->redirectToValidatedTarget($safeRedirectTo.$sep.http_build_query($params));
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json($result, (int) ($result['status_code'] ?? 422));
            }

            return redirect()->route($persona === 'company' ? 'company.login' : 'home')
                ->with('error', $result['message']);
        }

        if ($persona === 'company' && ! $request->is('api/*')) {
            Auth::guard('company')->login($result['user']);

            return redirect()->route('company.dashboard');
        }

        if ($safeRedirectTo !== null && ! empty($result['token'])) {
            $exchangeCode = Str::random(48);
            Cache::put("oauth_exchange:{$exchangeCode}", [
                'token' => $result['token'],
                'persona' => $result['persona'],
                'needs_resume_onboarding' => ! empty($result['needs_resume_onboarding']),
                'provider' => $result['provider'] ?? $provider,
            ], now()->addSeconds(90));

            $sep = str_contains($safeRedirectTo, '?') ? '&' : '?';
            $query = http_build_query([
                'oauth_code' => $exchangeCode,
                'needs_resume_onboarding' => ! empty($result['needs_resume_onboarding']) ? '1' : '0',
                'provider' => $result['provider'] ?? $provider,
            ]);

            return $this->redirectToValidatedTarget($safeRedirectTo.$sep.$query);
        }

        return response()->json([
            'success' => true,
            'message' => 'Social authentication successful.',
            'data' => [
                'token' => $result['token'],
                'persona' => $result['persona'],
                'provider' => $result['provider'],
                'needs_resume_onboarding' => $result['needs_resume_onboarding'] ?? false,
                'has_uploaded_resume' => $result['has_uploaded_resume'] ?? true,
                'employee_id' => $result['user']->getKey(),
                'email' => $result['user']->email,
            ],
        ]);
    }

    public function exchange(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'oauth_code' => 'required|string|max:100',
        ]);

        $payload = Cache::pull('oauth_exchange:'.$validated['oauth_code']);
        if (! is_array($payload) || empty($payload['token'])) {
            return response()->json([
                'success' => false,
                'error_code' => 'OAUTH_CODE_EXPIRED',
                'message' => 'Your social login code has expired. Please sign in again.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $payload,
        ]);
    }

    public function verifyLink(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'linking_token' => 'required|string|max:100',
            'password' => 'nullable|string',
            'otp' => 'nullable|string|between:4,6',
            'otp_type' => 'nullable|in:email,phone',
            'hostname' => 'nullable|string',
        ]);

        $hostname = $this->companyResolver->resolveHostnameForRequest($request, $validated['hostname'] ?? null);
        $company = $hostname ? $this->companyResolver->resolveByHostname($hostname) : null;

        $result = $this->socialAuthService->completePendingSocialLink(
            $validated['linking_token'],
            $validated['password'] ?? null,
            $validated['otp'] ?? null,
            $validated['otp_type'] ?? 'email',
            $company
        );

        if (! $result['success']) {
            return response()->json($result, (int) ($result['status_code'] ?? 422));
        }

        return response()->json([
            'success' => true,
            'message' => 'Social login linked and signed in successfully.',
            'data' => [
                'token' => $result['token'],
                'provider' => $result['provider'],
                'needs_resume_onboarding' => $result['needs_resume_onboarding'] ?? false,
                'has_uploaded_resume' => $result['has_uploaded_resume'] ?? true,
                'employee_id' => $result['user']->getKey(),
                'email' => $result['user']->email,
            ],
        ]);
    }

    private function sanitizeRedirectTarget(mixed $rawTarget, Request $request, ?Company $company): ?string
    {
        if (! is_string($rawTarget)) {
            return null;
        }

        $target = trim($rawTarget);
        if ($target === '' || preg_match('/[\r\n\0]/', $target)) {
            return null;
        }

        if (str_starts_with($target, '/') && ! str_starts_with($target, '//') && ! str_starts_with($target, '/\\')) {
            return $target;
        }

        $parts = parse_url($target);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }

        if ($this->isAllowedRedirectHost($host, $request, $company)) {
            return $target;
        }

        return null;
    }

    private function isAllowedRedirectHost(string $host, Request $request, ?Company $company): bool
    {
        $cleanHost = CompanyResolver::stripLeadingWww((string) Domain::normalizeHost($host));
        if ($cleanHost === '') {
            return false;
        }

        $allowedHosts = [];
        $reqHost = CompanyResolver::stripLeadingWww((string) Domain::normalizeHost($request->getHost()));
        if ($reqHost !== '') {
            $allowedHosts[] = $reqHost;
        }

        $frontendHost = parse_url((string) config('app.frontend_url', ''), PHP_URL_HOST);
        if (is_string($frontendHost) && $frontendHost !== '') {
            $allowedHosts[] = CompanyResolver::stripLeadingWww((string) Domain::normalizeHost($frontendHost));
        }

        foreach ((array) config('app.platform_hosts', []) as $pHost) {
            $norm = CompanyResolver::stripLeadingWww((string) Domain::normalizeHost((string) $pHost));
            if ($norm !== '') {
                $allowedHosts[] = $norm;
            }
        }

        if ($company) {
            if ($company->subdomain) {
                $allowedHosts[] = CompanyResolver::stripLeadingWww((string) Domain::normalizeHost($company->subdomain));
                if (! str_contains($company->subdomain, '.')) {
                    $baseDomain = trim((string) config('app.tenant_base_domain', 'ariseup.in'));
                    $allowedHosts[] = strtolower($company->subdomain).'.'.$baseDomain;
                    $allowedHosts[] = strtolower($company->subdomain).'.local';
                }
            }
            foreach ($company->domains()->pluck('domain') as $domainHost) {
                $allowedHosts[] = CompanyResolver::stripLeadingWww((string) Domain::normalizeHost((string) $domainHost));
            }
        }

        return in_array($cleanHost, array_filter(array_unique($allowedHosts)), true);
    }

    private function redirectToValidatedTarget(string $url)
    {
        if (str_starts_with($url, '/')) {
            return redirect($url);
        }

        return redirect()->away($url);
    }
}
