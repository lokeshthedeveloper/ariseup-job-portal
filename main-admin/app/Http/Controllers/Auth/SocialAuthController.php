<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SocialAuthService;
use App\Support\CompanyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SocialAuthController extends Controller
{
    public function __construct(
        private readonly SocialAuthService $socialAuthService,
        private readonly CompanyResolver $companyResolver
    ) {
    }

    public function redirect(Request $request, string $provider)
    {
        $persona = $request->query('persona', 'company');
        $hostname = $request->query('hostname') ?? $this->companyResolver->extractHostname($request);

        return $this->socialAuthService->redirectToProvider($provider, [
            'persona' => $persona,
            'hostname' => $hostname,
            'redirect_to' => $request->query('redirect_to'),
        ]);
    }

    public function callback(Request $request, string $provider)
    {
        $state = json_decode((string) base64_decode((string) $request->query('state', '')), true) ?: [];
        $persona = $state['persona'] ?? 'company';
        $hostname = $state['hostname'] ?? null;
        $company = $hostname ? $this->companyResolver->resolveByHostname($hostname) : null;

        $result = $this->socialAuthService->handleProviderCallback($provider, $persona, $company);

        if (!$result['success']) {
            if (!empty($state['redirect_to'])) {
                $sep = str_contains($state['redirect_to'], '?') ? '&' : '?';
                return redirect()->away($state['redirect_to'] . $sep . 'oauth_error=' . urlencode($result['message'] ?? 'Authentication failed.'));
            }
            return redirect()->route($persona === 'company' ? 'company.login' : 'home')
                ->with('error', $result['message']);
        }

        if ($persona === 'company') {
            Auth::guard('company')->login($result['user']);
            return redirect()->route('company.dashboard');
        }

        if (!empty($state['redirect_to']) && !empty($result['token'])) {
            $sep = str_contains($state['redirect_to'], '?') ? '&' : '?';
            return redirect()->away($state['redirect_to'] . $sep . 'oauth_token=' . urlencode($result['token']));
        }

        return response()->json($result);
    }
}
