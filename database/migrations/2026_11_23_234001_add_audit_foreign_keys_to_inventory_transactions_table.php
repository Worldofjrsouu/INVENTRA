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
        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('product_id')
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('supplier_id')
                ->nullable()
                ->after('user_id')
                ->constrained('suppliers')
                ->nullOnDelete();

            $table->foreignId('sale_id')
                ->nullable()
                ->after('supplier_id')
                ->constrained('sales')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['supplier_id']);
            $table->dropForeign(['sale_id']);
            $table->dropColumn(['user_id', 'supplier_id', 'sale_id']);
        });
    }
};
