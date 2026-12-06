<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_authorization_codes')) {
            Schema::create('admin_authorization_codes', function (Blueprint $table) {
                $table->id();
                $table->string('code_hash', 64)->unique();
                $table->string('code_prefix', 16);
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->foreignId('used_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('expires_at');
                $table->timestamp('used_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();

                $table->index(['expires_at', 'used_at', 'revoked_at'], 'admin_auth_codes_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_authorization_codes');
    }
};
