<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE companies DROP CONSTRAINT IF EXISTS companies_company_type_check');
        }

        Schema::table('companies', function (Blueprint $table) {
            $table->string('company_type', 40)->default('company')->change();
        });

        Schema::table('employers', function (Blueprint $table) {
            $table->string('company_type', 40)->default('company')->change();
        });
    }

    public function down(): void
    {
        Schema::table('employers', function (Blueprint $table) {
            $table->string('company_type', 20)->default('company')->change();
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->string('company_type', 20)->default('company')->change();
        });
    }
};
