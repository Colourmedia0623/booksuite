<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A treatment can have a photo, shown with it on the website.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spa_services', fn (Blueprint $t) => $t->string('photo')->nullable()->after('description'));
    }

    public function down(): void
    {
        Schema::table('spa_services', fn (Blueprint $t) => $t->dropColumn('photo'));
    }
};
