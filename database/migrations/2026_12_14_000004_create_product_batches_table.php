<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('product_batches')) {
            Schema::create('product_batches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')
                    ->constrained('products')
                    ->restrictOnDelete();
                $table->foreignId('supplier_id')
                    ->nullable()
                    ->constrained('suppliers')
                    ->nullOnDelete();
                $table->foreignId('supplier_delivery_id')
                    ->nullable()
                    ->constrained('supplier_deliveries')
                    ->nullOnDelete();
                $table->foreignId('inventory_transaction_id')
                    ->nullable()
                    ->constrained('inventory_transactions')
                    ->nullOnDelete();
                $table->string('batch_code', 64)->nullable();
                $table->unsignedInteger('quantity_received');
                $table->unsignedInteger('quantity_remaining');
                $table->date('expiration_date')->nullable();
                $table->timestamp('received_at')->useCurrent();
                $table->timestamps();

                $table->index(['product_id', 'quantity_remaining', 'expiration_date'], 'pb_prod_rem_exp_idx');
                $table->index(['expiration_date', 'quantity_remaining'], 'pb_exp_rem_idx');
                $table->index(['product_id', 'batch_code'], 'pb_prod_code_idx');
            });

            if (DB::getDriverName() === 'mysql') {
                DB::statement('ALTER TABLE product_batches ADD CONSTRAINT pb_qty_received_positive CHECK (quantity_received > 0)');
                DB::statement('ALTER TABLE product_batches ADD CONSTRAINT pb_qty_remaining_valid CHECK (quantity_remaining <= quantity_received)');
            }
        }

        // Safe, idempotent opening-balance backfill for existing products with stock_quantity > 0.
        // Zero-stock products receive no opening batch; existing product quantities & transactions are never modified.
        if (Schema::hasTable('products') && Schema::hasTable('product_batches')) {
            $stockedProducts = DB::table('products')
                ->where('stock_quantity', '>', 0)
                ->orderBy('id')
                ->get(['id', 'supplier_id', 'stock_quantity', 'expiration_date', 'created_at']);

            $now = now();
            foreach ($stockedProducts as $product) {
                $alreadyHasBatch = DB::table('product_batches')
                    ->where('product_id', $product->id)
                    ->exists();

                if ($alreadyHasBatch) {
                    continue;
                }

                DB::table('product_batches')->insert([
                    'product_id'               => $product->id,
                    'supplier_id'              => $product->supplier_id,
                    'supplier_delivery_id'     => null,
                    'inventory_transaction_id' => null,
                    'batch_code'               => 'OPENING-BALANCE',
                    'quantity_received'        => (int) $product->stock_quantity,
                    'quantity_remaining'       => (int) $product->stock_quantity,
                    'expiration_date'          => $product->expiration_date,
                    'received_at'              => $product->created_at ?? $now,
                    'created_at'               => $now,
                    'updated_at'               => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_batches');
    }
};
