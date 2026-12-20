<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** More pictures for a collection, after its main one: a slideshow on its own page. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collections', fn (Blueprint $t) => $t->json('photos')->nullable()->after('photo'));
    }

    public function down(): void
    {
        Schema::table('collections', fn (Blueprint $t) => $t->dropColumn('photos'));
    }
};
