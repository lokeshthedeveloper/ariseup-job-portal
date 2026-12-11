<?php

namespace App\Models;

use App\Support\Traits\HasFeatureRoles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Employer extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use HasFeatureRoles;
    use Notifiable;
    use SoftDeletes;

    /**
     * The table associated with the model.
     */
    protected $table = 'employers';

    protected $fillable = [
        'company_id',
        'parent_employer_id',
        'role_label',
        'permissions',
        'fullname',
        'company_name',
        'company_type',
        'logo',
        'email',
        'password',
        'mobile_number',
        'industry_id',
        'country_id',
        'state_id',
        'district_id',
        'city_id',
        'address',
        'website',
        'description',
        'social_media_links',
        'terms_accepted_at',
        'email_verified_at',
        'phone_verified_at',
        'is_verified',
        'is_active',
    ];

    protected $appends = ['logo_url'];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'permissions' => 'array',
            'social_media_links' => 'array',
            'terms_accepted_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'is_verified' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (!$this->logo) {
            return null;
        }
        return str_starts_with($this->logo, 'http')
            ? $this->logo
            : asset('storage/' . ltrim($this->logo, '/'));
    }

    public function rootEmployerId(): int
    {
        return (int) ($this->parent_employer_id ?: $this->id);
    }

    /**
     * The company this employer belongs to.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function parentEmployer(): BelongsTo
    {
        return $this->belongsTo(Employer::class, 'parent_employer_id');
    }

    public function teamMembers(): HasMany
    {
        return $this->hasMany(Employer::class, 'parent_employer_id');
    }

    public function jobPostings(): HasMany
    {
        return $this->hasMany(JobPosting::class);
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function socialAccounts(): MorphMany
    {
        return $this->morphMany(SocialAccount::class, 'authenticatable');
    }

    /**
     * Employees managed by this employer.
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'employer_id');
    }
}
