<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('company_employee') && ! Schema::hasColumn('company_employee', 'membership_role')) {
            Schema::table('company_employee', function (Blueprint $table) {
                $table->string('membership_role', 40)->default('candidate')->after('employee_profile_id');
            });
        }

        if (Schema::hasTable('employee_profiles')) {
            Schema::table('employee_profiles', function (Blueprint $table) {
                if (! Schema::hasColumn('employee_profiles', 'selected_discovery_company_ids')) {
                    $table->json('selected_discovery_company_ids')->nullable()->after('privacy_mode');
                }
                if (! Schema::hasColumn('employee_profiles', 'resume_uploaded_at')) {
                    $table->timestamp('resume_uploaded_at')->nullable()->after('resume_file_path');
                }
                if (! Schema::hasColumn('employee_profiles', 'notify_on_resume_access')) {
                    $table->boolean('notify_on_resume_access')->default(true)->after('allow_source_company_visibility');
                }
                if (! Schema::hasColumn('employee_profiles', 'notify_on_access_requests')) {
                    $table->boolean('notify_on_access_requests')->default(true)->after('notify_on_resume_access');
                }
            });

            DB::table('employee_profiles')
                ->whereNotNull('resume_file_path')
                ->whereNull('resume_uploaded_at')
                ->update(['resume_uploaded_at' => now()]);
        }

        if (Schema::hasTable('social_accounts')) {
            Schema::table('social_accounts', function (Blueprint $table) {
                if (! Schema::hasColumn('social_accounts', 'provider_email')) {
                    $table->string('provider_email', 255)->nullable()->after('provider_id');
                }
                if (DB::getDriverName() === 'pgsql') {
                    $table->text('provider_token')->nullable()->change();
                    $table->text('provider_refresh_token')->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('resumes')) {
            Schema::table('resumes', function (Blueprint $table) {
                if (! Schema::hasColumn('resumes', 'original_filename')) {
                    $table->string('original_filename', 255)->nullable()->after('title');
                }
                if (! Schema::hasColumn('resumes', 'file_type')) {
                    $table->string('file_type', 30)->nullable()->after('original_filename');
                }
                if (! Schema::hasColumn('resumes', 'file_size')) {
                    $table->unsignedBigInteger('file_size')->nullable()->after('file_type');
                }
                if (! Schema::hasColumn('resumes', 'original_path')) {
                    $table->string('original_path', 500)->nullable()->after('docx_path');
                }
                if (! Schema::hasColumn('resumes', 'optimized_path')) {
                    $table->string('optimized_path', 500)->nullable()->after('original_path');
                }
                if (! Schema::hasColumn('resumes', 'preview_pdf_path')) {
                    $table->string('preview_pdf_path', 500)->nullable()->after('optimized_path');
                }
                if (! Schema::hasColumn('resumes', 'file_checksum')) {
                    $table->string('file_checksum', 64)->nullable()->after('preview_pdf_path');
                    $table->index('file_checksum', 'resumes_file_checksum_idx');
                }
                if (! Schema::hasColumn('resumes', 'raw_text')) {
                    $table->longText('raw_text')->nullable()->after('file_checksum');
                }
                if (! Schema::hasColumn('resumes', 'parsed_name')) {
                    $table->string('parsed_name', 255)->nullable()->after('raw_text');
                }
                if (! Schema::hasColumn('resumes', 'parsed_email')) {
                    $table->string('parsed_email', 255)->nullable()->after('parsed_name');
                }
                if (! Schema::hasColumn('resumes', 'parsed_phone')) {
                    $table->string('parsed_phone', 60)->nullable()->after('parsed_email');
                }
                if (! Schema::hasColumn('resumes', 'parsed_skills')) {
                    $table->json('parsed_skills')->nullable()->after('parsed_phone');
                }
                if (! Schema::hasColumn('resumes', 'parsed_experience')) {
                    $table->json('parsed_experience')->nullable()->after('parsed_skills');
                }
                if (! Schema::hasColumn('resumes', 'parsed_education')) {
                    $table->json('parsed_education')->nullable()->after('parsed_experience');
                }
                if (! Schema::hasColumn('resumes', 'parsed_sections')) {
                    $table->json('parsed_sections')->nullable()->after('parsed_education');
                }
                if (! Schema::hasColumn('resumes', 'parser_metadata')) {
                    $table->json('parser_metadata')->nullable()->after('parsed_sections');
                }
                if (! Schema::hasColumn('resumes', 'parsing_status')) {
                    $table->string('parsing_status', 24)->default('PENDING')->after('parser_metadata');
                    $table->index('parsing_status', 'resumes_parsing_status_idx');
                }
                if (! Schema::hasColumn('resumes', 'parsing_attempts')) {
                    $table->unsignedSmallInteger('parsing_attempts')->default(0)->after('parsing_status');
                }
                if (! Schema::hasColumn('resumes', 'last_parsed_at')) {
                    $table->timestamp('last_parsed_at')->nullable()->after('parsing_attempts');
                }
                if (! Schema::hasColumn('resumes', 'parsing_error')) {
                    $table->text('parsing_error')->nullable()->after('last_parsed_at');
                }
                if (! Schema::hasColumn('resumes', 'next_retry_at')) {
                    $table->timestamp('next_retry_at')->nullable()->after('parsing_error');
                    $table->index('next_retry_at', 'resumes_next_retry_idx');
                }
                if (! Schema::hasColumn('resumes', 'is_uploaded_resume')) {
                    $table->boolean('is_uploaded_resume')->default(false)->after('is_default');
                    $table->index('is_uploaded_resume', 'resumes_is_uploaded_idx');
                }
            });

            if (DB::getDriverName() === 'pgsql') {
                DB::statement("CREATE INDEX IF NOT EXISTS resumes_raw_text_gin_idx ON resumes USING gin (to_tsvector('english', coalesce(raw_text, '')))");
            }
        }

        if (Schema::hasTable('companies')) {
            Schema::table('companies', function (Blueprint $table) {
                if (! Schema::hasColumn('companies', 'enable_google_login')) {
                    $table->boolean('enable_google_login')->default(true)->after('allow_custom_domain');
                }
                if (! Schema::hasColumn('companies', 'enable_linkedin_login')) {
                    $table->boolean('enable_linkedin_login')->default(true)->after('enable_google_login');
                }
                if (! Schema::hasColumn('companies', 'enable_email_password_login')) {
                    $table->boolean('enable_email_password_login')->default(true)->after('enable_linkedin_login');
                }
                if (! Schema::hasColumn('companies', 'enable_candidate_discovery')) {
                    $table->boolean('enable_candidate_discovery')->default(true)->after('enable_email_password_login');
                }
                if (! Schema::hasColumn('companies', 'allow_resume_access_requests')) {
                    $table->boolean('allow_resume_access_requests')->default(true)->after('enable_candidate_discovery');
                }
                if (! Schema::hasColumn('companies', 'resume_access_duration_days')) {
                    $table->unsignedInteger('resume_access_duration_days')->default(30)->after('allow_resume_access_requests');
                }
            });
        }

        if (Schema::hasTable('employee_educations')) {
            Schema::table('employee_educations', function (Blueprint $table) {
                if (! Schema::hasColumn('employee_educations', 'original_course_name')) {
                    $table->string('original_course_name', 255)->nullable()->after('course_name');
                }
                if (! Schema::hasColumn('employee_educations', 'normalization_status')) {
                    $table->string('normalization_status', 30)->nullable()->after('original_course_name');
                }
            });
        }

        if (Schema::hasTable('employee_skills')) {
            Schema::table('employee_skills', function (Blueprint $table) {
                if (! Schema::hasColumn('employee_skills', 'original_skill_name')) {
                    $table->string('original_skill_name', 255)->nullable()->after('skill_name');
                }
                if (! Schema::hasColumn('employee_skills', 'normalization_status')) {
                    $table->string('normalization_status', 30)->nullable()->after('original_skill_name');
                }
            });
        }

        if (! Schema::hasTable('platform_settings')) {
            Schema::create('platform_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 120)->unique();
                $table->text('value')->nullable();
                $table->string('type', 30)->default('string');
                $table->string('group', 60)->default('general');
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('merge_education')) {
            Schema::create('merge_education', function (Blueprint $table) {
                $table->id();
                $table->string('source_value', 255);
                $table->string('normalized_source_value', 255)->unique();
                $table->string('canonical_value', 255)->nullable();
                $table->foreignId('canonical_education_id')->nullable()->constrained('educations')->nullOnDelete();
                $table->unsignedBigInteger('merged_by')->nullable();
                $table->text('merge_reason')->nullable();
                $table->string('status', 30)->default('pending');
                $table->unsignedInteger('candidate_count')->default(0);
                $table->string('suggested_canonical_value', 255)->nullable();
                $table->decimal('suggested_similarity', 5, 2)->nullable();
                $table->boolean('is_auto_apply')->default(true);
                $table->timestamps();

                $table->index(['status', 'is_auto_apply'], 'merge_edu_status_auto_idx');
                $table->index('canonical_value', 'merge_edu_canonical_idx');
            });
        }

        if (! Schema::hasTable('merge_education_histories')) {
            Schema::create('merge_education_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('merge_education_id')->nullable()->constrained('merge_education')->nullOnDelete();
                $table->string('original_value', 255);
                $table->string('canonical_value', 255);
                $table->string('previous_canonical_value', 255)->nullable();
                $table->string('previous_status', 30)->nullable();
                $table->unsignedBigInteger('admin_id')->nullable();
                $table->text('reason')->nullable();
                $table->unsignedInteger('affected_records_count')->default(0);
                $table->json('affected_snapshots')->nullable();
                $table->boolean('is_undone')->default(false);
                $table->timestamp('undone_at')->nullable();
                $table->unsignedBigInteger('undone_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('merge_skills')) {
            Schema::create('merge_skills', function (Blueprint $table) {
                $table->id();
                $table->string('source_value', 255);
                $table->string('normalized_source_value', 255)->unique();
                $table->string('canonical_value', 255)->nullable();
                $table->foreignId('canonical_skill_id')->nullable()->constrained('skills')->nullOnDelete();
                $table->unsignedBigInteger('merged_by')->nullable();
                $table->text('merge_reason')->nullable();
                $table->string('status', 30)->default('pending');
                $table->unsignedInteger('candidate_count')->default(0);
                $table->string('suggested_canonical_value', 255)->nullable();
                $table->decimal('suggested_similarity', 5, 2)->nullable();
                $table->boolean('is_auto_apply')->default(true);
                $table->timestamps();

                $table->index(['status', 'is_auto_apply'], 'merge_skills_status_auto_idx');
                $table->index('canonical_value', 'merge_skills_canonical_idx');
            });
        }

        if (! Schema::hasTable('merge_skills_histories')) {
            Schema::create('merge_skills_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('merge_skill_id')->nullable()->constrained('merge_skills')->nullOnDelete();
                $table->string('original_value', 255);
                $table->string('canonical_value', 255);
                $table->string('previous_canonical_value', 255)->nullable();
                $table->string('previous_status', 30)->nullable();
                $table->unsignedBigInteger('admin_id')->nullable();
                $table->text('reason')->nullable();
                $table->unsignedInteger('affected_records_count')->default(0);
                $table->json('affected_snapshots')->nullable();
                $table->boolean('is_undone')->default(false);
                $table->timestamp('undone_at')->nullable();
                $table->unsignedBigInteger('undone_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('resume_access_requests')) {
            Schema::create('resume_access_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('candidate_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('resume_id')->nullable()->constrained('resumes')->nullOnDelete();
                $table->foreignId('employee_profile_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
                $table->foreignId('requesting_tenant_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('source_tenant_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->unsignedBigInteger('requested_by_user_id');
                $table->string('requested_by_type', 60)->default('Employer');
                $table->foreignId('job_id')->nullable()->constrained('job_postings')->nullOnDelete();
                $table->string('request_reason', 255)->nullable();
                $table->text('recruiter_message')->nullable();
                $table->json('requested_permissions')->nullable();
                $table->string('status', 30)->default('PENDING');
                $table->timestamp('responded_at')->nullable();
                $table->timestamps();

                $table->index(['candidate_id', 'status'], 'rar_cand_status_idx');
                $table->index(['requesting_tenant_id', 'candidate_id', 'resume_id', 'status'], 'rar_req_cand_res_status_idx');
            });
        }

        if (! Schema::hasTable('resume_access_permissions')) {
            Schema::create('resume_access_permissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('access_request_id')->nullable()->constrained('resume_access_requests')->nullOnDelete();
                $table->foreignId('candidate_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('resume_id')->nullable()->constrained('resumes')->nullOnDelete();
                $table->foreignId('employee_profile_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
                $table->foreignId('requesting_tenant_id')->constrained('companies')->cascadeOnDelete();
                $table->unsignedBigInteger('requested_by_user_id');
                $table->string('requested_by_type', 60)->default('Employer');
                $table->string('status', 30)->default('PENDING');
                $table->boolean('access_profile')->default(false);
                $table->boolean('access_contact_details')->default(false);
                $table->boolean('access_email')->default(false);
                $table->boolean('access_mobile')->default(false);
                $table->boolean('access_preview_permission')->default(false);
                $table->boolean('access_download_permission')->default(false);
                $table->timestamp('requested_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamp('expiring_notified_at')->nullable();
                $table->timestamp('expired_notified_at')->nullable();
                $table->timestamps();

                $table->index(['requesting_tenant_id', 'candidate_id', 'status'], 'rap_tenant_cand_status_idx');
                $table->index(['status', 'expires_at'], 'rap_status_expiry_idx');
            });
        }

        if (! Schema::hasTable('candidate_privacy_consents')) {
            Schema::create('candidate_privacy_consents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('candidate_id')->constrained('employees')->cascadeOnDelete();
                $table->string('consent_type', 60);
                $table->string('consent_value', 60);
                $table->text('consent_text');
                $table->string('consent_version', 30)->default('1.0');
                $table->json('selected_company_ids')->nullable();
                $table->foreignId('source_tenant_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('granted_at')->nullable();
                $table->timestamp('withdrawn_at')->nullable();
                $table->timestamps();

                $table->index(['candidate_id', 'consent_type', 'created_at'], 'cpc_cand_type_created_idx');
            });
        }

        if (! Schema::hasTable('resume_access_logs')) {
            Schema::create('resume_access_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('candidate_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('resume_id')->nullable()->constrained('resumes')->nullOnDelete();
                $table->foreignId('tenant_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('actor_type', 60)->nullable();
                $table->foreignId('permission_id')->nullable()->constrained('resume_access_permissions')->nullOnDelete();
                $table->string('action', 60);
                $table->timestamp('accessed_at')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['candidate_id', 'accessed_at'], 'ral_cand_accessed_idx');
                $table->index(['tenant_id', 'action'], 'ral_tenant_action_idx');
            });
        }

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('resume_access_logs');
        Schema::dropIfExists('candidate_privacy_consents');
        Schema::dropIfExists('resume_access_permissions');
        Schema::dropIfExists('resume_access_requests');
        Schema::dropIfExists('merge_skills_histories');
        Schema::dropIfExists('merge_skills');
        Schema::dropIfExists('merge_education_histories');
        Schema::dropIfExists('merge_education');
        Schema::dropIfExists('platform_settings');

        if (Schema::hasTable('resumes') && DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS resumes_raw_text_gin_idx');
        }
    }
};
