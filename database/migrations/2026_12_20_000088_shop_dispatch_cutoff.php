<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Orders sent by post before this time go out the same working day; after it, the next. Blank: next working day. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', fn (Blueprint $t) => $t->string('dispatch_cutoff', 5)->nullable());
    }

    public function down(): void
    {
        Schema::table('shops', fn (Blueprint $t) => $t->dropColumn('dispatch_cutoff'));
    }
};
