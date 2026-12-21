<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A kit or bundle: a product with its own SKU made up of other products ([{id, qty}]). Selling one takes the stock
 * off each part; if any part is out of stock or switched off, the kit can't be sold until it's replaced.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', fn (Blueprint $t) => $t->json('kit')->nullable());
    }

    public function down(): void
    {
        Schema::table('menu_items', fn (Blueprint $t) => $t->dropColumn('kit'));
    }
};
