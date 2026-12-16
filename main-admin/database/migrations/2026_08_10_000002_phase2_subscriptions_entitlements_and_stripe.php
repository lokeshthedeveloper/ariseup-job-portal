<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('subscription_plans')) {
            Schema::table('subscription_plans', function (Blueprint $table) {
                if (! Schema::hasColumn('subscription_plans', 'billing_interval')) {
                    $table->string('billing_interval', 20)->default('monthly')->after('description');
                }
                if (! Schema::hasColumn('subscription_plans', 'custom_duration_days')) {
                    $table->unsignedInteger('custom_duration_days')->nullable()->after('billing_interval');
                }
                if (! Schema::hasColumn('subscription_plans', 'price_quarterly')) {
                    $table->decimal('price_quarterly', 12, 2)->default(0)->after('price_monthly');
                }
                if (! Schema::hasColumn('subscription_plans', 'stripe_product_id')) {
                    $table->string('stripe_product_id', 120)->nullable()->after('currency');
                }
                if (! Schema::hasColumn('subscription_plans', 'stripe_price_monthly_id')) {
                    $table->string('stripe_price_monthly_id', 120)->nullable()->after('stripe_product_id');
                }
                if (! Schema::hasColumn('subscription_plans', 'stripe_price_quarterly_id')) {
                    $table->string('stripe_price_quarterly_id', 120)->nullable()->after('stripe_price_monthly_id');
                }
                if (! Schema::hasColumn('subscription_plans', 'stripe_price_yearly_id')) {
                    $table->string('stripe_price_yearly_id', 120)->nullable()->after('stripe_price_quarterly_id');
                }
                if (! Schema::hasColumn('subscription_plans', 'max_staff_accounts')) {
                    $table->unsignedInteger('max_staff_accounts')->nullable()->after('max_sub_recruiters');
                }
                if (! Schema::hasColumn('subscription_plans', 'email_credits')) {
                    $table->unsignedInteger('email_credits')->nullable()->after('max_approved_candidates');
                }
                if (! Schema::hasColumn('subscription_plans', 'sms_credits')) {
                    $table->unsignedInteger('sms_credits')->nullable()->after('email_credits');
                }
                if (! Schema::hasColumn('subscription_plans', 'resume_unlock_credits')) {
                    $table->unsignedInteger('resume_unlock_credits')->nullable()->after('sms_credits');
                }
                if (! Schema::hasColumn('subscription_plans', 'referral_job_limit')) {
                    $table->unsignedInteger('referral_job_limit')->nullable()->after('resume_unlock_credits');
                }
                if (! Schema::hasColumn('subscription_plans', 'referral_partner_limit')) {
                    $table->unsignedInteger('referral_partner_limit')->nullable()->after('referral_job_limit');
                }
                if (! Schema::hasColumn('subscription_plans', 'allow_gmail_import')) {
                    $table->boolean('allow_gmail_import')->default(false)->after('allow_ai_features');
                }
                if (! Schema::hasColumn('subscription_plans', 'allow_csv_import')) {
                    $table->boolean('allow_csv_import')->default(true)->after('allow_gmail_import');
                }
                if (! Schema::hasColumn('subscription_plans', 'allow_csv_export')) {
                    $table->boolean('allow_csv_export')->default(true)->after('allow_csv_import');
                }
                if (! Schema::hasColumn('subscription_plans', 'allow_internal_search')) {
                    $table->boolean('allow_internal_search')->default(true)->after('allow_csv_export');
                }
                if (! Schema::hasColumn('subscription_plans', 'allow_cross_company_search')) {
                    $table->boolean('allow_cross_company_search')->default(false)->after('allow_internal_search');
                }
                if (! Schema::hasColumn('subscription_plans', 'allow_company_subdomain')) {
                    $table->boolean('allow_company_subdomain')->default(true)->after('allow_cross_company_search');
                }
                if (! Schema::hasColumn('subscription_plans', 'allow_company_admin_portal')) {
                    $table->boolean('allow_company_admin_portal')->default(true)->after('allow_company_subdomain');
                }
                if (! Schema::hasColumn('subscription_plans', 'credit_expiry_days')) {
                    $table->unsignedInteger('credit_expiry_days')->nullable()->after('allow_company_admin_portal');
                }
                if (! Schema::hasColumn('subscription_plans', 'allow_credit_rollover')) {
                    $table->boolean('allow_credit_rollover')->default(false)->after('credit_expiry_days');
                }
                if (! Schema::hasColumn('subscription_plans', 'max_rollover_credits')) {
                    $table->unsignedInteger('max_rollover_credits')->nullable()->after('allow_credit_rollover');
                }
            });
        }

        if (Schema::hasTable('subscriptions')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                if (! Schema::hasColumn('subscriptions', 'stripe_subscription_id')) {
                    $table->string('stripe_subscription_id', 140)->nullable()->after('billing_cycle');
                    $table->index('stripe_subscription_id', 'subscriptions_stripe_sub_idx');
                }
                if (! Schema::hasColumn('subscriptions', 'stripe_checkout_session_id')) {
                    $table->string('stripe_checkout_session_id', 160)->nullable()->after('stripe_subscription_id');
                }
                if (! Schema::hasColumn('subscriptions', 'grace_period_ends_at')) {
                    $table->timestamp('grace_period_ends_at')->nullable()->after('ends_at');
                }
                if (! Schema::hasColumn('subscriptions', 'last_payment_failed_at')) {
                    $table->timestamp('last_payment_failed_at')->nullable()->after('cancelled_at');
                }
                if (! Schema::hasColumn('subscriptions', 'failure_count')) {
                    $table->unsignedTinyInteger('failure_count')->default(0)->after('last_payment_failed_at');
                }
                if (! Schema::hasColumn('subscriptions', 'auto_renew')) {
                    $table->boolean('auto_renew')->default(true)->after('failure_count');
                }
                if (! Schema::hasColumn('subscriptions', 'entitlement_snapshot')) {
                    $table->json('entitlement_snapshot')->nullable()->after('metadata');
                }
            });
        }

        if (Schema::hasTable('companies') && ! Schema::hasColumn('companies', 'subscription_grace_ends_at')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->timestamp('subscription_grace_ends_at')->nullable()->after('subscription_ends_at');
            });
        }

        if (! Schema::hasTable('stripe_webhook_events')) {
            Schema::create('stripe_webhook_events', function (Blueprint $table) {
                $table->id();
                $table->string('event_id', 160)->unique();
                $table->string('event_type', 120);
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->string('status', 25)->default('processed');
                $table->json('payload')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();

                $table->index(['event_type', 'created_at'], 'stripe_events_type_created_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stripe_webhook_events');

        if (Schema::hasTable('companies') && Schema::hasColumn('companies', 'subscription_grace_ends_at')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('subscription_grace_ends_at');
            });
        }

        if (Schema::hasTable('subscriptions')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                if (Schema::hasColumn('subscriptions', 'stripe_subscription_id')) {
                    $table->dropIndex('subscriptions_stripe_sub_idx');
                }
                $cols = array_filter([
                    'stripe_subscription_id',
                    'stripe_checkout_session_id',
                    'grace_period_ends_at',
                    'last_payment_failed_at',
                    'failure_count',
                    'auto_renew',
                    'entitlement_snapshot',
                ], fn (string $col) => Schema::hasColumn('subscriptions', $col));

                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('subscription_plans')) {
            Schema::table('subscription_plans', function (Blueprint $table) {
                $cols = array_filter([
                    'billing_interval',
                    'custom_duration_days',
                    'price_quarterly',
                    'stripe_product_id',
                    'stripe_price_monthly_id',
                    'stripe_price_quarterly_id',
                    'stripe_price_yearly_id',
                    'max_staff_accounts',
                    'email_credits',
                    'sms_credits',
                    'resume_unlock_credits',
                    'referral_job_limit',
                    'referral_partner_limit',
                    'allow_gmail_import',
                    'allow_csv_import',
                    'allow_csv_export',
                    'allow_internal_search',
                    'allow_cross_company_search',
                    'allow_company_subdomain',
                    'allow_company_admin_portal',
                    'credit_expiry_days',
                    'allow_credit_rollover',
                    'max_rollover_credits',
                ], fn (string $col) => Schema::hasColumn('subscription_plans', $col));

                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
