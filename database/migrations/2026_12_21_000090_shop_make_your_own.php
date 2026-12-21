<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Make your own: the words a shop uses for it (a hamper shop: "basket or tray", "items", "ribbon and gift card";
 * a computer shop: "case", "parts", "extras"), and whether made-up ones are gifts (message, dispatch date, own address).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', fn (Blueprint $t) => $t->json('myo')->nullable());
    }

    public function down(): void
    {
        Schema::table('shops', fn (Blueprint $t) => $t->dropColumn('myo'));
    }
};
