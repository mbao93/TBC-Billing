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
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Human-readable name (e.g., "Create User")
            $table->string('slug')->unique(); // Unique identifier (e.g., "users.create")
            $table->string('module')->nullable(); // Module/feature this permission belongs to (e.g., "users", "roles", "finance")
            $table->text('description')->nullable(); // Description of what this permission allows
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
