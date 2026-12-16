<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reward_rules')) {
            Schema::create('reward_rules', function (Blueprint $table) {
                $table->id();
                $table->string('action_key', 60)->default('cross_company_unlock');
                $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
                $table->foreignId('employee_id')->nullable()->constrained('employees')->cascadeOnDelete();
                $table->decimal('charge_credits', 10, 2)->default(2);
                $table->decimal('source_reward_credits', 10, 2)->default(1);
                $table->decimal('platform_share_credits', 10, 2)->default(1);
                $table->decimal('monthly_reward_cap', 14, 2)->nullable();
                $table->unsignedInteger('reward_expiry_days')->nullable();
                $table->boolean('is_active')->default(true);
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['action_key', 'company_id', 'employee_id', 'is_active'], 'reward_rules_lookup_idx');
            });
        }

        if (! Schema::hasTable('cross_company_rewards')) {
            Schema::create('cross_company_rewards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('unlocking_company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('resume_unlock_id')->unique()->constrained('resume_unlocks')->cascadeOnDelete();
                $table->foreignId('reward_rule_id')->nullable()->constrained('reward_rules')->nullOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->decimal('credits_charged_consumer', 10, 2)->default(0);
                $table->decimal('source_reward_credits', 10, 2)->default(0);
                $table->decimal('platform_share_credits', 10, 2)->default(0);
                $table->foreignId('credit_transaction_id')->nullable()->constrained('credit_transactions')->nullOnDelete();
                $table->string('status', 25)->default('credited');
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('credited_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'credited_at'], 'cc_rewards_company_date_idx');
            });
        }

        DB::table('reward_rules')->insert([
            'action_key' => 'cross_company_unlock',
            'company_id' => null,
            'employee_id' => null,
            'charge_credits' => 2.00,
            'source_reward_credits' => 1.00,
            'platform_share_credits' => 1.00,
            'monthly_reward_cap' => null,
            'reward_expiry_days' => null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('cross_company_rewards');
        Schema::dropIfExists('reward_rules');
    }
};
