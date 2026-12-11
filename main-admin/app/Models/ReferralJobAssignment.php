<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralJobAssignment extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'referral_package_id',
        'referral_partner_id',
        'job_posting_id',
        'custom_commission_value',
    ];

    protected function casts(): array
    {
        return [
            'custom_commission_value' => 'decimal:2',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(ReferralPackage::class, 'referral_package_id');
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(ReferralPartner::class, 'referral_partner_id');
    }

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }
}
