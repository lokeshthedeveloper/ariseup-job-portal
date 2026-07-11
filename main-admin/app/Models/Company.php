<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use App\Notifications\CompanyResetPassword;

class Company extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        // Auth / contact fields
        'contact_name',
        'email',
        'password',
        'email_verified_at',
        // Company profile fields
        'theme_id',
        'name',
        'slug',
        'company_type',
        'phone',
        'phone_verified_at',
        'email_verified',
        'logo',
        'description',
        'industry',
        'company_size',
        'location',
        'website',
        'subdomain',
        'social_media_links',
        'job_categories',
        'about_us',
        'open_positions_note',
        'contact_info',
        'employee_benefits',
        'work_culture',
        'notable_clients_projects',
        'employee_reviews',
        'diversity_inclusion',
        'company_video',
        'application_process',
        'legal_information',
        'is_active',
        'address',
        'city',
        'district',
        'state',
        'country',
        'company_email',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'email_verified_at'  => 'datetime',
        'phone_verified_at'  => 'datetime',
        'email_verified'     => 'boolean',
        'social_media_links' => 'array',
        'job_categories'     => 'array',
        'contact_info'       => 'array',
        'is_active'          => 'boolean',
        'password'           => 'hashed',
    ];

    // -------------------------------------------------------------------------

    /**
     * Send the password reset notification.
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new CompanyResetPassword($token));
    }

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    /**
     * Get the theme associated with the company.
     */
    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    /**
     * Get the selected theme for this company.
     */
    public function selectedTheme()
    {
        return $this->belongsToMany(Theme::class, 'company_selected_themes')
            ->withTimestamps();
    }

    /**
     * Get the selected components with their theme information.
     */
    public function selectedComponents()
    {
        return $this->belongsToMany(Component::class, 'company_selected_components')
            ->withPivot('theme_id')
            ->withTimestamps();
    }

    /**
     * Employers who work under this company.
     */
    public function employers(): HasMany
    {
        return $this->hasMany(Employer::class);
    }

    /**
     * Employees who belong to this company.
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }


}
