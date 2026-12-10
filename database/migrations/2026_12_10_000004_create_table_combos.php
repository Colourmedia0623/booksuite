<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tables that can be pushed together for bigger groups.
        Schema::create('table_combos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $t->json('table_ids');
            $t->unsignedSmallInteger('min_covers');
            $t->unsignedSmallInteger('max_covers');
            $t->boolean('online')->default(true);
            $t->timestamps();
        });
        // A booking on joined tables keeps its first table in table_id and the rest here.
        Schema::table('bookings', function (Blueprint $t) {
            $t->json('joined')->nullable()->after('table_id');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn('joined'));
        Schema::dropIfExists('table_combos');
    }
};
