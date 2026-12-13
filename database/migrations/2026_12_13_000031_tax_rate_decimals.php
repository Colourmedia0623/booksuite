<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tax rates with decimals: Ireland's 13.5%, France's 5.5%. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', fn (Blueprint $t) => $t->decimal('vat_rate', 5, 2)->default(20)->change());
        Schema::table('check_items', fn (Blueprint $t) => $t->decimal('vat_rate', 5, 2)->default(20)->change());
        Schema::table('stock_items', fn (Blueprint $t) => $t->decimal('sell_vat', 5, 2)->default(20)->change());
    }

    public function down(): void {}
};
