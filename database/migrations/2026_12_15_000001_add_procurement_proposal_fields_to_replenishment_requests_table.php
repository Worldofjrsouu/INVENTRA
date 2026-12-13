<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('replenishment_requests')) {
            return;
        }

        // Widen status column to safely accommodate 'pending_procurement' and 'pending_admin'
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE replenishment_requests MODIFY COLUMN status VARCHAR(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_procurement'");
        } else {
            Schema::table('replenishment_requests', function (Blueprint $table) {
                $table->string('status', 30)->default('pending_procurement')->change();
            });
        }

        Schema::table('replenishment_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('replenishment_requests', 'proposed_supplier_id')) {
                $table->foreignId('proposed_supplier_id')
                    ->nullable()
                    ->after('quantity')
                    ->constrained('suppliers')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('replenishment_requests', 'proposed_quantity')) {
                $table->unsignedInteger('proposed_quantity')
                    ->nullable()
                    ->after('proposed_supplier_id');
            }
            if (!Schema::hasColumn('replenishment_requests', 'proposed_delivery_date')) {
                $table->date('proposed_delivery_date')
                    ->nullable()
                    ->after('proposed_quantity');
            }
            if (!Schema::hasColumn('replenishment_requests', 'procurement_notes')) {
                $table->text('procurement_notes')
                    ->nullable()
                    ->after('proposed_delivery_date');
            }
            if (!Schema::hasColumn('replenishment_requests', 'prepared_by')) {
                $table->foreignId('prepared_by')
                    ->nullable()
                    ->after('procurement_notes')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('replenishment_requests', 'prepared_at')) {
                $table->timestamp('prepared_at')
                    ->nullable()
                    ->after('prepared_by');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('replenishment_requests')) {
            return;
        }

        Schema::table('replenishment_requests', function (Blueprint $table) {
            if (Schema::hasColumn('replenishment_requests', 'prepared_by')) {
                $table->dropForeign(['prepared_by']);
            }
            if (Schema::hasColumn('replenishment_requests', 'proposed_supplier_id')) {
                $table->dropForeign(['proposed_supplier_id']);
            }

            $dropCols = array_values(array_filter([
                'proposed_supplier_id',
                'proposed_quantity',
                'proposed_delivery_date',
                'procurement_notes',
                'prepared_by',
                'prepared_at',
            ], fn ($col) => Schema::hasColumn('replenishment_requests', $col)));

            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
