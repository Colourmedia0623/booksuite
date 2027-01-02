<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// How big a room, cottage or tent is, in square metres (optional): shown beside the guests on the website's cards.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stay_types', fn (Blueprint $t) => $t->unsignedSmallInteger('size_m2')->nullable()->after('sleeps'));
    }

    public function down(): void
    {
        Schema::table('stay_types', fn (Blueprint $t) => $t->dropColumn('size_m2'));
    }
};
