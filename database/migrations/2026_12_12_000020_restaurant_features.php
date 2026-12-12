<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $t) {
            // Set by BookSuite staff: {"on": [...], "off": [...], "limits": {"tables": n, "staff": n}, "note": "..."}
            $t->json('features')->nullable()->after('settings');
        });
    }

    public function down(): void
    {
        Schema::table('restaurants', fn (Blueprint $t) => $t->dropColumn('features'));
    }
};
