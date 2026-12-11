<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('service_categories')->cascadeOnDelete();
            $table->string('name_en');
            $table->string('name_hi');
            $table->text('description_en')->nullable();
            $table->text('description_hi')->nullable();
            $table->string('slug')->unique();
            $table->string('icon', 80)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('seeker_service_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('primary_category_id')->nullable()->constrained('service_categories')->nullOnDelete();
            $table->string('rate_type', 20)->default('daily');
            $table->decimal('rate_amount', 10, 2)->default(0);
            $table->string('currency', 10)->default('INR');
            $table->string('work_start_time', 10)->default('09:00');
            $table->string('work_end_time', 10)->default('19:00');
            $table->boolean('is_available_now')->default(true);
            $table->string('profile_visibility', 20)->default('public');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('locality_text')->nullable();
            $table->unsignedInteger('service_radius_km')->default(10);
            $table->string('qr_code_token', 64)->unique();
            $table->string('preferred_locale', 5)->default('en');
            $table->string('skills_text')->nullable();
            $table->text('bio_en')->nullable();
            $table->text('bio_hi')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'employee_id']);
            $table->index(['company_id', 'is_available_now']);
        });

        Schema::create('service_contact_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('sender_type', 120);
            $table->unsignedBigInteger('sender_id');
            $table->foreignId('target_employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('seeker_service_profile_id')->constrained('seeker_service_profiles')->cascadeOnDelete();
            $table->string('request_kind', 30)->default('connect');
            $table->string('reason', 40)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'sender_type', 'sender_id'], 'scr_sender_idx');
            $table->index(['target_employee_id', 'status'], 'scr_target_idx');
        });

        Schema::create('hyperlocal_job_picks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('job_posting_id')->constrained('job_postings')->cascadeOnDelete();
            $table->foreignId('seeker_employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('status', 30)->default('picked');
            $table->timestamp('picked_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'job_posting_id', 'seeker_employee_id'], 'hjp_company_job_seeker_uq');
        });

        Schema::create('job_tracking_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('hyperlocal_job_pick_id')->constrained('hyperlocal_job_picks')->cascadeOnDelete();
            $table->foreignId('seeker_employee_id')->constrained('employees')->cascadeOnDelete();
            $table->decimal('last_latitude', 10, 7)->nullable();
            $table->decimal('last_longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });

        Schema::create('location_pings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_tracking_session_id')->constrained('job_tracking_sessions')->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamp('recorded_at');
            $table->timestamps();
        });

        Schema::create('work_reels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('author_type', 120);
            $table->unsignedBigInteger('author_id');
            $table->foreignId('service_category_id')->nullable()->constrained('service_categories')->nullOnDelete();
            $table->string('video_path')->nullable();
            $table->string('video_url')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->string('caption_en', 500);
            $table->string('caption_hi', 500)->nullable();
            $table->unsignedInteger('likes_count')->default(0);
            $table->unsignedInteger('views_count')->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['company_id', 'status']);
        });

        Schema::create('contact_invites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('inviter_type', 120);
            $table->unsignedBigInteger('inviter_id');
            $table->string('contact_name', 120);
            $table->string('contact_phone', 30);
            $table->string('channel', 20)->default('whatsapp');
            $table->string('invite_token', 64)->unique();
            $table->string('status', 20)->default('sent');
            $table->timestamps();

            $table->index(['company_id', 'inviter_type', 'inviter_id'], 'ci_inviter_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_invites');
        Schema::dropIfExists('work_reels');
        Schema::dropIfExists('location_pings');
        Schema::dropIfExists('job_tracking_sessions');
        Schema::dropIfExists('hyperlocal_job_picks');
        Schema::dropIfExists('service_contact_requests');
        Schema::dropIfExists('seeker_service_profiles');
        Schema::dropIfExists('service_categories');
    }
};
