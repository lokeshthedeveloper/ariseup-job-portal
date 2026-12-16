<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('companies')) {
            Schema::table('companies', function (Blueprint $table) {
                if (! Schema::hasColumn('companies', 'allow_company_subdomain')) {
                    $table->boolean('allow_company_subdomain')->default(true)->after('allow_subdomain_access');
                }
                if (! Schema::hasColumn('companies', 'allow_custom_domain')) {
                    $table->boolean('allow_custom_domain')->default(true)->after('allow_company_subdomain');
                }
            });

            if (Schema::hasColumn('companies', 'allow_subdomain_access') && Schema::hasColumn('companies', 'allow_company_subdomain')) {
                DB::table('companies')->update([
                    'allow_company_subdomain' => DB::raw('allow_subdomain_access'),
                ]);
            }
        }

        if (Schema::hasTable('subscription_plans') && Schema::hasColumn('subscription_plans', 'allow_custom_domain')) {
            Schema::table('subscription_plans', function (Blueprint $table) {
                $table->boolean('allow_custom_domain')->default(true)->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('companies')) {
            Schema::table('companies', function (Blueprint $table) {
                foreach (['allow_custom_domain', 'allow_company_subdomain'] as $col) {
                    if (Schema::hasColumn('companies', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('subscription_plans') && Schema::hasColumn('subscription_plans', 'allow_custom_domain')) {
            Schema::table('subscription_plans', function (Blueprint $table) {
                $table->boolean('allow_custom_domain')->default(false)->change();
            });
        }
    }
};
