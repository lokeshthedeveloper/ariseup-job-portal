<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_gateway_configs')) {
            Schema::create('payment_gateway_configs', function (Blueprint $table) {
                $table->id();
                $table->string('provider', 40)->unique(); // stripe | razorpay
                $table->string('display_name', 100);
                $table->string('mode', 20)->default('sandbox'); // sandbox | live
                $table->boolean('is_enabled')->default(true);
                $table->text('public_key')->nullable();
                $table->text('secret_key_encrypted')->nullable();
                $table->text('webhook_secret_encrypted')->nullable();
                $table->string('currency', 10)->default('INR');
                $table->decimal('tax_rate', 5, 4)->default(0.1800);
                $table->json('meta')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('payment_checkout_sessions')) {
            Schema::create('payment_checkout_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('session_token', 64)->unique();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->cascadeOnDelete();
                $table->string('billing_cycle', 20)->default('monthly');
                $table->string('action_type', 20)->default('activate'); // activate | switch
                $table->string('gateway', 30)->default('stripe');
                $table->string('mode', 20)->default('sandbox'); // sandbox | live
                $table->decimal('amount', 12, 2)->default(0);
                $table->decimal('tax_amount', 12, 2)->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->string('currency', 10)->default('INR');
                $table->string('external_session_id', 160)->nullable();
                $table->string('status', 25)->default('pending'); // pending | completed | cancelled | failed
                $table->timestamp('completed_at')->nullable();
                $table->json('payload')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'status'], 'payment_checkout_comp_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_checkout_sessions');
        Schema::dropIfExists('payment_gateway_configs');
    }
};
