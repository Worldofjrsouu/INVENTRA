<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('products')) {
            return;
        }

        if (!Schema::hasColumn('products', 'active_identity_key')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('active_identity_key', 64)->nullable()->after('supplier_id');
            });

            // Backfill active (non-archived) products only; archived duplicates remain NULL so historical records are preserved.
            $activeProducts = DB::table('products')
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->get(['id', 'product_name', 'brand', 'category_id', 'supplier_id']);

            $seenKeys = [];
            foreach ($activeProducts as $row) {
                $key = hash('sha256', json_encode([
                    mb_strtolower(trim((string) $row->product_name)),
                    mb_strtolower(trim((string) ($row->brand ?? ''))),
                    (int) $row->category_id,
                    $row->supplier_id !== null ? (int) $row->supplier_id : null,
                ]));

                if (isset($seenKeys[$key])) {
                    throw new RuntimeException(
                        "Cannot add unique product identity constraint: active product IDs {$seenKeys[$key]} and {$row->id} share the same normalized identity."
                    );
                }

                $seenKeys[$key] = $row->id;
                DB::table('products')
                    ->where('id', $row->id)
                    ->update(['active_identity_key' => $key]);
            }

            Schema::table('products', function (Blueprint $table) {
                $table->unique('active_identity_key', 'products_active_identity_key_unique');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'active_identity_key')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropUnique('products_active_identity_key_unique');
                $table->dropColumn('active_identity_key');
            });
        }
    }
};
