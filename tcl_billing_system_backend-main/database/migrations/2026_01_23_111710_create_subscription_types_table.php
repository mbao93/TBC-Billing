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
        Schema::create('subscription_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // e.g., "Basic", "Premium", "Enterprise"
            $table->string('slug')->unique(); // e.g., "basic", "premium", "enterprise"
            $table->text('description')->nullable(); // Description of the subscription type
            $table->decimal('price', 10, 2)->default(0); // Price per billing cycle
            $table->string('billing_cycle')->default('monthly'); // weekly, monthly, yearly (BRD)
            $table->integer('duration_days')->nullable(); // Duration in days (null for unlimited)
            $table->json('features')->nullable(); // Array of features included
            $table->integer('max_users')->nullable(); // Maximum number of users allowed
            $table->integer('max_properties')->nullable(); // Maximum number of properties
            $table->boolean('is_active')->default(true); // Whether this subscription type is active
            $table->integer('sort_order')->default(0); // For ordering display
            $table->timestamps();
            $table->softDeletes(); // Soft delete support
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_types');
    }
};
