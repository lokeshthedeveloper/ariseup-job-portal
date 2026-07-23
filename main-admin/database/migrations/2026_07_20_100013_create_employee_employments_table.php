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
        Schema::create('employee_employments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->string('organization_name');
            $table->string('organization_id', 100)->nullable();
            $table->foreignId('designation_id')->nullable()->constrained('job_titles')->onDelete('set null');
            $table->string('designation_name');
            $table->enum('employment_type', ['current', 'previous', 'other'])->default('other');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedTinyInteger('experience_years')->default(0);
            $table->unsignedSmallInteger('experience_months')->default(0);
            $table->text('job_description')->nullable();
            $table->timestamps();

            $table->index('employee_id');
            $table->index('employment_type');
            $table->index('designation_name');
            $table->index('organization_name');
            $table->index(['employee_id', 'employment_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_employments');
    }
};
