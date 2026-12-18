<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Products, apart from dishes: goods sold as they are (cheese, oil, wine, hampers), run like an online store.
 * A product can sit in several collections (Cheese, Christmas gifts, Under £20). Behind the scenes products are
 * still things on sale (in the venue's hidden "products" menu), so the till, orders, stock and reports work as
 * they do for dishes. A product keeps its own stock count (a stock item made for it), or draws from a stock item.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $t) {
            $t->string('kind', 12)->default('menu')->after('name'); // menu | products
        });
        Schema::table('menu_items', function (Blueprint $t) {
            $t->string('kind', 12)->default('dish')->after('name');  // dish | product | hamper
            $t->string('barcode', 40)->nullable()->after('kind');
            $t->unsignedTinyInteger('hamper_size')->nullable()->after('barcode');
            $t->json('hamper_fill')->nullable()->after('hamper_size'); // collection ids it fills from
            $t->string('sku', 40)->nullable()->after('barcode');
            $t->index(['restaurant_id', 'barcode']);
        });
        Schema::table('stock_items', function (Blueprint $t) {
            // Set when the stock item is a product's own count, not a shared ingredient or pack.
            $t->foreignId('menu_item_id')->nullable()->after('restaurant_id')->constrained()->nullOnDelete();
        });
        Schema::create('collections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('description', 300)->nullable();
            $t->string('photo')->nullable();
            $t->boolean('visible')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('collection_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('collection_id')->constrained()->cascadeOnDelete();
            $t->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->unique(['collection_id', 'menu_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_items');
        Schema::dropIfExists('collections');
        Schema::table('stock_items', function (Blueprint $t) { $t->dropConstrainedForeignId('menu_item_id'); });
        Schema::table('menu_items', function (Blueprint $t) {
            $t->dropIndex(['restaurant_id', 'barcode']);
            $t->dropColumn(['kind', 'barcode', 'sku', 'hamper_size', 'hamper_fill']);
        });
        Schema::table('menus', fn (Blueprint $t) => $t->dropColumn('kind'));
    }
};
