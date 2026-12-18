<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Products, apart from dishes: goods sold as they are (cheese, oil, wine, hampers). They live in the venue's
 * "products" menu, so the shop, till, stock and reports treat them like anything else on sale.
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
            $t->json('hamper_fill')->nullable()->after('hamper_size'); // product categories (section ids) it fills from
            $t->index(['restaurant_id', 'barcode']);
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $t) {
            $t->dropIndex(['restaurant_id', 'barcode']);
            $t->dropColumn(['kind', 'barcode', 'hamper_size', 'hamper_fill']);
        });
        Schema::table('menus', fn (Blueprint $t) => $t->dropColumn('kind'));
    }
};
