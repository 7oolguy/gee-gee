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
        if (Schema::hasColumn('sells', 'item_id')) {
            return;
        }

        Schema::table('sells', function (Blueprint $table) {
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_value', 10, 2);
            $table->decimal('shipping_cost', 10, 2)->default('0.00');
            $table->decimal('discount', 12, 2)->default('0.00');
            $table->decimal('total_value', 12, 2);
            $table->date('sold_at')->index();
            $table->string('customer_name')->nullable();
            $table->text('notes')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sells', function (Blueprint $table) {
            $table->dropConstrainedForeignId('item_id');
            $table->dropIndex(['sold_at']);
            $table->dropColumn([
                'quantity',
                'unit_value',
                'shipping_cost',
                'discount',
                'total_value',
                'sold_at',
                'customer_name',
                'notes',
            ]);
        });
    }
};
