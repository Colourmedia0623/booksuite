<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A therapist or stylist can have a photo, shown on the website's team page.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spa_resources', fn (Blueprint $t) => $t->string('photo')->nullable()->after('subtitle'));
    }

    public function down(): void
    {
        Schema::table('spa_resources', fn (Blueprint $t) => $t->dropColumn('photo'));
    }
};
