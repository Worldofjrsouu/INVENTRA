<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Safely decommission the sales subsystem for pure Inventory Management:
     * 1. Drop the foreign key and column 'sale_id' from 'inventory_transactions'
     * 2. Drop the child table 'sale_details'
     * 3. Drop the parent table 'sales'
     */
    public function up(): void
    {
        // 1. Decouple inventory_transactions from sales by dropping FK constraint and column
        if (Schema::hasTable('inventory_transactions') && Schema::hasColumn('inventory_transactions', 'sale_id')) {
            Schema::table('inventory_transactions', function (Blueprint $table) {
                $table->dropForeign(['sale_id']);
                $table->dropColumn('sale_id');
            });
        }

        // 2. Drop sale_details table (child of sales and products)
        Schema::dropIfExists('sale_details');

        // 3. Drop sales table (parent of sale_details)
        Schema::dropIfExists('sales');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Re-create sales table
        if (!Schema::hasTable('sales')) {
            Schema::create('sales', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('customer_name')->nullable();
                $table->decimal('total_amount', 10, 2)->default(0);
                $table->string('payment_method')->default('cash');
                $table->dateTime('sale_date');
                $table->timestamps();
            });
        }

        // 2. Re-create sale_details table
        if (!Schema::hasTable('sale_details')) {
            Schema::create('sale_details', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
                $table->integer('quantity');
                $table->decimal('unit_price', 10, 2);
                $table->decimal('subtotal', 10, 2);
                $table->timestamps();
            });
        }

        // 3. Re-add sale_id to inventory_transactions table
        if (Schema::hasTable('inventory_transactions') && !Schema::hasColumn('inventory_transactions', 'sale_id')) {
            Schema::table('inventory_transactions', function (Blueprint $table) {
                $table->foreignId('sale_id')
                    ->nullable()
                    ->after('supplier_id')
                    ->constrained('sales')
                    ->nullOnDelete();
            });
        }
    }
};
