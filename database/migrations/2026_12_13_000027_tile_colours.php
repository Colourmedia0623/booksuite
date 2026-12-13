<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The colour of each tile on the till: menus, categories, dishes and products. */
return new class extends Migration
{
    private array $tables = ['menus', 'menu_sections', 'menu_items', 'stock_items'];

    public function up(): void
    {
        foreach ($this->tables as $tbl) {
            Schema::table($tbl, fn (Blueprint $t) => $t->string('tile_colour', 7)->nullable());
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tbl) {
            Schema::table($tbl, fn (Blueprint $t) => $t->dropColumn('tile_colour'));
        }
    }
};
