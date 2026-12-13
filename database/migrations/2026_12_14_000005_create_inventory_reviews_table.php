<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('inventory_reviews')) {
            Schema::create('inventory_reviews', function (Blueprint $table) {
                $table->id();
                $table->date('review_date');
                $table->foreignId('reviewed_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->foreignId('product_id')
                    ->constrained('products')
                    ->restrictOnDelete();
                $table->unsignedInteger('system_quantity');
                $table->unsignedInteger('physical_quantity');
                $table->integer('variance');
                $table->foreignId('inventory_transaction_id')
                    ->nullable()
                    ->constrained('inventory_transactions')
                    ->nullOnDelete();
                $table->string('status', 20);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['product_id', 'review_date'], 'inv_rev_prod_date_idx');
                $table->index(['review_date', 'status'], 'inv_rev_date_status_idx');
                $table->index(['reviewed_by', 'review_date'], 'inv_rev_user_date_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_reviews');
    }
};
