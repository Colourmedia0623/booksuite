<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stock items whose levels aren't tracked: always available, never counted or reordered. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_items', fn (Blueprint $t) => $t->boolean('track')->default(true)->after('active'));
    }

    public function down(): void
    {
        Schema::table('stock_items', fn (Blueprint $t) => $t->dropColumn('track'));
    }
};
