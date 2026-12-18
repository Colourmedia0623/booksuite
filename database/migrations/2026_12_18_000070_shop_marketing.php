<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Shop extras: a reminder for unfinished checkouts, back-in-stock alerts, and product reviews. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->timestamp('reminded_at')->nullable()->after('dispatched_at');   // unfinished checkout reminder sent
        });
        Schema::create('stock_alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $t->string('email', 190);
            $t->timestamp('sent_at')->nullable();
            $t->timestamps();
            $t->unique(['menu_item_id', 'email']);
        });
        Schema::create('product_reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 80);
            $t->unsignedTinyInteger('rating');
            $t->string('text', 1000)->nullable();
            $t->string('status', 10)->default('pending');    // pending | shown | hidden
            $t->timestamps();
            $t->unique(['order_id', 'menu_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_reviews');
        Schema::dropIfExists('stock_alerts');
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('reminded_at'));
    }
};
