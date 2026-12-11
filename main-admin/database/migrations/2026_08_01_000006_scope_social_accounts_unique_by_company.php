<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_accounts', function (Blueprint $table) {
            try {
                $table->dropUnique(['provider', 'provider_id']);
            } catch (\Throwable) {
                // Index may already differ across drivers
            }

            $table->unique(['company_id', 'provider', 'provider_id'], 'social_accounts_company_provider_unique');
        });
    }

    public function down(): void
    {
        Schema::table('social_accounts', function (Blueprint $table) {
            try {
                $table->dropUnique('social_accounts_company_provider_unique');
            } catch (\Throwable) {
                // Ignore if missing
            }

            $table->unique(['provider', 'provider_id']);
        });
    }
};
