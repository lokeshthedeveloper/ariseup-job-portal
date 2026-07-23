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
        Schema::create('employee_languages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->foreignId('language_id')->nullable()->constrained('languages')->onDelete('set null');
            $table->string('language_name');
            $table->string('proficiency', 50)->default('Proficient');
            $table->boolean('can_read')->default(true);
            $table->boolean('can_write')->default(true);
            $table->boolean('can_speak')->default(true);
            $table->timestamps();

            $table->index('employee_id');
            $table->index('language_id');
            $table->index(['employee_id', 'language_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_languages');
    }
};
