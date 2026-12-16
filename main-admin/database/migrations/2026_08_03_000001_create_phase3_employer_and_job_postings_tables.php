<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employers', function (Blueprint $table) {
            if (! Schema::hasColumn('employers', 'company_name')) {
                $table->string('company_name')->nullable()->after('fullname');
            }
            if (! Schema::hasColumn('employers', 'website')) {
                $table->string('website')->nullable()->after('address');
            }
            if (! Schema::hasColumn('employers', 'description')) {
                $table->text('description')->nullable()->after('website');
            }
            if (! Schema::hasColumn('employers', 'role_label')) {
                $table->string('role_label', 50)->default('owner')->after('parent_employer_id');
            }
            if (! Schema::hasColumn('employers', 'permissions')) {
                $table->json('permissions')->nullable()->after('role_label');
            }
        });

        Schema::create('job_postings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employer_id')->nullable()->constrained('employers')->nullOnDelete();
            $table->string('created_by_type', 40)->default('Employer');
            $table->unsignedBigInteger('created_by_id')->nullable();

            $table->string('display_company_name', 255);
            $table->string('title', 255);
            $table->string('title_hi', 255)->nullable();
            $table->string('slug', 280);
            $table->foreignId('job_title_id')->nullable()->constrained('job_titles')->nullOnDelete();

            $table->string('posting_tier', 20)->default('free');
            $table->string('employment_type', 30)->default('full_time');
            $table->string('work_mode', 20)->default('office');
            $table->string('visibility', 25)->default('tenant_only');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_urgent')->default(false);
            $table->timestamp('boost_until')->nullable();

            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->string('location_text', 255)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->unsignedTinyInteger('exp_min_years')->default(0);
            $table->unsignedTinyInteger('exp_max_years')->nullable();

            $table->string('salary_type', 20)->default('annual');
            $table->decimal('salary_min', 12, 2)->nullable();
            $table->decimal('salary_max', 12, 2)->nullable();
            $table->string('currency', 3)->default('INR');
            $table->boolean('hide_salary')->default(false);
            $table->json('benefits')->nullable();

            $table->foreignId('qualification_id')->nullable()->constrained('educations')->nullOnDelete();
            $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
            $table->foreignId('specialization_id')->nullable()->constrained('specializations')->nullOnDelete();
            $table->string('gender_preference', 20)->default('any');

            $table->foreignId('job_role_id')->nullable()->constrained('job_roles')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('department_role_id')->nullable()->constrained('department_roles')->nullOnDelete();
            $table->foreignId('industry_id')->nullable()->constrained('industries')->nullOnDelete();
            $table->unsignedBigInteger('service_category_id')->nullable();

            $table->text('description');
            $table->text('description_hi')->nullable();
            $table->text('responsibilities')->nullable();
            $table->text('eligibility')->nullable();
            $table->json('tags')->nullable();
            $table->unsignedSmallInteger('vacancies')->default(1);

            $table->boolean('allow_direct_call')->default(false);
            $table->string('recruiter_name', 120)->nullable();
            $table->string('recruiter_phone', 20)->nullable();
            $table->string('call_timing', 120)->nullable();

            $table->string('status', 20)->default('active');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('applications_count')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'slug'], 'job_postings_company_slug_unique');
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'employer_id']);
            $table->index(['visibility', 'status']);
            $table->index('service_category_id');
        });

        Schema::create('job_posting_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_posting_id')->constrained('job_postings')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->boolean('is_mandatory')->default(true);
            $table->timestamps();

            $table->unique(['job_posting_id', 'skill_id']);
        });

        Schema::create('job_posting_languages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_posting_id')->constrained('job_postings')->cascadeOnDelete();
            $table->foreignId('language_id')->constrained('languages')->cascadeOnDelete();
            $table->string('proficiency', 30)->default('conversational');
            $table->timestamps();

            $table->unique(['job_posting_id', 'language_id']);
        });

        Schema::create('job_screening_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_posting_id')->constrained('job_postings')->cascadeOnDelete();
            $table->string('question_key', 80);
            $table->string('question_text', 500);
            $table->string('answer_type', 20)->default('text');
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_enabled')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['job_posting_id', 'is_enabled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_screening_questions');
        Schema::dropIfExists('job_posting_languages');
        Schema::dropIfExists('job_posting_skills');
        Schema::dropIfExists('job_postings');

        Schema::table('employers', function (Blueprint $table) {
            foreach (['company_name', 'website', 'description', 'role_label', 'permissions'] as $col) {
                if (Schema::hasColumn('employers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
