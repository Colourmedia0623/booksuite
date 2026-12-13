<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Products a treatment uses: taken from stock, counted in its cost, and some charged to the guest. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spa_service_products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('spa_service_id')->constrained()->cascadeOnDelete();
            $t->foreignId('stock_item_id')->constrained()->cascadeOnDelete();
            $t->decimal('qty', 12, 3);                          // base units (ml, g, each)
            $t->boolean('charge')->default(false);              // added to the guest's bill
            $t->unsignedInteger('price_pence')->default(0);     // what the guest pays, when charged
            $t->timestamps();
        });
        Schema::table('spa_appointments', function (Blueprint $t) {
            $t->boolean('stock_taken')->default(false)->after('to_room');
        });
    }

    public function down(): void
    {
        Schema::table('spa_appointments', fn (Blueprint $t) => $t->dropColumn('stock_taken'));
        Schema::dropIfExists('spa_service_products');
    }
};
