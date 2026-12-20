<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** How a product's pictures are laid out when it's opened: one big picture with thumbnails, or a grid beside the details. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', fn (Blueprint $t) => $t->string('photo_layout', 10)->default('main')->after('basket_first'));
    }

    public function down(): void
    {
        Schema::table('shops', fn (Blueprint $t) => $t->dropColumn('photo_layout'));
    }
};
