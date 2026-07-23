<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('employee_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->unique()->constrained('employees')->onDelete('cascade');
            
            // Personal Details
            $table->string('headline')->nullable();
            $table->text('summary')->nullable();
            $table->enum('gender', ['M', 'F', 'O'])->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('marital_status', 30)->nullable();
            $table->foreignId('category_id')->nullable()->constrained('categories')->onDelete('set null');
            
            // Contact & Location
            $table->text('contact_address')->nullable();
            $table->string('pincode', 10)->nullable();
            $table->foreignId('city_id')->nullable()->constrained('cities')->onDelete('set null');
            $table->string('mail_city', 100)->nullable();
            $table->foreignId('country_id')->nullable()->constrained('countries')->onDelete('set null');
            
            // Work & Experience metrics (Indexed for fast filter queries)
            $table->unsignedTinyInteger('total_experience_years')->default(0);
            $table->unsignedSmallInteger('total_experience_months')->default(0)->comment('Total experience converted into months for precise range filter');
            $table->decimal('current_ctc', 12, 2)->nullable();
            $table->decimal('expected_ctc', 12, 2)->nullable();
            $table->string('currency', 3)->default('INR');
            $table->foreignId('notice_period_id')->nullable()->constrained('notice_periods')->onDelete('set null');
            
            // Industry & Role Mappings
            $table->foreignId('industry_id')->nullable()->constrained('industries')->onDelete('set null');
            $table->foreignId('department_id')->nullable()->constrained('departments')->onDelete('set null');
            $table->foreignId('department_role_id')->nullable()->constrained('department_roles')->onDelete('set null');
            $table->foreignId('job_role_id')->nullable()->constrained('job_roles')->onDelete('set null');
            
            // Work status & Flags
            $table->string('work_status', 50)->nullable()->comment('e.g. Actively searching jobs, Serving notice');
            $table->boolean('is_mobile_verified')->default(false);
            $table->boolean('is_email_verified')->default(false);
            $table->boolean('is_premium')->default(false);
            $table->boolean('is_active')->default(true);
            
            // Profile Media Assets
            $table->string('resume_file_name')->nullable();
            $table->string('resume_file_format', 10)->nullable();
            $table->text('photo_url')->nullable();
            
            // Denormalized aggregated skill column for high-speed keyword search
            $table->text('search_skills')->nullable()->comment('Comma separated aggregated skill names for ultra-fast candidate lookup');
            $table->timestamp('last_active_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes();

            // Indexes for fast recruiter searches
            $table->index('total_experience_months');
            $table->index('current_ctc');
            $table->index('expected_ctc');
            $table->index('notice_period_id');
            $table->index('industry_id');
            $table->index('department_id');
            $table->index('department_role_id');
            $table->index('job_role_id');
            $table->index('city_id');
            $table->index('country_id');
            $table->index('is_active');
            $table->index('last_active_at');
            $table->index(['is_active', 'total_experience_months']);
            $table->index(['is_active', 'current_ctc']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_profiles');
    }
};
