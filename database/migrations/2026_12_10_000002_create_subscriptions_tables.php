<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Laravel Cashier's tables, keyed to restaurants rather than users. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id');
            $t->string('type');
            $t->string('stripe_id')->unique();
            $t->string('stripe_status');
            $t->string('stripe_price')->nullable();
            $t->integer('quantity')->nullable();
            $t->timestamp('trial_ends_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->timestamps();
            $t->index(['restaurant_id', 'stripe_status']);
        });
        Schema::create('subscription_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subscription_id');
            $t->string('stripe_id')->unique();
            $t->string('stripe_product');
            $t->string('stripe_price');
            $t->string('meter_id')->nullable();
            $t->integer('quantity')->nullable();
            $t->string('meter_event_name')->nullable();
            $t->timestamps();
            $t->index(['subscription_id', 'stripe_price']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_items');
        Schema::dropIfExists('subscriptions');
    }
};
