<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('wallets')) {
            Schema::create('wallets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
                $table->string('owner_type', 120);
                $table->unsignedBigInteger('owner_id');
                $table->string('currency', 10)->default('INR');
                $table->decimal('subscription_credits', 14, 2)->default(0);
                $table->decimal('purchased_credits', 14, 2)->default(0);
                $table->decimal('reward_credits', 14, 2)->default(0);
                $table->decimal('promotional_credits', 14, 2)->default(0);
                $table->decimal('allocated_credits', 14, 2)->default(0);
                $table->decimal('total_credits', 14, 2)->default(0);
                $table->unsignedInteger('email_credits')->default(0);
                $table->unsignedInteger('sms_credits')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_transaction_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'owner_type', 'owner_id'], 'wallets_company_owner_unique');
                $table->index(['owner_type', 'owner_id'], 'wallets_owner_idx');
            });
        }

        if (! Schema::hasTable('credit_transactions')) {
            Schema::create('credit_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->string('user_type', 120)->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->foreignId('wallet_id')->constrained('wallets')->cascadeOnDelete();
                $table->string('transaction_type', 40);
                $table->string('credit_unit', 20)->default('resume');
                $table->string('bucket', 30)->default('purchased');
                $table->decimal('credits_added', 14, 2)->default(0);
                $table->decimal('credits_deducted', 14, 2)->default(0);
                $table->decimal('previous_balance', 14, 2)->default(0);
                $table->decimal('new_balance', 14, 2)->default(0);
                $table->string('related_type', 120)->nullable();
                $table->unsignedBigInteger('related_id')->nullable();
                $table->string('idempotency_key', 140)->nullable()->unique();
                $table->string('reference', 120)->unique();
                $table->string('description', 500)->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'wallet_id', 'created_at'], 'credit_txns_company_wallet_idx');
                $table->index(['transaction_type', 'created_at'], 'credit_txns_type_idx');
            });
        }

        if (! Schema::hasTable('credit_allocations')) {
            Schema::create('credit_allocations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('from_wallet_id')->nullable()->constrained('wallets')->nullOnDelete();
                $table->foreignId('to_wallet_id')->constrained('wallets')->cascadeOnDelete();
                $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
                $table->string('credit_unit', 20)->default('resume');
                $table->string('source_bucket', 30)->default('purchased');
                $table->decimal('initial_amount', 14, 2);
                $table->decimal('remaining_amount', 14, 2);
                $table->string('allocated_by_type', 120)->nullable();
                $table->unsignedBigInteger('allocated_by_id')->nullable();
                $table->string('status', 25)->default('active');
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('expired_at')->nullable();
                $table->boolean('rolled_over')->default(false);
                $table->string('notes', 400)->nullable();
                $table->timestamps();

                $table->index(['to_wallet_id', 'status', 'expires_at'], 'credit_alloc_wallet_expiry_idx');
                $table->index(['subscription_id', 'status'], 'credit_alloc_sub_status_idx');
            });
        }

        if (! Schema::hasTable('credit_rules')) {
            Schema::create('credit_rules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
                $table->string('operation_key', 60);
                $table->string('credit_unit', 20)->default('resume');
                $table->decimal('credit_cost', 10, 2)->default(1);
                $table->decimal('monetary_price', 10, 2)->default(0);
                $table->string('unlock_scope', 30)->default('company');
                $table->boolean('is_active')->default(true);
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['operation_key', 'company_id'], 'credit_rules_op_company_idx');
            });
        }

        if (! Schema::hasTable('credit_policies')) {
            Schema::create('credit_policies', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
                $table->string('policy_key', 60)->default('default');
                $table->json('deduction_order')->nullable();
                $table->boolean('allow_rollover')->default(false);
                $table->unsignedInteger('max_rollover_credits')->nullable();
                $table->unsignedInteger('default_credit_expiry_days')->nullable();
                $table->string('unlock_uniqueness_scope', 30)->default('company');
                $table->boolean('charge_subsequent_views')->default(false);
                $table->boolean('allow_negative_balance')->default(false);
                $table->timestamps();

                $table->index(['company_id', 'policy_key'], 'credit_policies_comp_key_idx');
            });
        }

        if (! Schema::hasTable('usage_transactions')) {
            Schema::create('usage_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->string('actor_type', 120);
                $table->unsignedBigInteger('actor_id');
                $table->foreignId('wallet_id')->nullable()->constrained('wallets')->nullOnDelete();
                $table->foreignId('credit_transaction_id')->nullable()->constrained('credit_transactions')->nullOnDelete();
                $table->string('action', 60);
                $table->string('subject_type', 120)->nullable();
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->decimal('credits_used', 10, 2)->default(0);
                $table->string('credit_unit', 20)->default('resume');
                $table->boolean('was_free_repeat')->default(false);
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'action', 'created_at'], 'usage_txns_company_action_idx');
            });
        }

        $now = now();
        $defaultRules = [
            ['operation_key' => 'resume_unlock', 'credit_unit' => 'resume', 'credit_cost' => 1, 'monetary_price' => 50, 'unlock_scope' => 'company'],
            ['operation_key' => 'cross_company_unlock', 'credit_unit' => 'resume', 'credit_cost' => 2, 'monetary_price' => 100, 'unlock_scope' => 'company'],
            ['operation_key' => 'view_email', 'credit_unit' => 'resume', 'credit_cost' => 0, 'monetary_price' => 0, 'unlock_scope' => 'company'],
            ['operation_key' => 'view_mobile', 'credit_unit' => 'resume', 'credit_cost' => 0, 'monetary_price' => 0, 'unlock_scope' => 'company'],
            ['operation_key' => 'download_resume', 'credit_unit' => 'resume', 'credit_cost' => 0, 'monetary_price' => 0, 'unlock_scope' => 'company'],
            ['operation_key' => 'email_send', 'credit_unit' => 'email', 'credit_cost' => 1, 'monetary_price' => 1, 'unlock_scope' => 'company'],
            ['operation_key' => 'sms_send', 'credit_unit' => 'sms', 'credit_cost' => 1, 'monetary_price' => 2, 'unlock_scope' => 'company'],
        ];

        foreach ($defaultRules as $rule) {
            DB::table('credit_rules')->insert(array_merge($rule, [
                'company_id' => null,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        DB::table('credit_policies')->insert([
            'company_id' => null,
            'policy_key' => 'default',
            'deduction_order' => json_encode(['subscription', 'allocated', 'promotional', 'reward', 'purchased']),
            'allow_rollover' => false,
            'max_rollover_credits' => null,
            'default_credit_expiry_days' => null,
            'unlock_uniqueness_scope' => 'company',
            'charge_subsequent_views' => false,
            'allow_negative_balance' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('usage_transactions');
        Schema::dropIfExists('credit_policies');
        Schema::dropIfExists('credit_rules');
        Schema::dropIfExists('credit_allocations');
        Schema::dropIfExists('credit_transactions');
        Schema::dropIfExists('wallets');
    }
};
