<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('companies') && ! Schema::hasColumn('companies', 'candidate_privacy_mode')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->string('candidate_privacy_mode', 30)->default('private')->after('share_candidate_pool');
            });

            DB::table('companies')
                ->where('share_candidate_pool', true)
                ->update(['candidate_privacy_mode' => 'network_allowed']);
        }

        if (Schema::hasTable('employee_profiles')) {
            Schema::table('employee_profiles', function (Blueprint $table) {
                if (! Schema::hasColumn('employee_profiles', 'sharing_consent')) {
                    $table->boolean('sharing_consent')->default(true)->after('profile_visibility');
                }
                if (! Schema::hasColumn('employee_profiles', 'privacy_mode')) {
                    $table->string('privacy_mode', 30)->default('network_allowed')->after('sharing_consent');
                }
                if (! Schema::hasColumn('employee_profiles', 'allow_email_reveal')) {
                    $table->boolean('allow_email_reveal')->default(true)->after('privacy_mode');
                }
                if (! Schema::hasColumn('employee_profiles', 'allow_mobile_reveal')) {
                    $table->boolean('allow_mobile_reveal')->default(true)->after('allow_email_reveal');
                }
                if (! Schema::hasColumn('employee_profiles', 'allow_resume_download')) {
                    $table->boolean('allow_resume_download')->default(true)->after('allow_mobile_reveal');
                }
                if (! Schema::hasColumn('employee_profiles', 'allow_source_company_visibility')) {
                    $table->boolean('allow_source_company_visibility')->default(true)->after('allow_resume_download');
                }
            });
        }

        if (! Schema::hasTable('resume_unlocks')) {
            Schema::create('resume_unlocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->string('unlocked_by_type', 120);
                $table->unsignedBigInteger('unlocked_by_id');
                $table->foreignId('source_company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('company_employee_id')->nullable()->constrained('company_employee')->nullOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('employee_profile_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
                $table->foreignId('job_posting_id')->nullable()->constrained('job_postings')->nullOnDelete();
                $table->string('unlock_scope', 25)->default('company');
                $table->string('scope_hash', 160)->unique();
                $table->boolean('is_cross_company')->default(false);
                $table->decimal('credits_charged', 10, 2)->default(0);
                $table->foreignId('wallet_id')->nullable()->constrained('wallets')->nullOnDelete();
                $table->foreignId('credit_transaction_id')->nullable()->constrained('credit_transactions')->nullOnDelete();
                $table->timestamp('unlocked_at')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'employee_id'], 'resume_unlocks_comp_emp_idx');
                $table->index(['source_company_id', 'unlocked_at'], 'resume_unlocks_src_date_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('resume_unlocks');

        if (Schema::hasTable('employee_profiles')) {
            Schema::table('employee_profiles', function (Blueprint $table) {
                $cols = array_filter([
                    'sharing_consent',
                    'privacy_mode',
                    'allow_email_reveal',
                    'allow_mobile_reveal',
                    'allow_resume_download',
                    'allow_source_company_visibility',
                ], fn (string $c) => Schema::hasColumn('employee_profiles', $c));

                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('companies') && Schema::hasColumn('companies', 'candidate_privacy_mode')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('candidate_privacy_mode');
            });
        }
    }
};
