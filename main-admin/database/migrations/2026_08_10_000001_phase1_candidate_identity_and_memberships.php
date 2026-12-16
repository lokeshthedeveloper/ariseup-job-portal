<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('companies') && ! Schema::hasColumn('companies', 'require_candidate_approval')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->boolean('require_candidate_approval')
                    ->default(false)
                    ->after('allow_multiple_profiles_per_contact');
            });
        }

        if (Schema::hasTable('subscription_plans') && ! Schema::hasColumn('subscription_plans', 'max_approved_candidates')) {
            Schema::table('subscription_plans', function (Blueprint $table) {
                $table->unsignedInteger('max_approved_candidates')
                    ->nullable()
                    ->after('max_candidate_views');
            });
        }

        if (Schema::hasTable('company_employee')) {
            Schema::table('company_employee', function (Blueprint $table) {
                if (! Schema::hasColumn('company_employee', 'approval_status')) {
                    $table->string('approval_status', 25)->default('approved')->after('status');
                }
                if (! Schema::hasColumn('company_employee', 'approved_by')) {
                    $table->unsignedBigInteger('approved_by')->nullable()->after('approval_status');
                }
                if (! Schema::hasColumn('company_employee', 'approved_by_type')) {
                    $table->string('approved_by_type', 60)->nullable()->after('approved_by');
                }
                if (! Schema::hasColumn('company_employee', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable()->after('approved_by_type');
                }
                if (! Schema::hasColumn('company_employee', 'rejected_at')) {
                    $table->timestamp('rejected_at')->nullable()->after('approved_at');
                }
                if (! Schema::hasColumn('company_employee', 'rejection_reason')) {
                    $table->text('rejection_reason')->nullable()->after('rejected_at');
                }
                if (! Schema::hasColumn('company_employee', 'suspended_at')) {
                    $table->timestamp('suspended_at')->nullable()->after('rejection_reason');
                }
                $table->index(['company_id', 'approval_status'], 'company_employee_company_approval_idx');
            });

            DB::table('company_employee')
                ->where('status', 1)
                ->whereNull('approved_at')
                ->update([
                    'approval_status' => 'approved',
                    'approved_at' => DB::raw('COALESCE(joined_at, created_at)'),
                ]);

            DB::table('company_employee')
                ->where('status', 0)
                ->where('approval_status', 'approved')
                ->update([
                    'approval_status' => 'suspended',
                    'suspended_at' => DB::raw('updated_at'),
                ]);
        }

        if (Schema::hasTable('employees')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->index('mobile_number', 'employees_mobile_number_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employees')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropIndex('employees_mobile_number_idx');
            });
        }

        if (Schema::hasTable('company_employee')) {
            Schema::table('company_employee', function (Blueprint $table) {
                $table->dropIndex('company_employee_company_approval_idx');
                $cols = array_filter([
                    'approval_status',
                    'approved_by',
                    'approved_by_type',
                    'approved_at',
                    'rejected_at',
                    'rejection_reason',
                    'suspended_at',
                ], fn (string $col) => Schema::hasColumn('company_employee', $col));

                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('subscription_plans') && Schema::hasColumn('subscription_plans', 'max_approved_candidates')) {
            Schema::table('subscription_plans', function (Blueprint $table) {
                $table->dropColumn('max_approved_candidates');
            });
        }

        if (Schema::hasTable('companies') && Schema::hasColumn('companies', 'require_candidate_approval')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('require_candidate_approval');
            });
        }
    }
};
