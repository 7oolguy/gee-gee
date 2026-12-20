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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->unique()->constrained('items')->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('sale_price', 10, 2);
            $table->decimal('packaging_cost', 10, 2)->default('0.00');
            $table->decimal('shipping_cost', 10, 2)->default('0.00');
            $table->decimal('other_cost', 10, 2)->default('0.00');
            $table->decimal('fee_percent', 5, 2)->default('0.00');
            $table->decimal('target_margin', 5, 2)->default('30.00');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
