<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('supplier_deliveries')) {
            Schema::create('supplier_deliveries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
                $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
                $table->unsignedInteger('expected_quantity');
                $table->date('expected_delivery_date');
                $table->string('supplier_reference', 100)->nullable();
                $table->string('status', 20)->default('pending');
                $table->text('notes')->nullable();
                $table->unsignedInteger('actual_received_quantity')->nullable();
                $table->text('discrepancy_notes')->nullable();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('received_at')->nullable();
                $table->foreignId('inventory_transaction_id')->nullable()->constrained('inventory_transactions')->nullOnDelete();
                $table->timestamps();

                $table->index(['status', 'expected_delivery_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_deliveries');
    }
};
