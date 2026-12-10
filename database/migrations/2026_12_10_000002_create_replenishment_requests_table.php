<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('replenishment_requests')) {
            Schema::create('replenishment_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
                $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
                $table->unsignedInteger('quantity');
                $table->string('priority', 20)->default('normal');
                $table->text('reason');
                $table->string('status', 20)->default('pending');
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('decision_notes')->nullable();
                $table->timestamps();

                $table->index(['status', 'priority']);
                $table->index(['requested_by', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('replenishment_requests');
    }
};
