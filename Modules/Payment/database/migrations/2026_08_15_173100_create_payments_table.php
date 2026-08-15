<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // Gateway transaction id — unique when present so webhook retries stay idempotent.
            $table->string('transaction_id')->nullable()->unique();
            $table->string('status', 32)->default('pending');
            // Raw gateway payload for audit/debug; never expose to clients as-is.
            $table->json('gateway_response')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index(['order_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
