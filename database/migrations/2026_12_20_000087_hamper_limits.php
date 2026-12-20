<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The most a hamper takes from one collection (e.g. two bottles of wine in an eight-thing hamper). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', fn (Blueprint $t) => $t->json('hamper_limits')->nullable()->after('hamper_fill'));
    }

    public function down(): void
    {
        Schema::table('menu_items', fn (Blueprint $t) => $t->dropColumn('hamper_limits'));
    }
};
