<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralPackage extends Model
{
    use BelongsToCompany;

    public const COMMISSION_MODELS = ['fixed_per_hire', 'salary_percentage', 'milestone', 'joining_bonus', 'tier_based'];

    public const TRIGGER_STAGES = ['offer_accepted', 'joined', 'probation_completed'];

    protected $fillable = [
        'company_id',
        'name',
        'commission_model',
        'commission_value',
        'currency',
        'payout_trigger_stage',
        'rules',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'commission_value' => 'decimal:2',
            'rules' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ReferralJobAssignment::class);
    }
}
