<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_settings')) {
            return;
        }

        Schema::table('tenant_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('tenant_settings', 'logo_size')) {
                $table->string('logo_size', 20)->default('medium')->after('favicon_path');
            }
            if (! Schema::hasColumn('tenant_settings', 'home_banner_image')) {
                $table->string('home_banner_image', 500)->nullable()->after('logo_size');
            }
            if (! Schema::hasColumn('tenant_settings', 'home_banner_pattern')) {
                $table->string('home_banner_pattern', 60)->default('auto')->after('home_banner_image');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tenant_settings')) {
            return;
        }

        Schema::table('tenant_settings', function (Blueprint $table) {
            $drop = [];
            foreach (['logo_size', 'home_banner_image', 'home_banner_pattern'] as $col) {
                if (Schema::hasColumn('tenant_settings', $col)) {
                    $drop[] = $col;
                }
            }
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
