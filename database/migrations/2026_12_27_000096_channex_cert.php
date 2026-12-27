<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('channex_dirty', function (Blueprint $t) {
            $t->string('what', 8)->nullable()->after('stay_type_id');   // avail, rates, or null for both
        });
        Schema::table('channex_log', function (Blueprint $t) {
            $t->string('task_id', 64)->nullable()->after('message');
        });
        Schema::table('stay_day_rates', function (Blueprint $t) {
            $t->unsignedSmallInteger('max_nights')->nullable()->after('min_nights');
        });
    }

    public function down(): void
    {
        Schema::table('channex_dirty', fn (Blueprint $t) => $t->dropColumn('what'));
        Schema::table('channex_log', fn (Blueprint $t) => $t->dropColumn('task_id'));
        Schema::table('stay_day_rates', fn (Blueprint $t) => $t->dropColumn('max_nights'));
    }
};
