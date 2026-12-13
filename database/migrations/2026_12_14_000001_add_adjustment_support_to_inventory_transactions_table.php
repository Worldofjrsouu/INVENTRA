<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('inventory_transactions')) {
            return;
        }

        // Extend transaction_type to support distinct 'adjustment' entries while preserving all historical rows
        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE inventory_transactions MODIFY COLUMN transaction_type ENUM('stock_in','stock_out','adjustment') COLLATE utf8mb4_unicode_ci NOT NULL"
            );
        } else {
            Schema::table('inventory_transactions', function (Blueprint $table) {
                $table->string('transaction_type', 20)->change();
            });
        }

        Schema::table('inventory_transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_transactions', 'quantity_before')) {
                $table->unsignedInteger('quantity_before')->nullable()->after('quantity');
            }
            if (!Schema::hasColumn('inventory_transactions', 'quantity_after')) {
                $table->unsignedInteger('quantity_after')->nullable()->after('quantity_before');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('inventory_transactions')) {
            return;
        }

        Schema::table('inventory_transactions', function (Blueprint $table) {
            if (Schema::hasColumn('inventory_transactions', 'quantity_after')) {
                $table->dropColumn('quantity_after');
            }
            if (Schema::hasColumn('inventory_transactions', 'quantity_before')) {
                $table->dropColumn('quantity_before');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            $hasAdjustments = DB::table('inventory_transactions')
                ->where('transaction_type', 'adjustment')
                ->exists();

            if (!$hasAdjustments) {
                DB::statement(
                    "ALTER TABLE inventory_transactions MODIFY COLUMN transaction_type ENUM('stock_in','stock_out') COLLATE utf8mb4_unicode_ci NOT NULL"
                );
            }
        }
    }
};
