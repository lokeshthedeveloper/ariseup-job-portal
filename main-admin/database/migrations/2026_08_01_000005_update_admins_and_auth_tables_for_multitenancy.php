<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('phone', 20)->nullable()->after('email');
            $table->boolean('is_super_admin')->default(false)->after('password');
            $table->boolean('is_active')->default(true)->after('is_super_admin');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->softDeletes();
        });

        // Existing seeded admin accounts keep full root super-admin privileges.
        DB::table('admins')->update(['is_super_admin' => true, 'is_active' => true]);

        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('tokenable_id')->constrained('companies')->nullOnDelete();
            $table->unsignedBigInteger('employee_profile_id')->nullable()->after('company_id');
            $table->index(['company_id', 'tokenable_type']);
            $table->index('employee_profile_id');
        });

        Schema::table('employers', function (Blueprint $table) {
            $table->dropUnique(['email']);

            $table->string('company_type', 20)->default('company')->after('fullname');
            $table->string('logo')->nullable()->after('company_type');
            $table->foreignId('industry_id')->nullable()->after('logo')->constrained('industries')->nullOnDelete();
            $table->foreignId('country_id')->nullable()->after('industry_id')->constrained('countries')->nullOnDelete();
            $table->foreignId('state_id')->nullable()->after('country_id')->constrained('states')->nullOnDelete();
            $table->foreignId('district_id')->nullable()->after('state_id')->constrained('districts')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->after('district_id')->constrained('cities')->nullOnDelete();
            $table->text('address')->nullable()->after('city_id');
            $table->json('social_media_links')->nullable()->after('address');
            $table->timestamp('terms_accepted_at')->nullable()->after('social_media_links');
            $table->timestamp('email_verified_at')->nullable()->after('terms_accepted_at');
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
            $table->boolean('is_verified')->default(false)->after('phone_verified_at');
            $table->boolean('is_active')->default(true)->after('is_verified');
            $table->foreignId('parent_employer_id')->nullable()->after('company_id')->constrained('employers')->nullOnDelete();
            $table->softDeletes();

            $table->unique(['company_id', 'email'], 'employers_company_email_unique');
            $table->index('mobile_number');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->nullable()->change();
            $table->string('first_name')->nullable()->after('fullname');
            $table->string('last_name')->nullable()->after('first_name');
            $table->timestamp('email_verified_at')->nullable()->after('mobile_number');
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
            $table->timestamp('terms_accepted_at')->nullable()->after('phone_verified_at');
            $table->boolean('is_active')->default(true)->after('terms_accepted_at');
            $table->boolean('is_premium')->default(false)->after('is_active');
            $table->softDeletes();

            $table->index('mobile_number');
        });

        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->index('employee_id', 'employee_profiles_employee_id_idx');
            $table->dropUnique(['employee_id']);

            $table->foreignId('account_employee_id')->nullable()->after('employee_id')->constrained('employees')->nullOnDelete();
            $table->foreignId('company_id')->nullable()->after('account_employee_id')->constrained('companies')->nullOnDelete();
            $table->foreignId('state_id')->nullable()->after('mail_city')->constrained('states')->nullOnDelete();
            $table->foreignId('district_id')->nullable()->after('state_id')->constrained('districts')->nullOnDelete();
            $table->text('address_line')->nullable()->after('contact_address');
            $table->string('resume_file_path')->nullable()->after('resume_file_format');
            $table->json('parsed_resume_data')->nullable()->after('resume_file_path');
            $table->unsignedTinyInteger('profile_completion_score')->default(0)->after('is_active');
            $table->unsignedTinyInteger('resume_strength_score')->default(0)->after('profile_completion_score');
            $table->string('public_slug', 120)->nullable()->after('resume_strength_score');
            $table->boolean('is_public_profile')->default(false)->after('public_slug');
            $table->string('profile_visibility', 20)->default('public')->after('is_public_profile');
            $table->string('public_layout', 30)->default('classic')->after('profile_visibility');
            $table->json('public_privacy_settings')->nullable()->after('public_layout');
            $table->string('availability_status', 50)->nullable()->after('work_status');
            $table->string('qr_code_token', 64)->nullable()->after('public_privacy_settings');

            $table->index(['account_employee_id', 'company_id']);
            $table->index('public_slug');
        });

        Schema::table('company_employee', function (Blueprint $table) {
            $table->dropUnique('unique_company_employee');

            $table->foreignId('employer_id')->nullable()->after('employee_id')->constrained('employers')->nullOnDelete();
            $table->foreignId('employee_profile_id')->nullable()->after('employer_id')->constrained('employee_profiles')->nullOnDelete();
            $table->string('employee_code', 60)->nullable()->after('employee_profile_id');
            $table->string('public_slug', 120)->nullable()->after('employee_code');
            $table->string('profile_visibility', 20)->default('public')->after('public_slug');
            $table->timestamp('terms_accepted_at')->nullable()->after('status');
            $table->boolean('share_profile_consent')->default(true)->after('terms_accepted_at');
            $table->timestamp('joined_at')->nullable()->after('share_profile_consent');

            $table->unique(['company_id', 'public_slug'], 'company_employee_public_slug_unique');
            $table->unique(['company_id', 'employee_id', 'employee_profile_id'], 'company_employee_membership_unique');
        });

        Schema::table('social_accounts', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->nullOnDelete();
            $table->string('authenticatable_type')->nullable()->after('user_id');
            $table->unsignedBigInteger('authenticatable_id')->nullable()->after('authenticatable_type');

            $table->index(['authenticatable_type', 'authenticatable_id'], 'social_accounts_authenticatable_idx');
            $table->index('company_id');
        });
    }

    public function down(): void
    {
        Schema::table('social_accounts', function (Blueprint $table) {
            $table->dropIndex(['company_id']);
            $table->dropIndex('social_accounts_authenticatable_idx');
            $table->dropForeign(['company_id']);
            $table->dropColumn(['company_id', 'authenticatable_type', 'authenticatable_id']);
        });

        Schema::table('company_employee', function (Blueprint $table) {
            $table->dropUnique('company_employee_membership_unique');
            $table->dropUnique('company_employee_public_slug_unique');
            $table->dropForeign(['employer_id']);
            $table->dropForeign(['employee_profile_id']);
            $table->dropColumn([
                'employer_id',
                'employee_profile_id',
                'employee_code',
                'public_slug',
                'profile_visibility',
                'terms_accepted_at',
                'share_profile_consent',
                'joined_at',
            ]);
            $table->unique(['company_id', 'employee_id'], 'unique_company_employee');
        });

        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->dropIndex(['public_slug']);
            $table->dropIndex(['account_employee_id', 'company_id']);
            $table->dropForeign(['account_employee_id']);
            $table->dropForeign(['company_id']);
            $table->dropForeign(['state_id']);
            $table->dropForeign(['district_id']);
            $table->dropColumn([
                'account_employee_id',
                'company_id',
                'state_id',
                'district_id',
                'address_line',
                'resume_file_path',
                'parsed_resume_data',
                'profile_completion_score',
                'resume_strength_score',
                'public_slug',
                'is_public_profile',
                'profile_visibility',
                'public_layout',
                'public_privacy_settings',
                'availability_status',
                'qr_code_token',
            ]);
            $table->unique('employee_id');
            $table->dropIndex('employee_profiles_employee_id_idx');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex(['mobile_number']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'first_name',
                'last_name',
                'email_verified_at',
                'phone_verified_at',
                'terms_accepted_at',
                'is_active',
                'is_premium',
            ]);
        });

        Schema::table('employers', function (Blueprint $table) {
            $table->dropIndex(['mobile_number']);
            $table->dropUnique('employers_company_email_unique');
            $table->dropSoftDeletes();
            $table->dropForeign(['parent_employer_id']);
            $table->dropForeign(['industry_id']);
            $table->dropForeign(['country_id']);
            $table->dropForeign(['state_id']);
            $table->dropForeign(['district_id']);
            $table->dropForeign(['city_id']);
            $table->dropColumn([
                'company_type',
                'logo',
                'industry_id',
                'country_id',
                'state_id',
                'district_id',
                'city_id',
                'address',
                'social_media_links',
                'terms_accepted_at',
                'email_verified_at',
                'phone_verified_at',
                'is_verified',
                'is_active',
                'parent_employer_id',
            ]);
            $table->unique('email');
        });

        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->dropIndex(['employee_profile_id']);
            $table->dropIndex(['company_id', 'tokenable_type']);
            $table->dropForeign(['company_id']);
            $table->dropColumn(['company_id', 'employee_profile_id']);
        });

        Schema::table('admins', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['username', 'phone', 'is_super_admin', 'is_active', 'last_login_at']);
        });
    }
};
