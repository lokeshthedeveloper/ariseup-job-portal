<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hiring_pipelines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employer_id')->nullable()->constrained('employers')->nullOnDelete();
            $table->string('name', 150);
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['company_id', 'employer_id']);
        });

        Schema::create('hiring_pipeline_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hiring_pipeline_id')->constrained('hiring_pipelines')->cascadeOnDelete();
            $table->string('slug', 60);
            $table->string('name', 100);
            $table->string('color', 30)->default('#4f46e5');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_terminal')->default(false);
            $table->timestamps();

            $table->unique(['hiring_pipeline_id', 'slug'], 'pipeline_stage_slug_unique');
        });

        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('job_posting_id')->constrained('job_postings')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('employee_profile_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->foreignId('resume_id')->nullable()->constrained('resumes')->nullOnDelete();
            $table->unsignedBigInteger('referral_id')->nullable();
            $table->foreignId('current_stage_id')->nullable()->constrained('hiring_pipeline_stages')->nullOnDelete();
            $table->string('status', 60)->default('applied');
            $table->json('screening_answers')->nullable();
            $table->text('cover_note')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->json('tags')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'job_posting_id', 'employee_profile_id'], 'job_apps_unique_per_profile');
            $table->index(['company_id', 'status']);
            $table->index(['employee_id', 'employee_profile_id']);
            $table->index('referral_id');
        });

        Schema::create('application_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained('job_applications')->cascadeOnDelete();
            $table->string('author_type', 40);
            $table->unsignedBigInteger('author_id');
            $table->string('author_name', 150);
            $table->text('note');
            $table->timestamps();
        });

        Schema::create('application_stage_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained('job_applications')->cascadeOnDelete();
            $table->foreignId('from_stage_id')->nullable()->constrained('hiring_pipeline_stages')->nullOnDelete();
            $table->foreignId('to_stage_id')->nullable()->constrained('hiring_pipeline_stages')->nullOnDelete();
            $table->string('from_status', 60)->nullable();
            $table->string('to_status', 60);
            $table->string('changed_by_type', 40);
            $table->unsignedBigInteger('changed_by_id');
            $table->string('remarks', 500)->nullable();
            $table->timestamp('changed_at');
            $table->timestamps();
        });

        Schema::create('interviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('job_application_id')->constrained('job_applications')->cascadeOnDelete();
            $table->foreignId('employer_id')->nullable()->constrained('employers')->nullOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('interview_type', 30)->default('video');
            $table->timestamp('scheduled_at');
            $table->unsignedSmallInteger('duration_minutes')->default(45);
            $table->string('meeting_url', 500)->nullable();
            $table->string('location_address', 500)->nullable();
            $table->string('status', 30)->default('scheduled');
            $table->string('calendar_ics_uid', 120);
            $table->text('feedback_notes')->nullable();
            $table->unsignedTinyInteger('feedback_rating')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'employee_id']);
            $table->index(['company_id', 'job_application_id']);
        });

        Schema::create('offer_letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('job_application_id')->constrained('job_applications')->cascadeOnDelete();
            $table->decimal('offered_ctc', 14, 2)->nullable();
            $table->string('currency', 5)->default('INR');
            $table->date('joining_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->text('letter_content');
            $table->string('pdf_path')->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'job_application_id']);
        });

        Schema::create('chat_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employer_id')->nullable()->constrained('employers')->nullOnDelete();
            $table->unsignedBigInteger('company_user_id')->nullable();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('employee_profile_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->foreignId('job_posting_id')->nullable()->constrained('job_postings')->nullOnDelete();
            $table->string('subject', 255)->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'employer_id', 'employee_id'], 'chat_conv_tenant_emp_idx');
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_conversation_id')->constrained('chat_conversations')->cascadeOnDelete();
            $table->string('sender_type', 40);
            $table->unsignedBigInteger('sender_id');
            $table->string('sender_name', 150);
            $table->text('body');
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['chat_conversation_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_conversations');
        Schema::dropIfExists('offer_letters');
        Schema::dropIfExists('interviews');
        Schema::dropIfExists('application_stage_histories');
        Schema::dropIfExists('application_notes');
        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('hiring_pipeline_stages');
        Schema::dropIfExists('hiring_pipelines');
    }
};
