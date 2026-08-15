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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            // Snapshot of product price at checkout time (not a live join to products.price).
            $table->decimal('amount', 12, 2);
            // Order lifecycle (fulfillment of the purchase request).
            $table->string('status', 32)->default('pending');
            // Payment lifecycle kept separate so gateway state can diverge from order state.
            $table->string('payment_status', 32)->default('pending');
            // Delivery lifecycle kept separate (async after payment).
            $table->string('delivery_status', 32)->default('pending');
            // Client-supplied key; DB uniqueness is the final guard against duplicate checkouts.
            $table->string('idempotency_key', 128)->nullable()->unique();
            $table->timestamps();

            $table->index('status');
            $table->index('payment_status');
            $table->index('delivery_status');
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
