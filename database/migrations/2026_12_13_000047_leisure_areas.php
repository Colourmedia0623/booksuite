<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The diary runs more than the spa: golf, tennis, archery and other areas, with group bookings. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spa_resources', fn (Blueprint $t) => $t->string('area', 20)->default('spa')->after('kind'));
        Schema::table('spa_services', function (Blueprint $t) {
            $t->string('area', 20)->default('spa')->after('restaurant_id');
            $t->unsignedSmallInteger('interval_min')->default(15)->after('buffer_min'); // start times every n minutes (tee times every 10)
            $t->unsignedTinyInteger('max_people')->default(1)->after('interval_min');   // e.g. a four-ball
            $t->boolean('per_person')->default(false)->after('price_pence');
        });
        Schema::table('spa_appointments', function (Blueprint $t) {
            $t->string('area', 20)->default('spa')->after('restaurant_id');
            $t->unsignedTinyInteger('people')->default(1)->after('name');
            $t->index(['restaurant_id', 'area', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::table('spa_appointments', function (Blueprint $t) { $t->dropIndex(['restaurant_id', 'area', 'starts_at']); $t->dropColumn(['area', 'people']); });
        Schema::table('spa_services', fn (Blueprint $t) => $t->dropColumn(['area', 'interval_min', 'max_people', 'per_person']));
        Schema::table('spa_resources', fn (Blueprint $t) => $t->dropColumn('area'));
    }
};
