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
                if (! Schema::hasColumn('companies', 'allow_candidate_export')) {
                    $table->boolean('allow_candidate_export')->default(true)->after('candidate_privacy_mode');
                }
                if (! Schema::hasColumn('companies', 'mask_exported_contacts')) {
                    $table->boolean('mask_exported_contacts')->default(true)->after('allow_candidate_export');
                }
                if (! Schema::hasColumn('companies', 'max_monthly_exports')) {
                    $table->unsignedInteger('max_monthly_exports')->nullable()->after('mask_exported_contacts');
                }
            });
        }

        if (! Schema::hasTable('gmail_connections')) {
            Schema::create('gmail_connections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->string('connected_by_type', 80)->nullable();
                $table->unsignedBigInteger('connected_by_id')->nullable();
                $table->string('google_email', 190);
                $table->text('access_token_encrypted');
                $table->text('refresh_token_encrypted')->nullable();
                $table->timestamp('token_expires_at')->nullable();
                $table->json('scopes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamp('revoked_at')->nullable();
                $table->timestamp('last_synced_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'is_active'], 'gmail_connections_comp_active_idx');
            });
        }

        if (! Schema::hasTable('import_batches')) {
            Schema::create('import_batches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->uuid('batch_uuid')->unique();
                $table->string('source', 20); // gmail | csv | xlsx
                $table->string('initiator_type', 80)->nullable();
                $table->unsignedBigInteger('initiator_id')->nullable();
                $table->foreignId('gmail_connection_id')->nullable()->constrained('gmail_connections')->nullOnDelete();
                $table->string('file_path', 255)->nullable();
                $table->string('original_filename', 190)->nullable();
                $table->json('filters')->nullable();
                $table->string('status', 30)->default('previewed'); // previewed | queued | processing | completed | failed
                $table->unsignedInteger('total_checked')->default(0);
                $table->unsignedInteger('eligible_count')->default(0);
                $table->unsignedInteger('imported_count')->default(0);
                $table->unsignedInteger('duplicate_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->text('error_summary')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'source', 'status'], 'import_batches_comp_src_status_idx');
            });
        }

        if (! Schema::hasTable('import_items')) {
            Schema::create('import_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('import_batch_id')->constrained('import_batches')->cascadeOnDelete();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->unsignedInteger('row_number')->default(1);
                $table->string('external_ref', 190)->nullable();
                $table->string('candidate_name', 180)->nullable();
                $table->string('candidate_email', 190)->nullable();
                $table->string('candidate_phone', 40)->nullable();
                $table->unsignedInteger('experience_years')->nullable();
                $table->text('skills_text')->nullable();
                $table->string('location_text', 190)->nullable();
                $table->string('headline', 220)->nullable();
                $table->string('resume_filename', 220)->nullable();
                $table->string('resume_storage_path', 255)->nullable();
                $table->json('parsed_payload')->nullable();
                $table->string('status', 25)->default('preview'); // preview | queued | skipped | imported | duplicate | failed
                $table->boolean('is_duplicate')->default(false);
                $table->text('error_message')->nullable();
                $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
                $table->unsignedInteger('retry_count')->default(0);
                $table->timestamps();

                $table->index(['import_batch_id', 'status'], 'import_items_batch_status_idx');
                $table->index(['company_id', 'external_ref'], 'import_items_comp_ext_ref_idx');
            });
        }

        if (! Schema::hasTable('export_logs')) {
            Schema::create('export_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->string('actor_type', 80);
                $table->unsignedBigInteger('actor_id');
                $table->string('actor_name', 160)->nullable();
                $table->string('format', 15)->default('csv'); // csv | xlsx
                $table->unsignedInteger('record_count')->default(0);
                $table->json('filters')->nullable();
                $table->boolean('field_masked')->default(true);
                $table->string('status', 25)->default('queued'); // queued | processing | completed | failed
                $table->string('file_path', 255)->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'created_at'], 'export_logs_comp_created_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('export_logs');
        Schema::dropIfExists('import_items');
        Schema::dropIfExists('import_batches');
        Schema::dropIfExists('gmail_connections');

        if (Schema::hasTable('companies')) {
            Schema::table('companies', function (Blueprint $table) {
                foreach (['allow_candidate_export', 'mask_exported_contacts', 'max_monthly_exports'] as $col) {
                    if (Schema::hasColumn('companies', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
