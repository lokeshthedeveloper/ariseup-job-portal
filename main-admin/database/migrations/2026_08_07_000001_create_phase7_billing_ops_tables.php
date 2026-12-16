<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('tier', 40)->default('basic');
            $table->string('target_role', 40)->default('company');
            $table->text('description')->nullable();
            $table->decimal('price_monthly', 12, 2)->default(0);
            $table->decimal('price_yearly', 12, 2)->default(0);
            $table->string('currency', 10)->default('INR');
            $table->unsignedInteger('max_job_posts')->nullable();
            $table->unsignedInteger('max_employers')->nullable();
            $table->unsignedInteger('max_sub_recruiters')->nullable();
            $table->unsignedInteger('max_premium_jobs')->nullable();
            $table->unsignedInteger('max_resume_downloads')->nullable();
            $table->unsignedInteger('max_candidate_views')->nullable();
            $table->json('included_features')->nullable();
            $table->boolean('allow_custom_domain')->default(false);
            $table->boolean('allow_shared_pool')->default(false);
            $table->boolean('allow_ai_features')->default(false);
            $table->string('support_level', 40)->default('standard');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['owner_company_id', 'target_role', 'is_active']);
        });

        Schema::table('companies', function (Blueprint $table) {
            if (! Schema::hasColumn('companies', 'subscription_plan_id')) {
                $table->foreignId('subscription_plan_id')->nullable()->after('approval_status')->constrained('subscription_plans')->nullOnDelete();
            }
            if (! Schema::hasColumn('companies', 'subscription_status')) {
                $table->string('subscription_status', 30)->default('trial')->after('subscription_plan_id');
            }
            if (! Schema::hasColumn('companies', 'subscription_ends_at')) {
                $table->timestamp('subscription_ends_at')->nullable()->after('subscription_status');
            }
            if (! Schema::hasColumn('companies', 'razorpay_customer_id')) {
                $table->string('razorpay_customer_id', 120)->nullable()->after('subscription_ends_at');
            }
            if (! Schema::hasColumn('companies', 'stripe_customer_id')) {
                $table->string('stripe_customer_id', 120)->nullable()->after('razorpay_customer_id');
            }
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->string('subscriber_type', 120);
            $table->unsignedBigInteger('subscriber_id');
            $table->foreignId('plan_id')->constrained('subscription_plans')->cascadeOnDelete();
            $table->string('billing_cycle', 20)->default('monthly');
            $table->string('status', 30)->default('active');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->json('usage_counters')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['subscriber_type', 'subscriber_id']);
            $table->index(['company_id', 'status']);
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
            $table->string('payer_type', 120)->nullable();
            $table->unsignedBigInteger('payer_id')->nullable();
            $table->string('gateway', 40)->default('manual');
            $table->string('gateway_txn_id', 140)->nullable();
            $table->string('order_reference', 140)->unique();
            $table->decimal('amount', 12, 2);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->string('currency', 10)->default('INR');
            $table->string('status', 30)->default('paid');
            $table->string('purpose', 120)->default('subscription');
            $table->json('payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
            $table->index(['gateway', 'created_at']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
            $table->string('invoice_number', 80)->unique();
            $table->string('billed_to_name');
            $table->string('billed_to_email')->nullable();
            $table->json('line_items');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->string('currency', 10)->default('INR');
            $table->string('status', 30)->default('paid');
            $table->timestamp('issued_at');
            $table->string('pdf_path')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'issued_at']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->foreignId('processed_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('refund_reference', 100)->unique();
            $table->decimal('refund_amount', 12, 2);
            $table->string('currency', 10)->default('INR');
            $table->text('reason');
            $table->string('gateway_refund_id', 140)->nullable();
            $table->string('status', 30)->default('processed');
            $table->timestamp('processed_at');
            $table->timestamps();
        });

        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->string('event_key', 80);
            $table->string('name');
            $table->string('subject');
            $table->text('body_html');
            $table->json('variables')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['company_id', 'event_key']);
        });

        Schema::create('sms_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->string('event_key', 80);
            $table->string('name');
            $table->string('dlt_template_id', 80)->nullable();
            $table->text('body_text');
            $table->json('variables')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['company_id', 'event_key']);
        });

        Schema::create('broadcast_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->string('created_by_type', 120)->nullable();
            $table->unsignedBigInteger('created_by_id')->nullable();
            $table->string('title');
            $table->string('subject')->nullable();
            $table->text('message');
            $table->string('target_audience', 40)->default('all');
            $table->json('channels')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->unsignedInteger('sent_count')->default(0);
            $table->string('status', 30)->default('draft');
            $table->timestamps();

            $table->index(['company_id', 'status']);
        });

        Schema::create('database_backups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('filename');
            $table->string('disk', 40)->default('local');
            $table->string('file_path');
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('driver', 40)->default('json_snapshot');
            $table->string('status', 30)->default('completed');
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('database_backups');
        Schema::dropIfExists('broadcast_campaigns');
        Schema::dropIfExists('sms_templates');
        Schema::dropIfExists('email_templates');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('subscriptions');

        Schema::table('companies', function (Blueprint $table) {
            $cols = ['subscription_plan_id', 'subscription_status', 'subscription_ends_at', 'razorpay_customer_id', 'stripe_customer_id'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('companies', $col)) {
                    if ($col === 'subscription_plan_id') {
                        $table->dropConstrainedForeignId($col);
                    } else {
                        $table->dropColumn($col);
                    }
                }
            }
        });

        Schema::dropIfExists('subscription_plans');
    }
};
