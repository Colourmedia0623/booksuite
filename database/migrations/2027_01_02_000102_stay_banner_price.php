<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A place can carry a red offer banner across its photo, and show its price a night or a week, with or without "from".
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stay_types', function (Blueprint $t) {
            $t->string('banner', 120)->nullable()->after('size_m2');
            $t->date('banner_until')->nullable()->after('banner');
            $t->string('price_show', 8)->default('night')->after('banner_until');   // night | week
            $t->unsignedInteger('week_pence')->nullable()->after('price_show');       // null = 7 nights at the lowest nightly price
            $t->boolean('price_from')->default(true)->after('week_pence');
        });
    }

    public function down(): void
    {
        Schema::table('stay_types', fn (Blueprint $t) => $t->dropColumn(['banner', 'banner_until', 'price_show', 'week_pence', 'price_from']));
    }
};
