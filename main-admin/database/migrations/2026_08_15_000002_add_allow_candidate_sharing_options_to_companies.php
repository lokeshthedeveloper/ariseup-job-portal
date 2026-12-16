<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('companies') && ! Schema::hasColumn('companies', 'allow_candidate_sharing_options')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->boolean('allow_candidate_sharing_options')
                    ->default(false)
                    ->after('allow_resume_access_requests');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('companies') && Schema::hasColumn('companies', 'allow_candidate_sharing_options')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('allow_candidate_sharing_options');
            });
        }
    }
};
