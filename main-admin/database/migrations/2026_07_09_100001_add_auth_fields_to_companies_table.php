<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add authentication fields directly to the companies table so companies
 * can authenticate without a separate users record.
 *
 * Fields added   : contact_name, email, password, email_verified_at, remember_token
 * Fields reused  : phone, phone_verified_at  (already exist)
 * Fields dropped : user_id FK (companies no longer belong to users)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            // Auth / contact fields (added after 'id')
            $table->string('contact_name')->nullable()->after('id');
            $table->string('email')->nullable()->unique()->after('contact_name');
            $table->string('password')->nullable()->after('email');
            $table->timestamp('email_verified_at')->nullable()->after('password');
            $table->rememberToken()->after('email_verified_at');

            // Drop the user_id FK – companies are now standalone authenticatables
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['contact_name', 'email', 'password', 'email_verified_at', 'remember_token']);
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->onDelete('cascade');
        });
    }
};
