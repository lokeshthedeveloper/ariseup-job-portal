<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CandidatePrivacyConsent;
use App\Models\Company;
use App\Models\CompanyEmployee;
use App\Models\Employee;
use App\Models\EmployeeProfile;
use App\Models\PlatformSetting;
use App\Models\ResumeAccessLog;
use App\Models\ResumeAccessPermission;
use App\Models\ResumeAccessRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CandidatePrivacyService
{
    public const MODE_PRIVATE = 'private';

    public const MODE_DISCOVERABLE = 'discoverable';

    public const MODE_SELECTED_COMPANIES = 'selected_companies';

    public const PRIVACY_POLICY_VERSION = '2026.1';

    public const SHARING_CONSENT_VERSION = '2026.1';

    public const PRIVACY_POLICY_TEXT = 'I have read and accept the portal Privacy Policy and Terms of Service.';

    public const SHARING_CONSENT_TEXT = 'I explicitly consent to allow eligible verified companies under my selected Resume & Profile Privacy setting to discover my limited professional summary and request permission to view my resume.';

    /**
     * Whether candidate cross-company sharing options (Discoverable / Selected Companies)
     * are allowed by both Super Admin global setting and this Company's policy.
     */
    public function companyAllowsSharingOptions(Company $company): bool
    {
        return PlatformSetting::getBool('candidate_cross_tenant_discovery_enabled', true)
            && (bool) ($company->allow_candidate_sharing_options ?? false);
    }

    /**
     * Normalize incoming privacy_mode variants into canonical storage mode.
     */
    public function normalizeMode(?string $rawMode, bool $sharingConsent = false): string
    {
        return match ($rawMode) {
            self::MODE_DISCOVERABLE, 'discoverable_with_permission', 'network_discoverable', 'network_allowed' => self::MODE_DISCOVERABLE,
            self::MODE_SELECTED_COMPANIES => self::MODE_SELECTED_COMPANIES,
            self::MODE_PRIVATE, 'contact_restricted' => self::MODE_PRIVATE,
            default => $sharingConsent ? self::MODE_DISCOVERABLE : self::MODE_PRIVATE,
        };
    }

    /**
     * Apply candidate privacy settings, record separate consent audit records, and optionally revoke existing access.
     */
    public function applyPrivacyPreferences(
        Employee $employee,
        EmployeeProfile $profile,
        ?CompanyEmployee $membership,
        Company $sourceTenant,
        array $input,
        ?Request $request = null
    ): EmployeeProfile {
        $rawMode = $input['privacy_mode'] ?? null;
        $incomingConsent = array_key_exists('sharing_consent', $input)
            ? (bool) $input['sharing_consent']
            : null;

        $mode = $this->normalizeMode(
            is_string($rawMode) ? $rawMode : ($profile->privacy_mode ?? self::MODE_PRIVATE),
            $incomingConsent ?? (bool) $profile->sharing_consent
        );

        // If sharing_consent was explicitly sent false without changing mode to discoverable/selected, force private.
        if ($incomingConsent === false && ! in_array($rawMode, [self::MODE_DISCOVERABLE, self::MODE_SELECTED_COMPANIES], true)) {
            $mode = self::MODE_PRIVATE;
        }

        $isDiscoveryEnabled = in_array($mode, [self::MODE_DISCOVERABLE, self::MODE_SELECTED_COMPANIES], true);
        $selectedCompanyIds = $mode === self::MODE_SELECTED_COMPANIES
            ? array_values(array_unique(array_filter(array_map('intval', (array) ($input['selected_discovery_company_ids'] ?? [])))))
            : [];

        if ($mode === self::MODE_SELECTED_COMPANIES && empty($selectedCompanyIds)) {
            // Do not silently expose globally when selected_companies list is empty.
            $isDiscoveryEnabled = false;
        }

        DB::transaction(function () use (
            $employee,
            $profile,
            $membership,
            $sourceTenant,
            $mode,
            $isDiscoveryEnabled,
            $selectedCompanyIds,
            $input,
            $request
        ) {
            $profile->update([
                'privacy_mode' => $mode,
                'sharing_consent' => $isDiscoveryEnabled,
                'selected_discovery_company_ids' => $selectedCompanyIds,
                'allow_email_reveal' => array_key_exists('allow_email_reveal', $input)
                    ? (bool) $input['allow_email_reveal']
                    : (bool) ($profile->allow_email_reveal ?? false),
                'allow_mobile_reveal' => array_key_exists('allow_mobile_reveal', $input)
                    ? (bool) $input['allow_mobile_reveal']
                    : (bool) ($profile->allow_mobile_reveal ?? false),
                'allow_resume_download' => array_key_exists('allow_resume_download', $input)
                    ? (bool) $input['allow_resume_download']
                    : (bool) ($profile->allow_resume_download ?? false),
                'allow_source_company_visibility' => array_key_exists('allow_source_company_visibility', $input)
                    ? (bool) $input['allow_source_company_visibility']
                    : (bool) ($profile->allow_source_company_visibility ?? true),
                'notify_on_resume_access' => array_key_exists('notify_on_resume_access', $input)
                    ? (bool) $input['notify_on_resume_access']
                    : (bool) ($profile->notify_on_resume_access ?? true),
                'notify_on_access_requests' => array_key_exists('notify_on_access_requests', $input)
                    ? (bool) $input['notify_on_access_requests']
                    : (bool) ($profile->notify_on_access_requests ?? true),
            ]);

            if ($membership) {
                $membership->update([
                    'share_profile_consent' => $isDiscoveryEnabled,
                ]);
            }

            if (! empty($input['privacy_policy_accepted']) || ! empty($input['terms_accepted'])) {
                $this->recordConsent(
                    candidateId: $employee->id,
                    consentType: 'privacy_policy',
                    consentValue: 'accepted',
                    consentText: (string) ($input['privacy_policy_text'] ?? self::PRIVACY_POLICY_TEXT),
                    consentVersion: (string) ($input['privacy_policy_version'] ?? self::PRIVACY_POLICY_VERSION),
                    selectedCompanyIds: null,
                    sourceTenantId: $sourceTenant->id,
                    request: $request,
                );
            }

            if (array_key_exists('cross_company_sharing_consent', $input)
                || array_key_exists('privacy_mode', $input)
                || array_key_exists('sharing_consent', $input)
            ) {
                $this->recordConsent(
                    candidateId: $employee->id,
                    consentType: 'cross_company_sharing',
                    consentValue: $mode,
                    consentText: (string) ($input['sharing_consent_text'] ?? self::SHARING_CONSENT_TEXT),
                    consentVersion: (string) ($input['sharing_consent_version'] ?? self::SHARING_CONSENT_VERSION),
                    selectedCompanyIds: $selectedCompanyIds ?: null,
                    sourceTenantId: $sourceTenant->id,
                    request: $request,
                    withdrawnAt: $isDiscoveryEnabled ? null : now(),
                );
            }

            // Revoke existing active permissions if requested or for removed companies in selected_companies mode.
            if (! empty($input['revoke_existing_permissions'])) {
                $query = ResumeAccessPermission::query()
                    ->where('candidate_id', $employee->id)
                    ->where('status', ResumeAccessPermission::STATUS_APPROVED)
                    ->whereNull('revoked_at');

                if ($mode === self::MODE_SELECTED_COMPANIES) {
                    $query->whereNotIn('requesting_tenant_id', $selectedCompanyIds ?: [0]);
                }

                foreach ($query->get() as $perm) {
                    $this->revokePermissionInstance($perm, $employee->id, 'privacy_preference_changed', $request);
                }
            }
        });

        ActivityLog::record('candidate.privacy.updated', $employee, $profile, $sourceTenant->id, [
            'privacy_mode' => $mode,
            'sharing_consent' => $isDiscoveryEnabled,
            'selected_discovery_company_ids' => $selectedCompanyIds,
        ], $request);

        return $profile->fresh();
    }

    public function recordConsent(
        int $candidateId,
        string $consentType,
        string $consentValue,
        string $consentText,
        string $consentVersion,
        ?array $selectedCompanyIds,
        ?int $sourceTenantId,
        ?Request $request = null,
        ?\DateTimeInterface $withdrawnAt = null,
    ): CandidatePrivacyConsent {
        return CandidatePrivacyConsent::query()->create([
            'candidate_id' => $candidateId,
            'consent_type' => $consentType,
            'consent_value' => $consentValue,
            'consent_text' => $consentText,
            'consent_version' => $consentVersion,
            'selected_company_ids' => $selectedCompanyIds,
            'source_tenant_id' => $sourceTenantId,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'granted_at' => $withdrawnAt ? null : now(),
            'withdrawn_at' => $withdrawnAt,
        ]);
    }

    public function revokePermissionInstance(
        ResumeAccessPermission $permission,
        int $actorId,
        string $reason = 'revoked_by_candidate',
        ?Request $request = null
    ): ResumeAccessPermission {
        $permission->forceFill([
            'status' => ResumeAccessPermission::STATUS_REVOKED,
            'revoked_at' => now(),
        ])->save();

        if ($permission->accessRequest) {
            $permission->accessRequest->forceFill([
                'status' => ResumeAccessRequest::STATUS_REVOKED,
                'responded_at' => now(),
            ])->save();
        }

        ResumeAccessLog::query()->create([
            'candidate_id' => $permission->candidate_id,
            'resume_id' => $permission->resume_id,
            'tenant_id' => $permission->requesting_tenant_id,
            'user_id' => $actorId,
            'actor_type' => Employee::class,
            'permission_id' => $permission->id,
            'action' => $reason,
            'accessed_at' => now(),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'metadata' => ['reason' => $reason],
        ]);

        return $permission->fresh();
    }
}
