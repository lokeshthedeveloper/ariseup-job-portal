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
        Schema::create('companies', function (Blueprint $table) {
            $table->id();

            // Theme relationship (foreign key added in a later migration)
            $table->unsignedBigInteger('theme_id')->nullable();

            // Auth / Contact fields
            $table->string('contact_name')->nullable();
            $table->string('email')->nullable()->unique();
            $table->string('password')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();

            // Profile fields
            $table->string('name')->nullable();
            $table->string('slug')->nullable()->unique();
            $table->enum('company_type', ['company', 'consultancy'])->default('company');
            $table->string('phone')->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->boolean('email_verified')->default(false);

            $table->string('logo')->nullable();
            $table->text('description')->nullable();
            $table->string('industry')->nullable();
            $table->string('company_size')->nullable();

            // Location fields
            $table->unsignedBigInteger('country')->nullable();
            $table->unsignedBigInteger('state')->nullable();
            $table->unsignedBigInteger('district')->nullable();
            $table->unsignedBigInteger('city')->nullable();
            $table->string('address')->nullable();
            $table->string('company_email')->nullable();
            $table->string('location')->nullable();

            // Web presence
            $table->string('website')->nullable();
            $table->string('subdomain')->nullable()->unique();
            $table->json('social_media_links')->nullable();

            // Company details
            $table->json('job_categories')->nullable();
            $table->text('about_us')->nullable();
            $table->text('open_positions_note')->nullable();
            $table->json('contact_info')->nullable();
            $table->text('employee_benefits')->nullable();
            $table->text('work_culture')->nullable();
            $table->text('notable_clients_projects')->nullable();
            $table->text('employee_reviews')->nullable();
            $table->text('diversity_inclusion')->nullable();
            $table->string('company_video')->nullable();
            $table->text('application_process')->nullable();
            $table->text('legal_information')->nullable();
            
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Use CASCADE to handle FK constraints from dependent tables (e.g. company_themes)
        // This is necessary for PostgreSQL which enforces referential integrity strictly.
        \Illuminate\Support\Facades\DB::statement('DROP TABLE IF EXISTS companies CASCADE');
    }
};
