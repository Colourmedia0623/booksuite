<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Places within an area: a golf club's courses, a tennis club's indoor and outdoor centres. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spa_resources', fn (Blueprint $t) => $t->string('site', 60)->nullable()->after('area'));
    }

    public function down(): void
    {
        Schema::table('spa_resources', fn (Blueprint $t) => $t->dropColumn('site'));
    }
};
