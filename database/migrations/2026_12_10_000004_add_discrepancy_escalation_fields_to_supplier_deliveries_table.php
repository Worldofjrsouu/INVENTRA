<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('supplier_deliveries')) {
            Schema::table('supplier_deliveries', function (Blueprint $table) {
                if (!Schema::hasColumn('supplier_deliveries', 'discrepancy_status')) {
                    $table->string('discrepancy_status', 20)->default('none')->after('discrepancy_notes');
                    $table->index('discrepancy_status');
                }
                if (!Schema::hasColumn('supplier_deliveries', 'discrepancy_resolved_by')) {
                    $table->foreignId('discrepancy_resolved_by')
                        ->nullable()
                        ->after('discrepancy_status')
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('supplier_deliveries', 'discrepancy_resolved_at')) {
                    $table->timestamp('discrepancy_resolved_at')->nullable()->after('discrepancy_resolved_by');
                }
                if (!Schema::hasColumn('supplier_deliveries', 'discrepancy_resolution_notes')) {
                    $table->text('discrepancy_resolution_notes')->nullable()->after('discrepancy_resolved_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('supplier_deliveries')) {
            Schema::table('supplier_deliveries', function (Blueprint $table) {
                if (Schema::hasColumn('supplier_deliveries', 'discrepancy_resolution_notes')) {
                    $table->dropColumn('discrepancy_resolution_notes');
                }
                if (Schema::hasColumn('supplier_deliveries', 'discrepancy_resolved_at')) {
                    $table->dropColumn('discrepancy_resolved_at');
                }
                if (Schema::hasColumn('supplier_deliveries', 'discrepancy_resolved_by')) {
                    $table->dropConstrainedForeignId('discrepancy_resolved_by');
                }
                if (Schema::hasColumn('supplier_deliveries', 'discrepancy_status')) {
                    $table->dropIndex(['discrepancy_status']);
                    $table->dropColumn('discrepancy_status');
                }
            });
        }
    }
};
