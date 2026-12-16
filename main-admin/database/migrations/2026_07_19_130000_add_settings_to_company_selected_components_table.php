<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('company_selected_components', function (Blueprint $table) {
            if (! Schema::hasColumn('company_selected_components', 'settings')) {
                $table->json('settings')->nullable()->after('component_path');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_selected_components', function (Blueprint $table) {
            if (Schema::hasColumn('company_selected_components', 'settings')) {
                $table->dropColumn('settings');
            }
        });
    }
};
