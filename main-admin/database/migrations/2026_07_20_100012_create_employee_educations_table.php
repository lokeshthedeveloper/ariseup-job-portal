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
        Schema::create('employee_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->foreignId('education_id')->nullable()->constrained('educations')->onDelete('set null');
            $table->foreignId('course_id')->nullable()->constrained('courses')->onDelete('set null');
            $table->string('course_name')->nullable();
            $table->foreignId('specialization_id')->nullable()->constrained('specializations')->onDelete('set null');
            $table->string('specialization_name')->nullable();
            $table->foreignId('university_id')->nullable()->constrained('universities')->onDelete('set null');
            $table->string('institute_name')->nullable();
            $table->enum('course_type', ['Full Time', 'Part Time', 'Correspondence/Distance'])->default('Full Time');
            $table->smallInteger('start_year')->nullable();
            $table->smallInteger('completion_year')->nullable();
            $table->decimal('marks_percentage', 5, 2)->nullable();
            $table->string('grade', 50)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->index('employee_id');
            $table->index('education_id');
            $table->index('course_id');
            $table->index(['employee_id', 'course_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_educations');
    }
};
