<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sub-orders: an order sent to several addresses, or with gifts carrying their own messages, is split into parcels
 * (70-1, 70-2…), each packed and sent on its own with its own tracking. The main order keeps the billing and payment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_parcels', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('seq');
            $t->json('ship_to')->nullable();
            $t->string('message', 200)->nullable();
            $t->json('item_ids');
            $t->string('service', 80)->nullable();
            $t->timestamp('packed_at')->nullable();
            $t->timestamp('dispatched_at')->nullable();
            $t->string('carrier', 40)->nullable();
            $t->string('tracking', 80)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_parcels');
    }
};
