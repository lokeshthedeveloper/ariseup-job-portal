<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SocialAuthService;
use App\Support\CompanyResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SocialAuthController extends Controller
{
    public function __construct(
        private readonly SocialAuthService $socialAuthService,
        private readonly CompanyResolver $companyResolver
    ) {}

    public function providers(Request $request): JsonResponse
    {
        $hostname = $request->query('hostname')
            ?? $request->header('X-Portal-Hostname')
            ?? $this->companyResolver->extractHostname($request);

        $company = $hostname ? $this->companyResolver->resolveByHostname($hostname) : null;

        return response()->json([
            'success' => true,
            'data' => $this->socialAuthService->enabledProvidersForCompany($company),
        ]);
    }

    public function redirect(Request $request, string $provider)
    {
        $persona = (string) $request->query('persona', $request->is('api/*') ? 'employee' : 'company');
        $hostname = $request->query('hostname')
            ?? $request->header('X-Portal-Hostname')
            ?? $this->companyResolver->extractHostname($request);
        $company = $hostname ? $this->companyResolver->resolveByHostname($hostname) : null;

        $state = [
            'persona' => $persona,
            'hostname' => $hostname,
            'redirect_to' => $request->query('redirect_to'),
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
        $state = json_decode((string) base64_decode((string) $request->query('state', '')), true) ?: [];
        $persona = $state['persona'] ?? ($request->query('persona') ?: 'employee');
        $hostname = $state['hostname']
            ?? $request->query('hostname')
            ?? $request->header('X-Portal-Hostname')
            ?? $this->companyResolver->extractHostname($request);
        $company = $hostname ? $this->companyResolver->resolveByHostname($hostname) : null;

        $result = $this->socialAuthService->handleProviderCallback($provider, $persona, $company);

        if (! $result['success']) {
            if (! empty($state['redirect_to'])) {
                $sep = str_contains($state['redirect_to'], '?') ? '&' : '?';
                $params = ['oauth_error' => $result['message'] ?? 'Authentication failed.'];
                if (! empty($result['requires_account_linking']) && ! empty($result['linking_token'])) {
                    $params['requires_account_linking'] = '1';
                    $params['linking_token'] = $result['linking_token'];
                }

                return redirect()->away($state['redirect_to'].$sep.http_build_query($params));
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

        if (! empty($state['redirect_to']) && ! empty($result['token'])) {
            $sep = str_contains($state['redirect_to'], '?') ? '&' : '?';
            $query = http_build_query([
                'oauth_token' => $result['token'],
                'needs_resume_onboarding' => ! empty($result['needs_resume_onboarding']) ? '1' : '0',
                'provider' => $result['provider'] ?? $provider,
            ]);

            return redirect()->away($state['redirect_to'].$sep.$query);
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

    public function verifyLink(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'linking_token' => 'required|string|max:100',
            'password' => 'nullable|string',
            'otp' => 'nullable|string|between:4,6',
            'otp_type' => 'nullable|in:email,phone',
            'hostname' => 'nullable|string',
        ]);

        $hostname = $validated['hostname']
            ?? $request->header('X-Portal-Hostname')
            ?? $this->companyResolver->extractHostname($request);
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
}
