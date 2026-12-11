<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_partners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('parent_partner_id')->nullable()->constrained('referral_partners')->nullOnDelete();
            $table->string('fullname');
            $table->string('company_name')->nullable();
            $table->string('email');
            $table->string('mobile_number', 20);
            $table->string('password');
            $table->string('referral_code', 40);
            $table->foreignId('industry_id')->nullable()->constrained('industries')->nullOnDelete();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->text('address')->nullable();
            $table->string('kyc_status', 20)->default('pending');
            $table->json('kyc_documents')->nullable();
            $table->string('approval_status', 20)->default('pending');
            $table->boolean('is_active')->default(true);
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'email'], 'referral_partners_company_email_unique');
            $table->unique(['company_id', 'referral_code'], 'referral_partners_company_code_unique');
            $table->index(['company_id', 'approval_status']);
        });

        Schema::create('referral_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('commission_model', 30)->default('fixed_per_hire');
            $table->decimal('commission_value', 12, 2);
            $table->string('currency', 5)->default('INR');
            $table->string('payout_trigger_stage', 40)->default('joined');
            $table->json('rules')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['company_id', 'is_active']);
        });

        Schema::create('referral_job_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('referral_package_id')->constrained('referral_packages')->cascadeOnDelete();
            $table->foreignId('referral_partner_id')->nullable()->constrained('referral_partners')->nullOnDelete();
            $table->foreignId('job_posting_id')->constrained('job_postings')->cascadeOnDelete();
            $table->decimal('custom_commission_value', 12, 2)->nullable();
            $table->timestamps();

            $table->index(['company_id', 'job_posting_id']);
        });

        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('referral_partner_id')->constrained('referral_partners')->cascadeOnDelete();
            $table->foreignId('job_posting_id')->constrained('job_postings')->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('job_application_id')->nullable()->constrained('job_applications')->nullOnDelete();
            $table->string('candidate_name', 180);
            $table->string('candidate_email', 190);
            $table->string('candidate_phone', 25);
            $table->string('referral_link_token', 80)->unique();
            $table->string('qr_code_path')->nullable();
            $table->text('notes')->nullable();
            $table->string('journey_stage', 40)->default('referred');
            $table->string('duplicate_check_hash', 64);
            $table->timestamps();

            $table->index(['company_id', 'duplicate_check_hash']);
            $table->index(['company_id', 'referral_partner_id']);
        });

        Schema::create('referral_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('referral_partner_id')->constrained('referral_partners')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 5)->default('INR');
            $table->string('payout_method', 40)->default('bank_transfer');
            $table->string('payout_reference', 120)->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'referral_partner_id', 'status']);
        });

        Schema::create('referral_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('referral_id')->constrained('referrals')->cascadeOnDelete();
            $table->foreignId('referral_partner_id')->constrained('referral_partners')->cascadeOnDelete();
            $table->foreignId('referral_payout_id')->nullable()->constrained('referral_payouts')->nullOnDelete();
            $table->decimal('gross_amount', 12, 2);
            $table->decimal('platform_fee', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2);
            $table->string('currency', 5)->default('INR');
            $table->string('status', 30)->default('pending');
            $table->timestamp('earned_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'referral_partner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_commissions');
        Schema::dropIfExists('referral_payouts');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('referral_job_assignments');
        Schema::dropIfExists('referral_packages');
        Schema::dropIfExists('referral_partners');
    }
};
