<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            if (! Schema::hasColumn('admins', 'layout_preference')) {
                $table->string('layout_preference', 20)->default('vertical')->after('is_active');
            }
            if (! Schema::hasColumn('admins', 'sidebar_collapsed')) {
                $table->boolean('sidebar_collapsed')->default(false)->after('layout_preference');
            }
        });
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            if (Schema::hasColumn('admins', 'sidebar_collapsed')) {
                $table->dropColumn('sidebar_collapsed');
            }
            if (Schema::hasColumn('admins', 'layout_preference')) {
                $table->dropColumn('layout_preference');
            }
        });
    }
};
