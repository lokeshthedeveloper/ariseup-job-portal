<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('slug', 200);
            $table->longText('content')->nullable();
            $table->string('featured_image')->nullable();
            $table->string('meta_title', 200)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->boolean('is_published')->default(true);
            $table->boolean('show_in_header')->default(false);
            $table->boolean('show_in_footer')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'slug'], 'tenant_pages_company_slug_unique');
        });

        Schema::create('tenant_blogs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->unsignedBigInteger('author_id')->nullable();
            $table->string('author_name', 150)->nullable();
            $table->string('title', 220);
            $table->string('slug', 220);
            $table->string('category', 100)->nullable();
            $table->json('tags')->nullable();
            $table->text('excerpt')->nullable();
            $table->longText('content')->nullable();
            $table->string('featured_image')->nullable();
            $table->string('meta_title', 200)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->string('status', 30)->default('published'); // draft | published
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'slug'], 'tenant_blogs_company_slug_unique');
        });

        Schema::create('tenant_pricing_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('audience', 30)->default('employer'); // employer | employee | referral
            $table->string('name', 150);
            $table->string('badge_text', 60)->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('currency', 3)->default('INR');
            $table->string('billing_cycle', 30)->default('monthly'); // monthly | yearly | one_time
            $table->json('features')->nullable();
            $table->boolean('is_popular')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('resume_writing_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('title', 180);
            $table->string('slug', 200);
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('currency', 3)->default('INR');
            $table->unsignedInteger('delivery_days')->default(3);
            $table->json('deliverables')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'slug'], 'resume_writing_services_company_slug_unique');
        });

        Schema::create('resume_service_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('resume_writing_services')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('employee_profile_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->string('uploaded_resume_path')->nullable();
            $table->string('delivered_resume_path')->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('status', 30)->default('pending'); // pending | in_progress | completed | cancelled
            $table->timestamps();
        });

        Schema::create('contact_inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('email', 190);
            $table->string('phone', 30)->nullable();
            $table->string('subject', 200)->nullable();
            $table->text('message');
            $table->string('status', 30)->default('new'); // new | replied | archived
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_inquiries');
        Schema::dropIfExists('resume_service_orders');
        Schema::dropIfExists('resume_writing_services');
        Schema::dropIfExists('tenant_pricing_items');
        Schema::dropIfExists('tenant_blogs');
        Schema::dropIfExists('tenant_pages');
    }
};
