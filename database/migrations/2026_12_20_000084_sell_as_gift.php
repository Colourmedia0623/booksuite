<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How a product is sold online: a plain shop item, or a gift (its own message, address, delivery and dispatch date).
 * Blank: hampers the customer fills are gifts, everything else is a shop item. A ready-made hamper lists what's inside.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $t) {
            $t->string('sell_as', 10)->nullable();
            $t->text('contents')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', fn (Blueprint $t) => $t->dropColumn(['sell_as', 'contents']));
    }
};
