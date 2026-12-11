<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete();
            $table->string('favicon_path')->nullable();
            $table->string('font_family', 80)->default('Plus Jakarta Sans');
            $table->string('layout_structure', 40)->default('default');
            $table->json('header_config')->nullable();
            $table->json('footer_config')->nullable();
            $table->json('registration_form_config')->nullable();
            $table->json('theme_page_mappings')->nullable();
            $table->json('seo_defaults')->nullable();
            $table->string('default_locale', 10)->default('en');
            $table->json('supported_locales')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_settings');
    }
};
