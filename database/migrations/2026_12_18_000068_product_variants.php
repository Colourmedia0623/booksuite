<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Product pages and variants: more photos for each product, and sizes or weights with their own price, codes and stock. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $t) {
            $t->string('variant_label', 30)->nullable()->after('hamper_fill');   // "Size", "Weight"
            $t->json('variants')->nullable()->after('variant_label');            // [{name, price_pence, sku, barcode}]
        });
        Schema::create('product_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::table('stock_items', function (Blueprint $t) {
            $t->string('variant', 80)->nullable()->after('menu_item_id');      // a product variant's own count
        });
    }

    public function down(): void
    {
        Schema::table('stock_items', fn (Blueprint $t) => $t->dropColumn('variant'));
        Schema::dropIfExists('product_photos');
        Schema::table('menu_items', fn (Blueprint $t) => $t->dropColumn(['variant_label', 'variants']));
    }
};
