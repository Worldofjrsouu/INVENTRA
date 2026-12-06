<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gym_settings') && ! Schema::hasColumn('gym_settings', 'updated_by')) {
            Schema::table('gym_settings', function (Blueprint $table) {
                $table->foreignId('updated_by')
                    ->nullable()
                    ->after('address')
                    ->constrained('users')
                    ->nullOnDelete();
            });

            $adminId = DB::table('users')
                ->where('role', 'admin')
                ->orderBy('id')
                ->value('id');

            if ($adminId) {
                DB::table('gym_settings')
                    ->whereNull('updated_by')
                    ->update(['updated_by' => $adminId]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('gym_settings') && Schema::hasColumn('gym_settings', 'updated_by')) {
            Schema::table('gym_settings', function (Blueprint $table) {
                $table->dropForeign(['updated_by']);
                $table->dropColumn('updated_by');
            });
        }
    }
};
