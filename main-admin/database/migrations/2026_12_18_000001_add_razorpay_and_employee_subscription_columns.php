<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payment_checkout_sessions')) {
            Schema::table('payment_checkout_sessions', function (Blueprint $table) {
                if (! Schema::hasColumn('payment_checkout_sessions', 'subscriber_type')) {
                    $table->string('subscriber_type', 120)->nullable();
                }
                if (! Schema::hasColumn('payment_checkout_sessions', 'subscriber_id')) {
                    $table->unsignedBigInteger('subscriber_id')->nullable();
                }
                if (! Schema::hasColumn('payment_checkout_sessions', 'razorpay_order_id')) {
                    $table->string('razorpay_order_id', 140)->nullable();
                }
                if (! Schema::hasColumn('payment_checkout_sessions', 'razorpay_payment_id')) {
                    $table->string('razorpay_payment_id', 140)->nullable();
                }
                $table->index(['subscriber_type', 'subscriber_id', 'status'], 'payment_checkout_sub_status_idx');
            });
        }

        if (Schema::hasTable('subscriptions')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                if (! Schema::hasColumn('subscriptions', 'gateway')) {
                    $table->string('gateway', 30)->nullable()->default('manual');
                }
                if (! Schema::hasColumn('subscriptions', 'razorpay_order_id')) {
                    $table->string('razorpay_order_id', 140)->nullable();
                }
                if (! Schema::hasColumn('subscriptions', 'razorpay_payment_id')) {
                    $table->string('razorpay_payment_id', 140)->nullable();
                }
                if (! Schema::hasColumn('subscriptions', 'razorpay_subscription_id')) {
                    $table->string('razorpay_subscription_id', 140)->nullable();
                    $table->index('razorpay_subscription_id', 'subscriptions_razorpay_sub_idx');
                }
            });
        }

        if (Schema::hasTable('employees')) {
            Schema::table('employees', function (Blueprint $table) {
                if (! Schema::hasColumn('employees', 'razorpay_customer_id')) {
                    $table->string('razorpay_customer_id', 120)->nullable();
                }
                if (! Schema::hasColumn('employees', 'stripe_customer_id')) {
                    $table->string('stripe_customer_id', 120)->nullable();
                }
                if (! Schema::hasColumn('employees', 'subscription_plan_id')) {
                    $table->foreignId('subscription_plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
                }
                if (! Schema::hasColumn('employees', 'subscription_status')) {
                    $table->string('subscription_status', 30)->nullable();
                }
                if (! Schema::hasColumn('employees', 'subscription_ends_at')) {
                    $table->timestamp('subscription_ends_at')->nullable();
                }
            });
        }

        if (! Schema::hasTable('razorpay_webhook_events')) {
            Schema::create('razorpay_webhook_events', function (Blueprint $table) {
                $table->id();
                $table->string('event_id', 160)->unique();
                $table->string('event_type', 120);
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->string('status', 25)->default('processed');
                $table->json('payload')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();

                $table->index(['event_type', 'created_at'], 'razorpay_events_type_created_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('razorpay_webhook_events');

        if (Schema::hasTable('employees')) {
            Schema::table('employees', function (Blueprint $table) {
                if (Schema::hasColumn('employees', 'subscription_plan_id') && DB::getDriverName() !== 'sqlite') {
                    $table->dropConstrainedForeignId('subscription_plan_id');
                }
                $cols = array_filter([
                    'razorpay_customer_id',
                    'stripe_customer_id',
                    Schema::hasColumn('employees', 'subscription_plan_id') && DB::getDriverName() === 'sqlite' ? 'subscription_plan_id' : null,
                    'subscription_status',
                    'subscription_ends_at',
                ], fn (?string $col) => $col !== null && Schema::hasColumn('employees', $col));

                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('subscriptions')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                if (Schema::hasColumn('subscriptions', 'razorpay_subscription_id')) {
                    $table->dropIndex('subscriptions_razorpay_sub_idx');
                }
                $cols = array_filter([
                    'gateway',
                    'razorpay_order_id',
                    'razorpay_payment_id',
                    'razorpay_subscription_id',
                ], fn (string $col) => Schema::hasColumn('subscriptions', $col));

                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('payment_checkout_sessions')) {
            Schema::table('payment_checkout_sessions', function (Blueprint $table) {
                $table->dropIndex('payment_checkout_sub_status_idx');
                $cols = array_filter([
                    'subscriber_type',
                    'subscriber_id',
                    'razorpay_order_id',
                    'razorpay_payment_id',
                ], fn (string $col) => Schema::hasColumn('payment_checkout_sessions', $col));

                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
