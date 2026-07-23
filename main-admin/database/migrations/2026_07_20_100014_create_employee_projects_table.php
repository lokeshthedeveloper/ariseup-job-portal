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
        Schema::create('employee_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->foreignId('employment_id')->nullable()->constrained('employee_employments')->onDelete('set null');
            $table->string('project_title');
            $table->string('client_name')->nullable();
            $table->string('role')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedTinyInteger('team_size')->nullable();
            $table->text('project_details')->nullable();
            $table->text('technologies_used')->nullable();
            $table->string('project_url')->nullable();
            $table->boolean('is_onsite')->default(false);
            $table->timestamps();

            $table->index('employee_id');
            $table->index('employment_id');
            $table->index('project_title');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_projects');
    }
};
