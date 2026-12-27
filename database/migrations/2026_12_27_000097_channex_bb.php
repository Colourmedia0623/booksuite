<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stay_types', function (Blueprint $t) {
            $t->string('channex_bb_rate_plan_id', 64)->nullable()->after('channex_rate_plan_id');   // the Bed and breakfast rate, when breakfast is an extra
        });
    }

    public function down(): void
    {
        Schema::table('stay_types', fn (Blueprint $t) => $t->dropColumn('channex_bb_rate_plan_id'));
    }
};
