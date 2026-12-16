<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ServiceContactRequest extends Model
{
    use BelongsToCompany;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'company_id',
        'sender_type',
        'sender_id',
        'target_employee_id',
        'seeker_service_profile_id',
        'request_kind',
        'reason',
        'message',
        'status',
        'responded_at',
    ];

    protected $casts = [
        'responded_at' => 'datetime',
    ];

    public function sender(): MorphTo
    {
        return $this->morphTo();
    }

    public function targetEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'target_employee_id');
    }

    public function serviceProfile(): BelongsTo
    {
        return $this->belongsTo(SeekerServiceProfile::class, 'seeker_service_profile_id');
    }
}
