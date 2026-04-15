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
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            // Basic User Information
            $table->string('full_name');  // Full name of the user
            $table->string('email')->unique();  // Email address
            $table->timestamp('email_verified_at')->nullable();  // Email verification timestamp
            $table->string('password');  // Encrypted password

            // Government Staff Specific Information
            $table->string('staff_id')->unique();  // Unique staff ID (for government staff)
            $table->string('position')->nullable();  // Position within the department (e.g., "Accountant")
            $table->string('department')->nullable();  // Department of the staff (e.g., "Finance")
            $table->string('government_agency')->nullable();  // Name of the government agency (e.g., "Tanzania Broadcasting Corporation")
            $table->string('national_id')->nullable()->unique();  // National Identification Number (NIN) for Tanzanian citizens
            $table->string('office_location')->nullable();  // Office or station location (city/region)

            // Contact Details
            $table->string('phone_number')->nullable();  // Phone number of the staff
            $table->string('emergency_contact')->nullable();  // Emergency contact number

            // Employment Details
            $table->date('hire_date')->nullable();  // The date when the staff was hired
            $table->enum('employment_status', ['active', 'inactive', 'suspended'])->default('active');  // Employment status

            // JWT and Authentication Details
            $table->rememberToken();  // Token for "remember me" functionality
            $table->timestamps();  // Created at and updated at timestamps
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
