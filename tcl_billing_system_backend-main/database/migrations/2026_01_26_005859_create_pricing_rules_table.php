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
        Schema::create('pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_category_id')->constrained()->onDelete('cascade');
            $table->enum('model', ['subscription', 'ppv', 'advert']);
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('TZS');
            $table->integer('duration_minutes')->nullable();
            $table->integer('duration_days')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pricing_rules');
    }
};
