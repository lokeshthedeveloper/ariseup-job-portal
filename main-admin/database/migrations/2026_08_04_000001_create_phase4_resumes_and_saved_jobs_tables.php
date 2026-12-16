<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CHILD_TABLES = [
        'employee_skills',
        'employee_educations',
        'employee_employments',
        'employee_projects',
        'employee_languages',
        'employee_online_profiles',
        'employee_location_preferences',
    ];

    public function up(): void
    {
        foreach (self::CHILD_TABLES as $tableName) {
            if (! Schema::hasColumn($tableName, 'employee_profile_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreignId('employee_profile_id')
                        ->nullable()
                        ->after('employee_id')
                        ->constrained('employee_profiles')
                        ->nullOnDelete();
                    $table->index('employee_profile_id');
                });
            }
        }

        Schema::create('resume_templates', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name', 120);
            $table->string('category', 60)->default('corporate');
            $table->string('description', 500)->nullable();
            $table->json('default_layout_config')->nullable();
            $table->json('preview_colors')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('resumes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('employee_profile_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->string('title', 200);
            $table->string('template_slug', 60)->default('professional');
            $table->json('layout_config')->nullable();
            $table->json('sections_data')->nullable();
            $table->text('cover_letter_text')->nullable();
            $table->unsignedTinyInteger('ats_score')->default(0);
            $table->unsignedTinyInteger('completeness_score')->default(0);
            $table->json('ai_suggestions')->nullable();
            $table->string('pdf_path')->nullable();
            $table->string('docx_path')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('downloads_count')->default(0);
            $table->boolean('is_default')->default(false);
            $table->unsignedSmallInteger('version_number')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'employee_id']);
            $table->index(['employee_id', 'employee_profile_id']);
        });

        Schema::create('resume_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resume_id')->constrained('resumes')->cascadeOnDelete();
            $table->unsignedSmallInteger('version_number');
            $table->string('title', 200);
            $table->string('template_slug', 60);
            $table->json('layout_config')->nullable();
            $table->json('sections_data')->nullable();
            $table->unsignedTinyInteger('ats_score')->default(0);
            $table->timestamp('created_at')->nullable();

            $table->index(['resume_id', 'version_number']);
        });

        Schema::create('saved_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('employee_profile_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->foreignId('job_posting_id')->constrained('job_postings')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'employee_id', 'employee_profile_id'], 'saved_jobs_tenant_emp_prof_idx');
            $table->index(['job_posting_id']);
        });

        Schema::create('job_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('employee_profile_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->string('keywords', 200);
            $table->string('location', 150)->nullable();
            $table->string('employment_type', 40)->nullable();
            $table->decimal('salary_min', 12, 2)->nullable();
            $table->string('frequency', 20)->default('weekly');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'employee_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_alerts');
        Schema::dropIfExists('saved_jobs');
        Schema::dropIfExists('resume_versions');
        Schema::dropIfExists('resumes');
        Schema::dropIfExists('resume_templates');

        foreach (self::CHILD_TABLES as $tableName) {
            if (Schema::hasColumn($tableName, 'employee_profile_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('employee_profile_id');
                });
            }
        }
    }
};
