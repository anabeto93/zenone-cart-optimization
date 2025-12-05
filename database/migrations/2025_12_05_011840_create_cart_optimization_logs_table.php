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
        Schema::create('cart_optimization_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('mode');
            $table->decimal('original_total', 12, 2);
            $table->decimal('optimized_total', 12, 2);
            $table->decimal('total_savings', 12, 2);
            $table->integer('items_analyzed')->default(0);
            $table->integer('items_optimized')->default(0);
            $table->json('optimization_data')->nullable();
            $table->boolean('applied')->default(false);
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index(['cart_id', 'created_at']);
            $table->index('customer_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cart_optimization_logs');
    }
};
