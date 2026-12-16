<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('referral_partner_plans')) {
            Schema::create('referral_partner_plans', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('slug', 140)->unique();
                $table->text('description')->nullable();
                $table->decimal('price_monthly', 12, 2)->default(0);
                $table->decimal('price_yearly', 12, 2)->default(0);
                $table->string('currency', 10)->default('INR');
                $table->unsignedInteger('duration_days')->default(30);
                $table->unsignedInteger('max_active_referral_jobs')->nullable();
                $table->unsignedInteger('max_referral_submissions')->nullable();
                $table->decimal('bonus_commission_pct', 5, 2)->default(0);
                $table->boolean('allow_payout_requests')->default(true);
                $table->boolean('is_featured')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('referral_partners')) {
            Schema::table('referral_partners', function (Blueprint $table) {
                if (! Schema::hasColumn('referral_partners', 'referral_partner_plan_id')) {
                    $table->foreignId('referral_partner_plan_id')->nullable()->after('approval_status')->constrained('referral_partner_plans')->nullOnDelete();
                }
                if (! Schema::hasColumn('referral_partners', 'subscription_status')) {
                    $table->string('subscription_status', 30)->default('inactive')->after('referral_partner_plan_id');
                }
                if (! Schema::hasColumn('referral_partners', 'subscription_ends_at')) {
                    $table->timestamp('subscription_ends_at')->nullable()->after('subscription_status');
                }
            });
        }

        if (! Schema::hasTable('referral_campaigns')) {
            Schema::create('referral_campaigns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('job_posting_id')->constrained('job_postings')->cascadeOnDelete();
                $table->foreignId('campaign_budget_id')->nullable()->constrained('campaign_budgets')->nullOnDelete();
                $table->string('title', 180);
                $table->decimal('reward_amount', 12, 2);
                $table->string('currency', 10)->default('INR');
                $table->unsignedInteger('attribution_window_days')->default(90);
                $table->unsignedInteger('early_exit_clawback_days')->default(30);
                $table->boolean('require_kyc')->default(true);
                $table->string('status', 30)->default('active');
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'status'], 'referral_campaigns_comp_status_idx');
            });
        }

        if (! Schema::hasTable('referral_campaign_acceptances')) {
            Schema::create('referral_campaign_acceptances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('referral_campaign_id')->constrained('referral_campaigns')->cascadeOnDelete();
                $table->foreignId('referral_partner_id')->constrained('referral_partners')->cascadeOnDelete();
                $table->foreignId('job_posting_id')->constrained('job_postings')->cascadeOnDelete();
                $table->string('status', 25)->default('accepted');
                $table->timestamp('accepted_at')->nullable();
                $table->timestamps();

                $table->unique(['referral_campaign_id', 'referral_partner_id'], 'ref_campaign_partner_unique');
            });
        }

        if (Schema::hasTable('referrals')) {
            Schema::table('referrals', function (Blueprint $table) {
                if (! Schema::hasColumn('referrals', 'referral_campaign_id')) {
                    $table->foreignId('referral_campaign_id')->nullable()->after('job_posting_id')->constrained('referral_campaigns')->nullOnDelete();
                }
                if (! Schema::hasColumn('referrals', 'attribution_expires_at')) {
                    $table->timestamp('attribution_expires_at')->nullable()->after('journey_stage');
                }
                if (! Schema::hasColumn('referrals', 'withdrawn_at')) {
                    $table->timestamp('withdrawn_at')->nullable()->after('attribution_expires_at');
                }
                if (! Schema::hasColumn('referrals', 'withdrawal_reason')) {
                    $table->text('withdrawal_reason')->nullable()->after('withdrawn_at');
                }
            });
        }

        if (Schema::hasTable('referral_commissions')) {
            Schema::table('referral_commissions', function (Blueprint $table) {
                if (! Schema::hasColumn('referral_commissions', 'campaign_budget_id')) {
                    $table->foreignId('campaign_budget_id')->nullable()->after('referral_payout_id')->constrained('campaign_budgets')->nullOnDelete();
                }
                if (! Schema::hasColumn('referral_commissions', 'dispute_status')) {
                    $table->string('dispute_status', 30)->nullable()->after('status');
                }
                if (! Schema::hasColumn('referral_commissions', 'dispute_reason')) {
                    $table->text('dispute_reason')->nullable()->after('dispute_status');
                }
                if (! Schema::hasColumn('referral_commissions', 'clawback_at')) {
                    $table->timestamp('clawback_at')->nullable()->after('approved_at');
                }
            });
        }

        if (! Schema::hasTable('referral_attribution_audits')) {
            Schema::create('referral_attribution_audits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('referral_id')->constrained('referrals')->cascadeOnDelete();
                $table->foreignId('previous_partner_id')->nullable()->constrained('referral_partners')->nullOnDelete();
                $table->foreignId('new_partner_id')->nullable()->constrained('referral_partners')->nullOnDelete();
                $table->string('event_type', 60);
                $table->text('reason')->nullable();
                $table->string('changed_by_type', 120)->nullable();
                $table->unsignedBigInteger('changed_by_id')->nullable();
                $table->timestamps();
            });
        }

        DB::table('referral_partner_plans')->insert([
            'name' => 'Starter Partner Plan',
            'slug' => 'starter-partner-plan',
            'description' => 'Access active referral campaigns and earn per-hire commissions.',
            'price_monthly' => 499,
            'price_yearly' => 4999,
            'currency' => 'INR',
            'duration_days' => 30,
            'max_active_referral_jobs' => 10,
            'max_referral_submissions' => 50,
            'bonus_commission_pct' => 0,
            'allow_payout_requests' => true,
            'is_featured' => false,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_attribution_audits');

        if (Schema::hasTable('referral_commissions')) {
            Schema::table('referral_commissions', function (Blueprint $table) {
                if (Schema::hasColumn('referral_commissions', 'campaign_budget_id')) {
                    $table->dropConstrainedForeignId('campaign_budget_id');
                }
                foreach (['dispute_status', 'dispute_reason', 'clawback_at'] as $col) {
                    if (Schema::hasColumn('referral_commissions', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('referrals')) {
            Schema::table('referrals', function (Blueprint $table) {
                if (Schema::hasColumn('referrals', 'referral_campaign_id')) {
                    $table->dropConstrainedForeignId('referral_campaign_id');
                }
                foreach (['attribution_expires_at', 'withdrawn_at', 'withdrawal_reason'] as $col) {
                    if (Schema::hasColumn('referrals', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('referral_campaign_acceptances');
        Schema::dropIfExists('referral_campaigns');

        if (Schema::hasTable('referral_partners')) {
            Schema::table('referral_partners', function (Blueprint $table) {
                if (Schema::hasColumn('referral_partners', 'referral_partner_plan_id')) {
                    $table->dropConstrainedForeignId('referral_partner_plan_id');
                }
                foreach (['subscription_status', 'subscription_ends_at'] as $col) {
                    if (Schema::hasColumn('referral_partners', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('referral_partner_plans');
    }
};
