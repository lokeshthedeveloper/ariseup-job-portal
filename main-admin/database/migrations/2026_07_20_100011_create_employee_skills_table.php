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
        Schema::create('employee_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->foreignId('skill_id')->nullable()->constrained('skills')->onDelete('set null');
            $table->string('skill_name')->comment('Skill name stored directly for fast retrieval and support for unmapped custom skills');
            $table->string('version', 30)->nullable();
            $table->unsignedTinyInteger('experience_years')->default(0);
            $table->unsignedSmallInteger('experience_months')->default(0);
            $table->smallInteger('last_used_year')->nullable();
            $table->timestamps();

            $table->index('employee_id');
            $table->index('skill_id');
            $table->index('skill_name');
            $table->index(['employee_id', 'skill_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_skills');
    }
};
