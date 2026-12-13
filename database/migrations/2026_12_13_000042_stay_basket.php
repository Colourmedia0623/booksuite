<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Several rooms booked together (one basket, one payment), and gift vouchers spent on stays. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stays', function (Blueprint $t) {
            $t->string('basket', 12)->nullable()->after('ref')->index();
        });
        Schema::table('voucher_redemptions', function (Blueprint $t) {
            $t->foreignId('stay_id')->nullable()->after('booking_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('voucher_redemptions', fn (Blueprint $t) => $t->dropConstrainedForeignId('stay_id'));
        Schema::table('stays', fn (Blueprint $t) => $t->dropColumn('basket'));
    }
};
