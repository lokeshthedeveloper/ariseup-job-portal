<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('domain')->unique();
            $table->string('type', 20)->default('subdomain')->comment('subdomain | custom_domain');
            $table->boolean('is_primary')->default(false);
            $table->string('dns_record_type', 10)->default('CNAME');
            $table->string('dns_target')->nullable();
            $table->string('verification_token', 64)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->string('ssl_status', 20)->default('pending')->comment('pending | provisioning | active | failed');
            $table->string('status', 20)->default('pending')->comment('pending | active | suspended');
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'is_primary']);
            $table->index(['domain', 'status']);
        });

        // Backfill domains for any existing companies with a subdomain set.
        $companies = DB::table('companies')->whereNotNull('subdomain')->get(['id', 'subdomain', 'is_active']);
        foreach ($companies as $company) {
            $host = strtolower(trim((string) $company->subdomain));
            if ($host === '' || DB::table('domains')->where('domain', $host)->exists()) {
                continue;
            }

            DB::table('domains')->insert([
                'company_id' => $company->id,
                'domain' => $host,
                'type' => 'subdomain',
                'is_primary' => true,
                'dns_record_type' => 'CNAME',
                'dns_target' => config('app.url'),
                'verification_token' => Str::random(32),
                'is_verified' => true,
                'verified_at' => now(),
                'ssl_status' => 'active',
                'status' => $company->is_active ? 'active' : 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('domains');
    }
};
