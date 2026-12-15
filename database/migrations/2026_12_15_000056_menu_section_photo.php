<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A photo for each menu section, shown as a banner above it on the menu and order pages.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_sections', function (Blueprint $t) {
            $t->string('photo')->nullable()->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('menu_sections', fn (Blueprint $t) => $t->dropColumn('photo'));
    }
};
