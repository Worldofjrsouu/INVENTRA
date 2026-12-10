<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('supplier_deliveries') && !Schema::hasColumn('supplier_deliveries', 'replenishment_request_id')) {
            Schema::table('supplier_deliveries', function (Blueprint $table) {
                $table->foreignId('replenishment_request_id')
                    ->nullable()
                    ->after('product_id')
                    ->constrained('replenishment_requests')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('supplier_deliveries') && Schema::hasColumn('supplier_deliveries', 'replenishment_request_id')) {
            Schema::table('supplier_deliveries', function (Blueprint $table) {
                $table->dropConstrainedForeignId('replenishment_request_id');
            });
        }
    }
};
