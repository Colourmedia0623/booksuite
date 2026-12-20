<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Picture layout for one collection or one product, in place of the shop's (blank: as the shop / collection). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collections', fn (Blueprint $t) => $t->string('photo_layout', 10)->nullable());
        Schema::table('menu_items', fn (Blueprint $t) => $t->string('photo_layout', 10)->nullable());
    }

    public function down(): void
    {
        Schema::table('collections', fn (Blueprint $t) => $t->dropColumn('photo_layout'));
        Schema::table('menu_items', fn (Blueprint $t) => $t->dropColumn('photo_layout'));
    }
};
