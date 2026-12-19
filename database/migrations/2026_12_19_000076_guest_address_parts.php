<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Addresses in their parts: first name, surname, house number or name, street, county (name and address stay as the joined-up lines). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guest_addresses', function (Blueprint $t) {
            $t->string('first_name', 60)->nullable()->after('label');
            $t->string('last_name', 60)->nullable()->after('first_name');
            $t->string('line1', 100)->nullable()->after('name');
            $t->string('line2', 100)->nullable()->after('line1');
            $t->string('county', 60)->nullable()->after('town');
        });
    }

    public function down(): void
    {
        Schema::table('guest_addresses', fn (Blueprint $t) => $t->dropColumn(['first_name', 'last_name', 'line1', 'line2', 'county']));
    }
};
