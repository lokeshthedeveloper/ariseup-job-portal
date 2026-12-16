<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shared_pool_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requesting_company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('requesting_employer_id')->nullable()->constrained('employers')->nullOnDelete();
            $table->foreignId('source_company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('company_employee_id')->constrained('company_employee')->cascadeOnDelete();
            $table->foreignId('employee_profile_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->foreignId('job_posting_id')->nullable()->constrained('job_postings')->nullOnDelete();
            $table->text('message')->nullable();
            $table->string('status', 30)->default('pending');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->unique(['requesting_company_id', 'company_employee_id'], 'shared_pool_req_comp_member_unique');
            $table->index(['employee_id', 'status']);
        });

        Schema::table('job_applications', function (Blueprint $table) {
            if (! Schema::hasColumn('job_applications', 'source_company_id')) {
                $table->foreignId('source_company_id')->nullable()->after('company_id')->constrained('companies')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            if (Schema::hasColumn('job_applications', 'source_company_id')) {
                $table->dropConstrainedForeignId('source_company_id');
            }
        });

        Schema::dropIfExists('shared_pool_requests');
    }
};
