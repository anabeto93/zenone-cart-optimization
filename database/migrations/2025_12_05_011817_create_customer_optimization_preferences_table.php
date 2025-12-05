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
        Schema::create('customer_optimization_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('preferred_mode')->default('balanced');
            $table->boolean('include_similar')->default(true);
            $table->decimal('price_weight', 3, 2)->default(0.40);
            $table->decimal('delivery_weight', 3, 2)->default(0.30);
            $table->decimal('stock_weight', 3, 2)->default(0.20);
            $table->decimal('match_weight', 3, 2)->default(0.10);
            $table->timestamps();

            $table->unique('customer_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_optimization_preferences');
    }
};
