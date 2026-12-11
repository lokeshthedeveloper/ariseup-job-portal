<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('approval_status', 30)->default('pending')->after('is_active');
            $table->timestamp('approved_at')->nullable()->after('approval_status');
            $table->foreignId('approved_by')->nullable()->after('approved_at')->constrained('admins')->nullOnDelete();
            $table->text('rejection_reason')->nullable()->after('approved_by');
            $table->timestamp('terms_accepted_at')->nullable()->after('rejection_reason');

            $table->foreignId('industry_id')->nullable()->after('industry')->constrained('industries')->nullOnDelete();

            $table->string('portal_mode', 30)->default('corporate_erp')->after('company_type');
            $table->string('identity_mode', 30)->default('network_profile')->after('portal_mode');
            $table->boolean('allow_multiple_profiles_per_contact')->default(false)->after('identity_mode');

            $table->boolean('share_jobs_pool')->default(false)->after('allow_multiple_profiles_per_contact');
            $table->boolean('share_candidate_pool')->default(false)->after('share_jobs_pool');
            $table->boolean('share_referral_pool')->default(false)->after('share_candidate_pool');
            $table->boolean('access_shared_jobs')->default(false)->after('share_referral_pool');
            $table->boolean('access_shared_candidates')->default(false)->after('access_shared_jobs');

            $table->index('approval_status');
            $table->index(['is_active', 'approval_status']);
        });

        // Existing active companies are marked approved so active tenants remain functional.
        DB::table('companies')->where('is_active', true)->update([
            'approval_status' => 'approved',
            'approved_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex(['is_active', 'approval_status']);
            $table->dropIndex(['approval_status']);
            $table->dropForeign(['approved_by']);
            $table->dropForeign(['industry_id']);

            $table->dropColumn([
                'approval_status',
                'approved_at',
                'approved_by',
                'rejection_reason',
                'terms_accepted_at',
                'industry_id',
                'portal_mode',
                'identity_mode',
                'allow_multiple_profiles_per_contact',
                'share_jobs_pool',
                'share_candidate_pool',
                'share_referral_pool',
                'access_shared_jobs',
                'access_shared_candidates',
            ]);
        });
    }
};
