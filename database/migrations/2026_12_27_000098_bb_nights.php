<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A night's own settings for the Bed and breakfast rate on the booking sites. Null: follows the room-only rate (plus breakfast).
        Schema::table('stay_day_rates', function (Blueprint $t) {
            $t->unsignedInteger('bb_price_pence')->nullable()->after('closed');
            $t->unsignedSmallInteger('bb_min_nights')->nullable()->after('bb_price_pence');
            $t->unsignedSmallInteger('bb_max_nights')->nullable()->after('bb_min_nights');
            $t->boolean('bb_no_arrival')->nullable()->after('bb_max_nights');
            $t->boolean('bb_no_departure')->nullable()->after('bb_no_arrival');
            $t->boolean('bb_closed')->nullable()->after('bb_no_departure');
        });
    }

    public function down(): void
    {
        Schema::table('stay_day_rates', fn (Blueprint $t) => $t->dropColumn(['bb_price_pence', 'bb_min_nights', 'bb_max_nights', 'bb_no_arrival', 'bb_no_departure', 'bb_closed']));
    }
};
