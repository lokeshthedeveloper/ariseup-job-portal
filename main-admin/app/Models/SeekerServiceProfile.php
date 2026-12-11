<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SeekerServiceProfile extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'employee_id',
        'primary_category_id',
        'rate_type',
        'rate_amount',
        'currency',
        'work_start_time',
        'work_end_time',
        'is_available_now',
        'profile_visibility',
        'latitude',
        'longitude',
        'locality_text',
        'service_radius_km',
        'qr_code_token',
        'preferred_locale',
        'skills_text',
        'bio_en',
        'bio_hi',
    ];

    protected $casts = [
        'rate_amount' => 'decimal:2',
        'is_available_now' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'service_radius_km' => 'integer',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function primaryCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'primary_category_id');
    }

    public function contactRequests(): HasMany
    {
        return $this->hasMany(ServiceContactRequest::class, 'seeker_service_profile_id');
    }

    public function isWithinShiftWindow(?string $hhmm = null): bool
    {
        $nowTime = $hhmm ?: now()->format('H:i');
        $start = $this->work_start_time ?: '00:00';
        $end = $this->work_end_time ?: '23:59';

        if ($start <= $end) {
            return $nowTime >= $start && $nowTime <= $end;
        }

        // Overnight window (e.g. 22:00 to 06:00)
        return $nowTime >= $start || $nowTime <= $end;
    }
}
