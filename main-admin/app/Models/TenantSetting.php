<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'favicon_path',
        'logo_size',
        'home_banner_image',
        'home_banner_pattern',
        'font_family',
        'layout_structure',
        'header_config',
        'footer_config',
        'registration_form_config',
        'theme_page_mappings',
        'seo_defaults',
        'default_locale',
        'supported_locales',
    ];

    protected $casts = [
        'header_config' => 'array',
        'footer_config' => 'array',
        'registration_form_config' => 'array',
        'theme_page_mappings' => 'array',
        'seo_defaults' => 'array',
        'supported_locales' => 'array',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
