<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shipping options for orders sent by post or courier: where each one goes (UK mainland, Highlands, Northern Ireland,
 * the islands), how it's priced (flat, by weight, by order value, per item) and free over a spend. Products get a weight.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_methods', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);                       // "Royal Mail Tracked 48"
            $t->string('eta', 80)->nullable();            // "2–3 working days"
            $t->json('shops')->nullable();                // shop ids; empty: every shop
            $t->json('zones')->nullable();                // ["mainland", "highlands", "ni", "islands"]; empty: anywhere
            $t->json('areas')->nullable();                // postcode areas or districts: ["LA", "CA1"]; empty: any
            $t->json('counties')->nullable();             // ["Cumbria", "Lancashire"]; empty: any
            $t->string('rate', 10)->default('flat');      // flat | weight | value | item
            $t->unsignedInteger('price_pence')->default(0);   // flat price, or per item
            $t->json('bands')->nullable();                // [[up to (g or pence), price pence], ...]
            $t->unsignedInteger('free_over_pence')->nullable();
            $t->unsignedInteger('max_grams')->nullable();     // too heavy above this
            $t->boolean('active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::table('menu_items', fn (Blueprint $t) => $t->unsignedInteger('weight_grams')->nullable()->after('sku'));
        Schema::table('orders', fn (Blueprint $t) => $t->json('shipping')->nullable()->after('billing'));
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_methods');
        Schema::table('menu_items', fn (Blueprint $t) => $t->dropColumn('weight_grams'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('shipping'));
    }
};
