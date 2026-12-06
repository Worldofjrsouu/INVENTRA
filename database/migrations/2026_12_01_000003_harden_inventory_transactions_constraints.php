<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('inventory_transactions')) {
            Schema::table('inventory_transactions', function (Blueprint $table) {
                $table->dropForeign(['product_id']);
            });

            Schema::table('inventory_transactions', function (Blueprint $table) {
                $table->foreign('product_id')
                    ->references('id')
                    ->on('products')
                    ->restrictOnDelete();

                $table->index(['product_id', 'created_at'], 'inv_tx_product_created_idx');
                $table->index(['transaction_type', 'created_at'], 'inv_tx_type_created_idx');
            });

            if (DB::getDriverName() === 'mysql') {
                DB::statement('ALTER TABLE inventory_transactions ADD CONSTRAINT inv_tx_quantity_positive CHECK (quantity > 0)');
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('inventory_transactions')) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement('ALTER TABLE inventory_transactions DROP CHECK inv_tx_quantity_positive');
            }

            Schema::table('inventory_transactions', function (Blueprint $table) {
                $table->dropIndex('inv_tx_product_created_idx');
                $table->dropIndex('inv_tx_type_created_idx');
                $table->dropForeign(['product_id']);
            });

            Schema::table('inventory_transactions', function (Blueprint $table) {
                $table->foreign('product_id')
                    ->references('id')
                    ->on('products')
                    ->cascadeOnDelete();
            });
        }
    }
};
