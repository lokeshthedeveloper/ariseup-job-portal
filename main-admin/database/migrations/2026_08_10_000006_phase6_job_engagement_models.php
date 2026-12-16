<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('job_postings') && ! Schema::hasColumn('job_postings', 'engagement_model')) {
            Schema::table('job_postings', function (Blueprint $table) {
                $table->string('engagement_model', 40)->default('self_managed')->after('visibility');
                $table->index(['company_id', 'engagement_model'], 'job_postings_comp_engagement_idx');
            });
        }

        if (! Schema::hasTable('engagement_model_configs')) {
            Schema::create('engagement_model_configs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
                $table->string('model_key', 40);
                $table->string('display_name', 120);
                $table->unsignedInteger('default_max_interviews')->nullable();
                $table->string('cancelled_count_rule', 30)->default('refund_slot');
                $table->string('rescheduled_count_rule', 30)->default('count_once');
                $table->decimal('default_fixed_fee', 12, 2)->default(0);
                $table->decimal('default_success_fee_pct', 5, 2)->default(0);
                $table->unsignedInteger('replacement_guarantee_days')->default(30);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['model_key', 'company_id'], 'eng_model_cfg_idx');
            });
        }

        if (! Schema::hasTable('job_engagements')) {
            Schema::create('job_engagements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('job_posting_id')->unique()->constrained('job_postings')->cascadeOnDelete();
                $table->foreignId('employer_id')->nullable()->constrained('employers')->nullOnDelete();
                $table->string('engagement_model', 40)->default('self_managed');
                $table->string('ownership_mode', 30)->default('employer_owned');
                $table->string('status', 30)->default('active');
                $table->string('payment_status', 30)->default('not_required');
                $table->string('hiring_status', 30)->default('open');
                $table->decimal('annual_ctc_basis', 14, 2)->nullable();
                $table->decimal('success_fee_fixed', 12, 2)->default(0);
                $table->decimal('success_fee_percentage', 5, 2)->default(0);
                $table->unsignedInteger('replacement_guarantee_days')->default(30);
                $table->string('dispute_status', 30)->nullable();
                $table->text('dispute_notes')->nullable();
                $table->timestamp('disputed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->text('cancellation_reason')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'engagement_model', 'status'], 'job_engagements_comp_model_idx');
            });
        }

        if (! Schema::hasTable('interview_limits')) {
            Schema::create('interview_limits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('job_engagement_id')->unique()->constrained('job_engagements')->cascadeOnDelete();
                $table->foreignId('job_posting_id')->unique()->constrained('job_postings')->cascadeOnDelete();
                $table->unsignedInteger('max_interviews')->default(10);
                $table->unsignedInteger('interviews_used')->default(0);
                $table->string('cancelled_count_rule', 30)->default('refund_slot');
                $table->string('rescheduled_count_rule', 30)->default('count_once');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('campaign_budgets')) {
            Schema::create('campaign_budgets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('job_engagement_id')->nullable()->constrained('job_engagements')->cascadeOnDelete();
                $table->foreignId('job_posting_id')->constrained('job_postings')->cascadeOnDelete();
                $table->decimal('total_budget', 14, 2)->default(0);
                $table->decimal('allocated_reward_amount', 14, 2)->default(0);
                $table->decimal('spent_amount', 14, 2)->default(0);
                $table->decimal('reserved_amount', 14, 2)->default(0);
                $table->decimal('remaining_balance', 14, 2)->default(0);
                $table->decimal('reward_per_hire', 12, 2)->default(0);
                $table->string('currency', 10)->default('INR');
                $table->string('status', 25)->default('active');
                $table->timestamps();

                $table->index(['company_id', 'status'], 'campaign_budgets_comp_status_idx');
            });
        }

        if (! Schema::hasTable('recruitment_service_orders')) {
            Schema::create('recruitment_service_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('job_engagement_id')->constrained('job_engagements')->cascadeOnDelete();
                $table->foreignId('job_posting_id')->constrained('job_postings')->cascadeOnDelete();
                $table->foreignId('employer_id')->nullable()->constrained('employers')->nullOnDelete();
                $table->string('order_reference', 120)->unique();
                $table->string('engagement_model', 40);
                $table->string('package_name', 160);
                $table->decimal('agreed_fixed_amount', 14, 2)->default(0);
                $table->decimal('success_fee_percentage', 5, 2)->default(0);
                $table->string('currency', 10)->default('INR');
                $table->string('payment_status', 30)->default('pending');
                $table->string('order_status', 30)->default('active');
                $table->timestamp('advance_paid_at')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'payment_status'], 'rec_service_orders_comp_pay_idx');
            });
        }

        if (! Schema::hasTable('service_milestones')) {
            Schema::create('service_milestones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('job_engagement_id')->constrained('job_engagements')->cascadeOnDelete();
                $table->foreignId('recruitment_service_order_id')->nullable()->constrained('recruitment_service_orders')->nullOnDelete();
                $table->string('milestone_key', 60);
                $table->string('title', 180);
                $table->string('status', 30)->default('pending');
                $table->string('actor_type', 120)->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->decimal('due_amount', 14, 2)->default(0);
                $table->timestamp('achieved_at')->nullable();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['job_engagement_id', 'status'], 'service_milestones_eng_idx');
            });
        }

        if (! Schema::hasTable('recruitment_payments')) {
            Schema::create('recruitment_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('job_engagement_id')->constrained('job_engagements')->cascadeOnDelete();
                $table->foreignId('recruitment_service_order_id')->nullable()->constrained('recruitment_service_orders')->nullOnDelete();
                $table->foreignId('service_milestone_id')->nullable()->constrained('service_milestones')->nullOnDelete();
                $table->string('payment_reference', 120)->unique();
                $table->string('payment_type', 40)->default('advance');
                $table->decimal('amount', 14, 2);
                $table->string('currency', 10)->default('INR');
                $table->string('gateway', 40)->default('manual');
                $table->string('gateway_txn_id', 140)->nullable();
                $table->string('status', 25)->default('paid');
                $table->timestamp('paid_at')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'payment_type', 'status'], 'rec_payments_comp_type_idx');
            });
        }

        $now = now();
        $defaults = [
            ['model_key' => 'self_managed', 'display_name' => 'Self-Managed Job', 'default_max_interviews' => null, 'default_fixed_fee' => 0, 'default_success_fee_pct' => 0],
            ['model_key' => 'company_assisted', 'display_name' => 'Company-Assisted Recruitment', 'default_max_interviews' => null, 'default_fixed_fee' => 2500, 'default_success_fee_pct' => 0],
            ['model_key' => 'fixed_interview_package', 'display_name' => 'Fixed-Payment Interview Package', 'default_max_interviews' => 10, 'default_fixed_fee' => 9999, 'default_success_fee_pct' => 0],
            ['model_key' => 'fixed_hiring_package', 'display_name' => 'Fixed-Payment Hiring Package', 'default_max_interviews' => 20, 'default_fixed_fee' => 24999, 'default_success_fee_pct' => 0],
            ['model_key' => 'success_fee', 'display_name' => 'Success-Fee Recruitment', 'default_max_interviews' => null, 'default_fixed_fee' => 5000, 'default_success_fee_pct' => 8.33],
            ['model_key' => 'referral_campaign', 'display_name' => 'Referral Campaign', 'default_max_interviews' => null, 'default_fixed_fee' => 10000, 'default_success_fee_pct' => 0],
        ];

        foreach ($defaults as $row) {
            DB::table('engagement_model_configs')->insert(array_merge($row, [
                'company_id' => null,
                'cancelled_count_rule' => 'refund_slot',
                'rescheduled_count_rule' => 'count_once',
                'replacement_guarantee_days' => 30,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('recruitment_payments');
        Schema::dropIfExists('service_milestones');
        Schema::dropIfExists('recruitment_service_orders');
        Schema::dropIfExists('campaign_budgets');
        Schema::dropIfExists('interview_limits');
        Schema::dropIfExists('job_engagements');
        Schema::dropIfExists('engagement_model_configs');

        if (Schema::hasTable('job_postings') && Schema::hasColumn('job_postings', 'engagement_model')) {
            Schema::table('job_postings', function (Blueprint $table) {
                $table->dropIndex('job_postings_comp_engagement_idx');
                $table->dropColumn('engagement_model');
            });
        }
    }
};
