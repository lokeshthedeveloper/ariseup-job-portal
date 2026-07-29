<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->nullOnDelete();
            $table->foreignId('employer_id')->nullable()->constrained('employers')->nullOnDelete();
            $table->string('fullname');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('mobile_number', 20);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
