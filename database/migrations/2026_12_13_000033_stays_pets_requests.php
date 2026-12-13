<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stays: dogs coming along, quick special requests, and dietary needs for breakfast and dinner. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stays', function (Blueprint $t) {
            $t->unsignedTinyInteger('pets')->default(0)->after('children');
            $t->string('pet_names', 120)->nullable()->after('pets');
            $t->json('special')->nullable()->after('requests');   // ["Ground floor", "Celebrating a birthday"]
            $t->string('dietary', 300)->nullable()->after('special');
        });
    }

    public function down(): void
    {
        Schema::table('stays', fn (Blueprint $t) => $t->dropColumn(['pets', 'pet_names', 'special', 'dietary']));
    }
};
