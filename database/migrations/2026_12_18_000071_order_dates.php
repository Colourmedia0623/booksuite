<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Shops can ask for more notice (e.g. 24 hours for hampers) and take orders further ahead than the takeaway. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $t) {
            $t->unsignedSmallInteger('notice_hours')->nullable()->after('post_note');
            $t->unsignedSmallInteger('days_ahead')->nullable()->after('notice_hours');
        });
    }

    public function down(): void
    {
        Schema::table('shops', fn (Blueprint $t) => $t->dropColumn(['notice_hours', 'days_ahead']));
    }
};
