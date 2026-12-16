<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidatePrivacyConsent extends Model
{
    protected $fillable = [
        'candidate_id',
        'consent_type',
        'consent_value',
        'consent_text',
        'consent_version',
        'selected_company_ids',
        'source_tenant_id',
        'ip_address',
        'user_agent',
        'granted_at',
        'withdrawn_at',
    ];

    protected function casts(): array
    {
        return [
            'selected_company_ids' => 'array',
            'granted_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'candidate_id');
    }

    public function sourceTenant(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'source_tenant_id');
    }
}
