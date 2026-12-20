<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** How a product can reach the customer online: collection, delivery, post (blank: every way its shop offers). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', fn (Blueprint $t) => $t->json('ways')->nullable());
    }

    public function down(): void
    {
        Schema::table('menu_items', fn (Blueprint $t) => $t->dropColumn('ways'));
    }
};
