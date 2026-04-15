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
        Schema::create('adverts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['video', 'still_picture']);
            $table->string('format')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->text('comment')->nullable();
            $table->enum('status', ['pending', 'active', 'rejected', 'expired'])->default('pending');
            $table->foreignId('pricing_rule_id')->constrained()->onDelete('restrict');
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('media_url')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('adverts');
    }
};
