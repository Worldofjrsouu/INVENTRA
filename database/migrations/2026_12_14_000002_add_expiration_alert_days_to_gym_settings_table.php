<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gym_settings') && !Schema::hasColumn('gym_settings', 'expiration_alert_days')) {
            Schema::table('gym_settings', function (Blueprint $table) {
                $table->unsignedSmallInteger('expiration_alert_days')->default(60)->after('address');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('gym_settings') && Schema::hasColumn('gym_settings', 'expiration_alert_days')) {
            Schema::table('gym_settings', function (Blueprint $table) {
                $table->dropColumn('expiration_alert_days');
            });
        }
    }
};
