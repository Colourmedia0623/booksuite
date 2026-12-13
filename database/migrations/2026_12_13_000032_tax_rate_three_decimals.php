<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** US sales tax can have three decimals (8.875%). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', fn (Blueprint $t) => $t->decimal('vat_rate', 6, 3)->default(20)->change());
        Schema::table('check_items', fn (Blueprint $t) => $t->decimal('vat_rate', 6, 3)->default(20)->change());
        Schema::table('stock_items', fn (Blueprint $t) => $t->decimal('sell_vat', 6, 3)->default(20)->change());
    }

    public function down(): void {}
};
