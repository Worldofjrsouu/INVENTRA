<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'first_name')) {
                    $table->string('first_name', 100)->nullable()->after('name');
                }
                if (! Schema::hasColumn('users', 'middle_name')) {
                    $table->string('middle_name', 100)->nullable()->after('first_name');
                }
                if (! Schema::hasColumn('users', 'last_name')) {
                    $table->string('last_name', 100)->nullable()->after('middle_name');
                }
                if (! Schema::hasColumn('users', 'name_suffix')) {
                    $table->string('name_suffix', 20)->nullable()->after('last_name');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $cols = array_filter(
                    ['first_name', 'middle_name', 'last_name', 'name_suffix'],
                    fn ($col) => Schema::hasColumn('users', $col)
                );
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
