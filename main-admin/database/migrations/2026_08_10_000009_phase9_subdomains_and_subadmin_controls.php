<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('companies')) {
            Schema::table('companies', function (Blueprint $table) {
                if (! Schema::hasColumn('companies', 'allow_subdomain_access')) {
                    $table->boolean('allow_subdomain_access')->default(true)->after('subdomain');
                }
                if (! Schema::hasColumn('companies', 'allow_company_admin_portal')) {
                    $table->boolean('allow_company_admin_portal')->default(true)->after('allow_subdomain_access');
                }
                if (! Schema::hasColumn('companies', 'allow_sub_admin_management')) {
                    $table->boolean('allow_sub_admin_management')->default(true)->after('allow_company_admin_portal');
                }
                if (! Schema::hasColumn('companies', 'max_sub_admins')) {
                    $table->unsignedInteger('max_sub_admins')->nullable()->after('allow_sub_admin_management');
                }
            });
        }

        if (Schema::hasTable('domains')) {
            Schema::table('domains', function (Blueprint $table) {
                if (! Schema::hasColumn('domains', 'dns_txt_record')) {
                    $table->string('dns_txt_record', 255)->nullable()->after('verification_token');
                }
            });
        }

        if (Schema::hasTable('company_users')) {
            Schema::table('company_users', function (Blueprint $table) {
                if (! Schema::hasColumn('company_users', 'must_reset_password')) {
                    $table->boolean('must_reset_password')->default(false)->after('is_active');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('company_users')) {
            Schema::table('company_users', function (Blueprint $table) {
                if (Schema::hasColumn('company_users', 'must_reset_password')) {
                    $table->dropColumn('must_reset_password');
                }
            });
        }

        if (Schema::hasTable('domains')) {
            Schema::table('domains', function (Blueprint $table) {
                if (Schema::hasColumn('domains', 'dns_txt_record')) {
                    $table->dropColumn('dns_txt_record');
                }
            });
        }

        if (Schema::hasTable('companies')) {
            Schema::table('companies', function (Blueprint $table) {
                foreach ([
                    'allow_subdomain_access',
                    'allow_company_admin_portal',
                    'allow_sub_admin_management',
                    'max_sub_admins',
                ] as $col) {
                    if (Schema::hasColumn('companies', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
