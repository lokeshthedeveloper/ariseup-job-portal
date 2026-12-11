<?php

namespace App\Models;

use App\Support\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfferLetter extends Model
{
    use BelongsToCompany;

    public const STATUSES = ['draft', 'sent', 'accepted', 'declined'];

    protected $fillable = [
        'company_id',
        'job_application_id',
        'offered_ctc',
        'currency',
        'joining_date',
        'expiry_date',
        'letter_content',
        'pdf_path',
        'status',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'offered_ctc' => 'decimal:2',
            'joining_date' => 'date',
            'expiry_date' => 'date',
            'responded_at' => 'datetime',
        ];
    }

    public function jobApplication(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class);
    }
}
