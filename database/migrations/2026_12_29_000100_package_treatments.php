<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Packages: treatments each guest chooses at checkout, from a list the venue picks. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stay_packages', function (Blueprint $t) {
            $t->json('treatment_ids')->nullable()->after('lines');
            $t->unsignedTinyInteger('treatments_each')->default(0)->after('treatment_ids');
        });
    }

    public function down(): void
    {
        Schema::table('stay_packages', fn (Blueprint $t) => $t->dropColumn(['treatment_ids', 'treatments_each']));
    }
};
