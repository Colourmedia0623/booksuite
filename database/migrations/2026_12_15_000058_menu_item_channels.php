<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Where each dish shows: the menu page on the venue's website, and the takeaway (collection and delivery) page.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $t) {
            $t->boolean('on_menu_page')->default(true)->after('available');
            $t->boolean('takeaway')->default(true)->after('on_menu_page');
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', fn (Blueprint $t) => $t->dropColumn(['on_menu_page', 'takeaway']));
    }
};
