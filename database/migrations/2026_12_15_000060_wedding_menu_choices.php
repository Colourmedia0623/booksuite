<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Each guest's choice for every course of the wedding menu: {courseKey: dish}. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('function_guests', function (Blueprint $t) {
            $t->json('choices')->nullable()->after('meal');
        });
    }

    public function down(): void
    {
        Schema::table('function_guests', fn (Blueprint $t) => $t->dropColumn('choices'));
    }
};
