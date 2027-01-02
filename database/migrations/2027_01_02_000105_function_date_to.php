<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A wedding or event can take more than one day (a two-day hire): the last day it holds the venue.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('function_bookings', fn (Blueprint $t) => $t->date('date_to')->nullable()->after('date'));
    }

    public function down(): void
    {
        Schema::table('function_bookings', fn (Blueprint $t) => $t->dropColumn('date_to'));
    }
};
